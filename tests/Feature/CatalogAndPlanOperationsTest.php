<?php

use App\Actions\DeletePlan;
use App\Actions\OpenPlan;
use App\Actions\PreviewPlan;
use App\Actions\SaveInstrument;
use App\Actions\UpdatePlanConfiguration;
use App\Actions\UpdateQuote;
use App\Models\Instrument;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Validation\ValidationException;

it('creates and edits a ticker while preserving the initial six decimal quote', function () {
    $user = User::factory()->admin()->create();
    $instrument = SaveInstrument::run($user, [
        'ticker' => ' swda ',
        'name' => 'World',
        'initial_price' => '123.456789',
        'initial_price_date' => '2026-11-10',
    ]);

    SaveInstrument::run($user, ['ticker' => 'SWDA', 'name' => 'Nuovo nome'], $instrument);

    $this->assertDatabaseHas('instruments', ['id' => $instrument->id, 'ticker' => 'SWDA', 'name' => 'Nuovo nome', 'latest_price' => 123456789]);
});

it('updates a changed quote only after its latest version is confirmed', function () {
    $user = User::factory()->create();
    $instrument = Instrument::factory()->create(['latest_price' => '100', 'latest_price_date' => '2026-11-10']);
    $fingerprint = UpdateQuote::fingerprint($instrument);
    $correction = ['unit_price' => '110.123456', 'price_date' => '2026-11-12'];
    UpdateQuote::run($user, $instrument, ['unit_price' => '105', 'price_date' => '2026-11-11'], $fingerprint);

    expect(fn () => UpdateQuote::run($user, $instrument, $correction, $fingerprint))->toThrow(ValidationException::class);
    expect($instrument->refresh()->latest_price)->toBe('105');

    UpdateQuote::run($user, $instrument, $correction, UpdateQuote::fingerprint($instrument));

    $this->assertDatabaseHas('instruments', ['id' => $instrument->id, 'latest_price' => 110123456, 'latest_price_date' => '2026-11-12']);
});

it('previews the first target and opens a PAC with the existing balance', function () {
    $user = User::factory()->create();
    $instrument = Instrument::factory()->create();
    $input = [
        'instrument_id' => $instrument->id, 'monthly_increment' => '750.00', 'start_period' => '2026-01',
        'opening_mode' => 'existing', 'opening_period' => '2026-10', 'opening_quantity' => '40',
        'opening_invested_amount' => '6000.00', 'opening_virtual_liquidity' => '100.00',
    ];

    $preview = PreviewPlan::run($user, $input);

    expect($preview['first_target_amount'])->toBe(825000);
    $this->assertDatabaseCount('plans', 0);

    $plan = OpenPlan::run($user, $input);

    $this->assertDatabaseHas('plans', ['id' => $plan->id, 'monthly_increment' => 75000, 'opening_target_amount' => 750000]);
    $this->assertDatabaseCount('investments', 0);
});

it('keeps the fixed increment during configuration review and rejects stale deletion', function () {
    $user = User::factory()->create();
    $plan = Plan::factory()->for($user)->create();
    $input = ['instrument_id' => $plan->instrument_id, 'start_period' => '2026-02', 'opening_mode' => 'zero'];
    $fingerprint = $plan->stateFingerprint();

    $preview = PreviewPlan::run($user, $input, $plan);
    expect($preview['monthly_increment'])->toBe(75000);

    $updated = UpdatePlanConfiguration::run($user, $plan, $input, $fingerprint);
    $this->assertDatabaseHas('plans', ['id' => $plan->id, 'monthly_increment' => 75000, 'start_period' => '2026-02-01']);

    $deletionFingerprint = $updated->stateFingerprint();
    $updated->update(['start_period' => '2026-03-01']);

    expect(fn () => DeletePlan::run($user, $updated, $deletionFingerprint))->toThrow(ValidationException::class);
    $this->assertModelExists($updated);
});
