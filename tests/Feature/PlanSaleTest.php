<?php

use App\Actions\CreateSuccessor;
use App\Actions\DeleteInvestment;
use App\Actions\DeleteSale;
use App\Actions\PreviewInvestment;
use App\Actions\PreviewSale;
use App\Actions\PreviewSuccessor;
use App\Actions\SaveInvestment;
use App\Actions\SaveSale;
use App\Models\Instrument;
use App\Models\Plan;
use App\Models\User;
use App\Services\PlanHistory;
use App\Services\PortfolioOverview;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

it('previews and records the SWDA sale at average cost without treating it as a monthly observation', function () {
    $this->travelTo('2026-12-10 12:00:00');
    $plan = saleTestPlan();
    $input = ['sold_on' => '2026-12-10', 'unit_price' => '123', 'sold_quantity' => '20', 'reduce_target' => true];

    $preview = PreviewSale::run($plan->user, $plan, $input);

    expect($preview['snapshot'])->toMatchArray([
        'gross_proceeds' => 246_000,
        'net_proceeds' => 246_000,
        'sold_cost' => 213_129,
        'realized_result' => 32_871,
        'quantity_after' => 130,
        'cost_after' => 1_385_336,
        'remaining_value' => 1_599_000,
        'target_before' => 2_020_000,
        'target_after' => 1_600_000,
        'target_effective_period' => '2026-12-01',
    ]);
    expect($plan->quantity())->toBe(150);
    $this->assertDatabaseCount('sales', 0);

    SaveSale::run($plan->user, $plan, $input, $preview['fingerprint']);
    $plan->refresh();

    expect($plan->quantity())->toBe(130);
    expect($plan->investedAmount())->toBe(1_385_336);
    expect($plan->virtualLiquidity())->toBe(11_000);
    expect($plan->targetFor('2026-11-01'))->toBe(1_985_000);
    expect($plan->targetFor('2027-01-01'))->toBe(1_635_000);
    expect($plan->firstRecordablePeriod())->toBe('2026-12-01');
    expect($plan->instrument->latest_price)->toBe('123');
    $this->assertDatabaseCount('investments', 0);

    $observation = PreviewInvestment::run($plan->user, $plan, [
        'period' => '2026-12', 'unit_price' => '123', 'price_date' => '2026-12-09',
    ]);

    expect($observation['snapshot'])->toMatchArray([
        'quantity_before' => 130, 'target_amount' => 1_600_000, 'theoretical_investment' => 1_000,
    ]);
});

it('preserves a recorded month and carries the revised target into its immediate successor', function () {
    $this->travelTo('2027-01-08 12:00:00');
    $plan = saleTestPlan();
    $purchase = ['period' => '2026-12', 'unit_price' => '123', 'price_date' => '2026-12-10', 'purchased_quantity' => '0'];
    $confirmed = PreviewInvestment::run($plan->user, $plan, $purchase);
    $investment = SaveInvestment::run($plan->user, $plan, $purchase, $confirmed['fingerprint']);
    $sale = ['sold_on' => '2026-12-10', 'unit_price' => '123', 'sold_quantity' => '20', 'fees' => '5', 'reduce_target' => true];
    $preview = PreviewSale::run($plan->user, $plan, $sale);

    expect($preview['snapshot'])->toMatchArray([
        'net_proceeds' => 245_500,
        'realized_result' => 32_371,
        'target_effective_period' => '2027-01-01',
    ]);
    $firstSale = SaveSale::run($plan->user, $plan, $sale, $preview['fingerprint']);

    $secondSale = [...$sale, 'sold_quantity' => '1', 'fees' => '', 'reduce_target' => false];
    $preview = PreviewSale::run($plan->user, $plan, $secondSale);
    $lastSale = SaveSale::run($plan->user, $plan, $secondSale, $preview['fingerprint']);
    $plan->refresh();

    expect($plan->targetFor('2026-12-01'))->toBe(2_020_000);
    expect($plan->targetFor('2027-01-01'))->toBe(1_635_000);
    expect($plan->quantity())->toBe(129);
    $history = app(PlanHistory::class)->forUser($plan->user, $plan->id);
    expect($history['operations'][0]->is($lastSale))->toBeTrue();
    expect($history['operations'][1]->is($firstSale))->toBeTrue();
    expect($history['operations'][2]->is($investment))->toBeTrue();
    expect(fn () => DeleteInvestment::run($plan->user, $investment, DeleteInvestment::fingerprint($plan, $investment)))
        ->toThrow(ValidationException::class, 'solo l’ultima operazione');
    expect(fn () => DeleteSale::run($plan->user, $plan, $firstSale, $plan->stateFingerprint()))
        ->toThrow(ValidationException::class, 'solo l’ultima operazione');

    $successorInput = ['monthly_increment' => '400', 'start_period' => '2027-01'];
    $preview = PreviewSuccessor::run($plan->user, $plan, $successorInput);
    $successor = CreateSuccessor::run($plan->user, $plan, $successorInput, $preview['fingerprint']);

    expect($successor->quantity())->toBe(129);
    expect($successor->investedAmount())->toBe(1_374_680);
    expect($successor->targetFor('2027-01-01'))->toBe(1_640_000);
    expect($firstSale->refresh()->plan->status)->toBe('closed');
});

it('restores the prior position and target when the latest sale is corrected and deleted', function () {
    $this->travelTo('2026-12-10 12:00:00');
    $plan = saleTestPlan();
    $data = ['sold_on' => '2026-12-10', 'unit_price' => '120', 'sold_quantity' => '150', 'reduce_target' => true];
    $preview = PreviewSale::run($plan->user, $plan, $data);
    $sale = SaveSale::run($plan->user, $plan, $data, $preview['fingerprint']);

    expect($plan->refresh()->quantity())->toBe(0);
    expect($plan->status)->toBe('active');
    expect($plan->investedAmount())->toBe(0);
    expect($plan->targetFor('2027-01-01'))->toBe(35_000);
    expect($plan->instrument->latest_price)->toBe('123');

    $correction = [...$data, 'sold_on' => '2026-12-09', 'sold_quantity' => '20', 'reduce_target' => false];
    $preview = PreviewSale::run($plan->user, $plan, $correction, $sale);
    $corrected = SaveSale::run($plan->user, $plan, $correction, $preview['fingerprint'], $sale);

    expect($corrected->sold_on->toDateString())->toBe('2026-12-10');
    expect($plan->refresh()->quantity())->toBe(130);
    expect($plan->targetFor('2026-12-01'))->toBe(2_020_000);
    DeleteSale::run($plan->user, $plan, $corrected, $plan->stateFingerprint());

    expect($plan->refresh()->quantity())->toBe(150);
    expect($plan->investedAmount())->toBe(1_598_465);
    expect($plan->firstRecordablePeriod())->toBe('2026-11-01');
});

it('rejects invalid quantities, unauthorized users and previews invalidated by another operation', function () {
    $this->travelTo('2026-12-10 12:00:00');
    $plan = saleTestPlan();
    $input = ['sold_on' => '2026-12-10', 'unit_price' => '123', 'sold_quantity' => '20', 'reduce_target' => false];
    $preview = PreviewSale::run($plan->user, $plan, $input);

    expect(fn () => PreviewSale::run(User::factory()->create(), $plan, $input))->toThrow(AuthorizationException::class);
    expect(fn () => PreviewSale::run($plan->user, $plan, [...$input, 'sold_quantity' => '151']))
        ->toThrow(ValidationException::class, 'fino al numero di quote possedute');

    SaveSale::run($plan->user, $plan, $input, $preview['fingerprint']);

    expect(fn () => SaveSale::run($plan->user, $plan, $input, $preview['fingerprint']))
        ->toThrow(ValidationException::class, 'I dati sono cambiati');
    expect(fn () => PreviewSale::run($plan->user, $plan, [...$input, 'sold_on' => '2026-12-09']))
        ->toThrow(ValidationException::class, 'l’ultima operazione');
    expect(fn () => PreviewInvestment::run($plan->user, $plan, [
        'period' => '2026-11', 'unit_price' => '123', 'price_date' => '2026-12-10',
    ]))->toThrow(ValidationException::class, 'Il periodo deve essere successivo');
    $this->assertDatabaseCount('sales', 1);
});

it('chooses the higher target when the residual value is halfway between two steps', function () {
    $this->travelTo('2026-12-10 12:00:00');
    $plan = saleTestPlan();
    $preview = PreviewSale::run($plan->user, $plan, [
        'sold_on' => '2026-12-10', 'unit_price' => '161.75', 'sold_quantity' => '50', 'reduce_target' => true,
    ]);

    expect($preview['snapshot']['remaining_value'])->toBe(1_617_500);
    expect($preview['snapshot']['target_after'])->toBe(1_635_000);
});

function saleTestPlan(): Plan
{
    return Plan::factory()->for(Instrument::factory()->create(['ticker' => 'SWDA', 'latest_price' => '123']))->create([
        'start_period' => '2026-11-01',
        'opening_period' => '2026-10-01',
        'opening_target_amount' => 1_950_000,
        'opening_quantity' => 150,
        'opening_invested_amount' => 1_598_465,
        'opening_virtual_liquidity' => 11_000,
        'monthly_increment' => 35_000,
    ]);
}

it('starts the next purchase and its correction from the latest sale', function () {
    $this->travelTo('2026-12-10 12:00:00');
    $plan = saleTestPlan();
    $saleInput = ['sold_on' => '2026-12-10', 'unit_price' => '123', 'sold_quantity' => '20', 'reduce_target' => true];
    $sale = SaveSale::run($plan->user, $plan, $saleInput, PreviewSale::run($plan->user, $plan, $saleInput)['fingerprint']);
    $purchase = ['period' => '2026-12', 'unit_price' => '123', 'price_date' => '2026-12-10', 'purchased_quantity' => '2'];
    $investment = SaveInvestment::run($plan->user, $plan, $purchase, PreviewInvestment::run($plan->user, $plan, $purchase)['fingerprint']);
    $correction = PreviewInvestment::run($plan->user, $plan, [...$purchase, 'purchased_quantity' => '1'], $investment);

    expect($plan->refresh()->quantity())->toBe(132);
    expect($correction['snapshot'])->toMatchArray([
        'quantity_before' => 130,
        'quantity_after' => 131,
        'invested_amount_after' => 1_397_636,
    ]);
    expect(fn () => PreviewSale::run($plan->user, $plan, $saleInput, $sale))
        ->toThrow(ValidationException::class, 'solo l’ultima operazione');

    DeleteInvestment::run($plan->user, $investment, DeleteInvestment::fingerprint($plan, $investment));

    expect($plan->refresh()->quantity())->toBe(130);
    expect($plan->targetFor('2026-12-01'))->toBe(1_600_000);
    expect($plan->latestOperation()->is($sale))->toBeTrue();
});

it('rejects a result below the amount range that the sale form can display', function () {
    $this->travelTo('2026-12-10 12:00:00');
    $plan = saleTestPlan();
    $plan->update(['opening_quantity' => 1, 'opening_invested_amount' => 1]);

    expect(fn () => PreviewSale::run($plan->user, $plan, [
        'sold_on' => '2026-12-10',
        'sold_quantity' => '1',
        'unit_price' => '0.000001',
        'fees' => '92233720368547758.07',
        'reduce_target' => false,
    ]))->toThrow(ValidationException::class, 'Il risultato supera i limiti numerici supportati.');
    $this->assertDatabaseCount('sales', 0);
});

it('opens a successor when the closing target fits but another old increment would overflow', function () {
    $this->travelTo('2027-01-08 12:00:00');
    $plan = Plan::factory()->create(['start_period' => '2026-11-01', 'monthly_increment' => 4_000_000_000_000_000_000]);
    $input = ['monthly_increment' => '350', 'start_period' => '2027-01'];

    $preview = PreviewSuccessor::run($plan->user, $plan, $input);
    $successor = CreateSuccessor::run($plan->user, $plan, $input, $preview['fingerprint']);

    expect($successor->targetFor('2027-01-01'))->toBe(8_000_000_000_000_035_000);
});

it('does not carry an old opening cost into new shares when the original position was empty', function () {
    $this->travelTo('2026-12-10 12:00:00');
    $plan = Plan::factory()->create([
        'start_period' => '2026-11-01',
        'opening_period' => '2026-11-01',
        'opening_quantity' => 0,
        'opening_invested_amount' => 100_000,
        'opening_target_amount' => 75_000,
    ]);

    $observation = ['period' => '2026-12', 'unit_price' => '100', 'price_date' => '2026-12-10', 'purchased_quantity' => '2'];
    $confirmed = PreviewInvestment::run($plan->user, $plan, $observation);
    SaveInvestment::run($plan->user, $plan, $observation, $confirmed['fingerprint']);
    $sale = PreviewSale::run($plan->user, $plan, [
        'sold_on' => '2026-12-10', 'unit_price' => '120', 'sold_quantity' => '1', 'reduce_target' => false,
    ]);

    expect($sale['snapshot'])->toMatchArray(['sold_cost' => 10_000, 'realized_result' => 2_000, 'cost_after' => 10_000]);
});

it('values shares at the last historical sale price when the PAC closes without monthly observations', function () {
    $this->travelTo('2027-01-08 12:00:00');
    $plan = saleTestPlan();
    $input = ['sold_on' => '2026-12-10', 'unit_price' => '125', 'sold_quantity' => '20', 'reduce_target' => false];
    SaveSale::run($plan->user, $plan, $input, PreviewSale::run($plan->user, $plan, $input)['fingerprint']);
    $successor = ['monthly_increment' => '400', 'start_period' => '2027-01'];
    $confirmed = PreviewSuccessor::run($plan->user, $plan, $successor);
    CreateSuccessor::run($plan->user, $plan, $successor, $confirmed['fingerprint']);

    $history = app(PlanHistory::class)->forUser($plan->user, $plan->id);

    expect($history['quote'])->toBe('125');
    expect($history['quoteDate']->toDateString())->toBe('2026-12-10');
    expect($history['marketValue'])->toBe(1_625_000);
    expect($plan->instrument->refresh()->latest_price)->toBe('123');
});

it('shows only target reductions already in effect on the dashboard', function () {
    $this->travelTo('2026-12-10 12:00:00');
    $plan = saleTestPlan();
    $first = ['sold_on' => '2026-12-10', 'unit_price' => '123', 'sold_quantity' => '20', 'reduce_target' => true];
    SaveSale::run($plan->user, $plan, $first, PreviewSale::run($plan->user, $plan, $first)['fingerprint']);
    $observation = ['period' => '2026-12', 'unit_price' => '123', 'price_date' => '2026-12-10', 'purchased_quantity' => '0'];
    SaveInvestment::run($plan->user, $plan, $observation, PreviewInvestment::run($plan->user, $plan, $observation)['fingerprint']);
    $second = [...$first, 'sold_quantity' => '10'];
    SaveSale::run($plan->user, $plan, $second, PreviewSale::run($plan->user, $plan, $second)['fingerprint']);

    $overview = app(PortfolioOverview::class);
    expect($overview->forUser($plan->user)['positions'][0]['target'])->toBe(1_600_000);
    $this->travelTo('2027-01-08 12:00:00');
    expect($overview->forUser($plan->user)['positions'][0]['target'])->toBe(1_495_000);
});
