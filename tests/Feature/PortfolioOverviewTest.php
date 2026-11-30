<?php

use App\Models\Instrument;
use App\Models\Plan;
use App\Models\User;
use App\Services\PortfolioOverview;

it('returns an empty portfolio for a user without plans', function () {
    $user = User::factory()->create();
    Plan::factory()->create();

    $portfolio = app(PortfolioOverview::class)->forUser($user);

    expect($portfolio['positions'])->toBeEmpty();
    expect($portfolio['totalValue'])->toBe(0);
    expect($portfolio['hasClosedPlans'])->toBeFalse();
});

it('values active holdings at the shared quote and keeps virtual liquidity separate', function () {
    $this->travelTo(now()->setDate(2026, 11, 12));
    $user = User::factory()->create();
    $instrument = Instrument::factory()->create(['latest_price' => '100.500000', 'latest_price_date' => '2026-11-10']);
    Plan::factory()->for($user)->for($instrument)->create([
        'opening_period' => '2026-10-01', 'opening_quantity' => 23,
        'opening_invested_amount' => 230000, 'opening_virtual_liquidity' => 7000,
        'opening_target_amount' => 750000, 'start_period' => '2026-01-01',
    ]);
    Plan::factory()->for($user)->for($instrument)->create([
        'opening_period' => '2026-10-01', 'opening_quantity' => 2,
        'opening_invested_amount' => 19000, 'opening_virtual_liquidity' => 1000,
        'opening_target_amount' => 750000, 'start_period' => '2026-01-01',
    ]);
    Plan::factory()->for($user)->for($instrument)->create([
        'status' => 'closed', 'closed_period' => '2026-10-01',
        'opening_period' => '2026-09-01', 'opening_quantity' => 100,
        'opening_invested_amount' => 999999, 'opening_virtual_liquidity' => 999999,
        'start_period' => '2026-01-01',
    ]);
    Plan::factory()->for($instrument)->create(['opening_quantity' => 999]);
    $portfolio = app(PortfolioOverview::class)->forUser($user);

    expect($portfolio['totalInvested'])->toBe(249000);
    expect($portfolio['totalValue'])->toBe(251250);
    expect($portfolio['totalVirtualLiquidity'])->toBe(8000);
    expect($portfolio['missingPrices'])->toBe(0);
    expect($portfolio['hasClosedPlans'])->toBeTrue();
});

it('marks totals as partial only for positive holdings without a quote', function () {
    $this->travelTo(now()->setDate(2026, 11, 12));
    $user = User::factory()->create();
    $instrument = Instrument::factory()->create(['latest_price' => null, 'latest_price_date' => null]);
    Plan::factory()->for($user)->for($instrument)->create(['opening_quantity' => 5]);
    Plan::factory()->for($user)->for($instrument)->create(['opening_quantity' => 0]);
    $portfolio = app(PortfolioOverview::class)->forUser($user);

    expect($portfolio['totalValue'])->toBe(0);
    expect($portfolio['missingPrices'])->toBe(1);
    expect(array_column($portfolio['positions'], 'marketValue'))->toBe([null, 0]);
});

it('does not request a current month measurement before the opening balance is covered', function () {
    $this->travelTo(now()->setDate(2026, 11, 12));
    $user = User::factory()->create();
    Plan::factory()->for($user)->create([
        'start_period' => '2026-01-01', 'opening_period' => '2026-11-01',
        'opening_target_amount' => 825000,
    ]);
    $position = app(PortfolioOverview::class)->forUser($user)['positions'][0];

    expect($position['monthStatus'])->toBe('covered');
    expect($position['canRecord'])->toBeFalse();
    expect($position['target'])->toBe(825000);
});
