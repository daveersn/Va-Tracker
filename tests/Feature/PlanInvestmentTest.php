<?php

use App\Actions\PreviewInvestment;
use App\Actions\SaveInvestment;
use App\Models\Investment;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

it('forbids another user from recording an investment on a plan', function () {
    $plan = Plan::factory()->create();
    $otherUser = User::factory()->create();
    $input = ['period' => '2026-11', 'unit_price' => '50', 'price_date' => '2026-11-12', 'purchased_quantity' => '2'];
    $preview = PreviewInvestment::run($plan->user, $plan, $input);

    expect(fn () => SaveInvestment::run($otherUser, $plan, $input, $preview['fingerprint']))
        ->toThrow(AuthorizationException::class);
    $this->assertDatabaseCount('investments', 0);
});

it('keeps the supplied quantity on repricing and records a month with zero purchases', function () {
    $this->travelTo('2026-11-12 12:00:00');
    $plan = Plan::factory()->create(['start_period' => '2026-11-01']);
    $user = $plan->user;
    $input = ['period' => '2026-11', 'unit_price' => '50', 'price_date' => '2026-11-12'];

    $initial = PreviewInvestment::run($user, $plan, $input);
    expect($initial['snapshot']['proposed_quantity'])->toBe(15);
    $this->assertDatabaseCount('investments', 0);

    $repriced = PreviewInvestment::run($user, $plan, [...$input, 'unit_price' => '51.50', 'purchased_quantity' => '2']);
    expect($repriced['snapshot']['purchased_quantity'])->toBe(2);

    $withoutPurchase = [...$input, 'unit_price' => '51.50', 'purchased_quantity' => '0'];
    $preview = PreviewInvestment::run($user, $plan, $withoutPurchase);
    expect($preview['snapshot']['purchased_amount'])->toBe(0);

    $investment = SaveInvestment::run($user, $plan, $withoutPurchase, $preview['fingerprint']);

    expect($investment->purchased_quantity)->toBe(0);
    $this->assertDatabaseHas('investments', ['id' => $investment->id, 'purchased_amount' => 0]);
});

it('requires a fresh investment preview after the plan changes', function () {
    $this->travelTo('2026-11-12 12:00:00');
    $plan = Plan::factory()->create(['start_period' => '2026-11-01', 'monthly_increment' => 30_000]);
    $user = $plan->user;
    $input = ['period' => '2026-11', 'unit_price' => '50', 'price_date' => '2026-11-12', 'purchased_quantity' => '2'];
    $stalePreview = PreviewInvestment::run($user, $plan, $input);
    $plan->update(['monthly_increment' => 40_000]);

    expect(fn () => SaveInvestment::run($user, $plan, $input, $stalePreview['fingerprint']))->toThrow(ValidationException::class);
    $this->assertDatabaseCount('investments', 0);

    $preview = PreviewInvestment::run($user, $plan, $input);
    expect($preview['snapshot']['proposed_quantity'])->toBe(8);
    expect($preview['snapshot']['purchased_quantity'])->toBe(2);

    SaveInvestment::run($user, $plan, $input, $preview['fingerprint']);

    $this->assertDatabaseHas('investments', ['plan_id' => $plan->id, 'purchased_quantity' => 2]);
});

it('keeps a plan unchanged when the price is missing or the month is already recorded', function () {
    $this->travelTo('2026-11-12 12:00:00');
    $plan = Plan::factory()->create(['start_period' => '2026-11-01']);
    $investment = Investment::factory()->for($plan)->create(['period' => '2026-11-01']);
    $user = $plan->user;
    $input = ['period' => '2026-11', 'price_date' => '2026-11-12'];

    expect(fn () => PreviewInvestment::run($user, $plan, $input))->toThrow(ValidationException::class);
    expect(fn () => PreviewInvestment::run($user, $plan, [...$input, 'unit_price' => '100']))->toThrow(ValidationException::class);

    $this->assertDatabaseCount('investments', 1);
    $this->assertModelExists($investment);
});
