<?php

use App\Actions\CreateSuccessor;
use App\Actions\PreviewInvestment;
use App\Actions\PreviewSuccessor;
use App\Actions\SaveInvestment;
use App\Models\Instrument;
use App\Models\Investment;
use App\Models\Plan;
use App\Models\User;
use App\Services\PlanHistory;
use App\Services\PortfolioOverview;
use Illuminate\Database\Eloquent\ModelNotFoundException;

it('reads plans with their catalog instruments', function () {
    $user = User::factory()->create();
    $instrument = Instrument::factory()->create(['ticker' => 'SWDA', 'name' => 'MSCI World']);
    $plan = Plan::factory()->for($user)->for($instrument)->create();

    $portfolio = app(PortfolioOverview::class)->forUser($user);

    expect($portfolio['positions'])->toHaveCount(1);
    expect($portfolio['positions'][0]['plan']->is($plan))->toBeTrue();
    expect($portfolio['positions'][0]['plan']->instrument->ticker)->toBe('SWDA');
});

it('reads complete historical snapshots without writes and rejects access to a plan owned by another user', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $plan = Plan::factory()->for($owner)->create();
    $investment = Investment::factory()->for($plan)->create();
    $history = app(PlanHistory::class);

    $detail = $history->forUser($owner, $plan->id);

    expect($detail['investments']->sole()->getRawOriginal())->toBe($investment->fresh()->getRawOriginal());
    expect(fn () => $history->forUser($otherUser, $plan->id))->toThrow(ModelNotFoundException::class);
    $this->assertDatabaseCount('investments', 1);
});

it('previews a monthly investment and saves the confirmed actual quantity', function () {
    $this->travelTo('2026-11-12 12:00:00');
    $user = User::factory()->create();
    $instrument = Instrument::factory()->create();
    $plan = Plan::factory()->for($user)->for($instrument)->create([
        'start_period' => '2026-10-01',
        'monthly_increment' => '750.00',
    ]);
    $input = ['period' => '2026-11', 'unit_price' => '100', 'price_date' => '2026-11-12'];

    $proposal = PreviewInvestment::run($user, $plan, $input);

    expect($proposal['snapshot']['proposed_quantity'])->toBe(15);
    expect($proposal['snapshot']['purchased_quantity'])->toBe(15);
    $this->assertDatabaseCount('investments', 0);

    $confirmation = [...$input, 'purchased_quantity' => '14'];
    $preview = PreviewInvestment::run($user, $plan, $confirmation);
    SaveInvestment::run($user, $plan, $confirmation, $preview['fingerprint']);

    $this->assertDatabaseHas('investments', [
        'plan_id' => $plan->id,
        'period' => '2026-11-01',
        'unit_price' => 100_000_000,
        'purchased_quantity' => 14,
        'quantity_after' => 14,
    ]);
    $this->assertDatabaseHas('instruments', [
        'id' => $instrument->id,
        'latest_price' => 100_000_000,
        'latest_price_date' => '2026-11-12',
    ]);
});

it('previews and confirms an immediate successor on the same instrument', function () {
    $this->travelTo('2026-11-12 12:00:00');
    $user = User::factory()->create();
    $instrument = Instrument::factory()->create();
    $plan = Plan::factory()->for($user)->for($instrument)->create([
        'start_period' => '2026-01-01',
        'opening_quantity' => 12,
        'opening_invested_amount' => '1000.00',
        'opening_target_amount' => '7500.00',
        'opening_virtual_liquidity' => '25.00',
        'opening_period' => '2026-10-01',
    ]);
    $input = ['monthly_increment' => '500', 'start_period' => '2026-11'];

    $preview = PreviewSuccessor::run($user, $plan, $input);

    expect($preview['closed_period'])->toBe('2026-10-01');
    expect($preview['opening_quantity'])->toBe(12);
    $this->assertDatabaseCount('plans', 1);

    $successor = CreateSuccessor::run($user, $plan, $input, $preview['fingerprint']);

    $this->assertDatabaseHas('plans', ['id' => $plan->id, 'status' => 'closed', 'closed_period' => '2026-10-01']);
    $this->assertDatabaseHas('plans', [
        'id' => $successor->id, 'previous_plan_id' => $plan->id,
        'instrument_id' => $instrument->id, 'opening_quantity' => 12,
    ]);
});

it('uses a closed PAC historical price and leaves the target unset for a future plan', function () {
    $this->travelTo('2026-11-12 12:00:00');
    $user = User::factory()->create();
    $instrument = Instrument::factory()->create(['latest_price' => '200', 'latest_price_date' => '2026-11-12']);
    $closedPlan = Plan::factory()->for($user)->for($instrument)->create(['status' => 'closed', 'closed_period' => '2026-01-01']);
    Investment::factory()->for($closedPlan)->create([
        'period' => '2026-01-01',
        'unit_price' => '100',
        'price_date' => '2026-01-12',
        'purchased_quantity' => 8,
        'quantity_after' => 8,
    ]);
    $futurePlan = Plan::factory()->for($user)->for($instrument)->create(['start_period' => '2026-12-01']);
    $history = app(PlanHistory::class);

    $closed = $history->forUser($user, $closedPlan->id);
    $future = $history->forUser($user, $futurePlan->id);

    expect($closed['quote'])->toBe('100');
    expect($closed['quoteDate']->toDateString())->toBe('2026-01-12');
    expect($closed['marketValue'])->toBe(80000);
    expect($future['target'])->toBeNull();
    expect($future['monthlyHistory'])->toBeEmpty();
});

it('previews an investment using the original date of a reused quote', function () {
    $this->travelTo('2026-11-12 12:00:00');
    $user = User::factory()->create();
    $instrument = Instrument::factory()->create(['latest_price' => '129.76', 'latest_price_date' => '2026-10-15']);
    $plan = Plan::factory()->for($user)->for($instrument)->create(['start_period' => '2026-09-01']);

    $preview = PreviewInvestment::run($user, $plan, [
        'period' => '2026-11',
        'unit_price' => $instrument->latest_price,
        'price_date' => $instrument->latest_price_date->toDateString(),
    ]);

    expect($preview['price_date'])->toBe('2026-10-15');
    expect($preview['unit_price'])->toBe('129.76');
    $this->assertDatabaseCount('investments', 0);
});

it('puts eligible positions before future plans in the portfolio', function () {
    $this->travelTo('2026-11-12 12:00:00');
    $user = User::factory()->create();
    $future = Plan::factory()->for($user)->create(['start_period' => '2026-12-01']);
    $pending = Plan::factory()->for($user)->create(['start_period' => '2026-10-01']);

    $positions = app(PortfolioOverview::class)->forUser($user)['positions'];

    expect(array_column($positions, 'monthStatus'))->toBe(['pending', 'not_started']);
    expect(array_map(fn (array $position): int => $position['plan']->id, $positions))->toBe([$pending->id, $future->id]);
});
