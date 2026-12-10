<?php

use App\Actions\PreviewInvestment;
use App\Actions\SaveInvestment;
use App\Livewire\InstrumentForm;
use App\Livewire\InvestmentForm;
use App\Livewire\PlanDetail;
use App\Livewire\PlanForm;
use App\Livewire\QuoteForm;
use App\Livewire\SaleForm;
use App\Models\Instrument;
use App\Models\Investment;
use App\Models\Plan;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo('2026-11-12 12:00:00');
});

it('protects the web pages and lets existing accounts sign in and out', function () {
    $user = User::factory()->create();
    $plan = Plan::factory()->for($user)->create();
    $detail = route('plans.show', $plan);

    $this->get('/')->assertRedirect(route('login'));
    $this->get($detail)->assertRedirect(route('login'));
    $this->get(route('login'))->assertOk()->assertSee('Accedi');

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'invalid'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect($detail);
    $this->assertAuthenticatedAs($user);

    $this->get('/')->assertOk()->assertSee('Panoramica')->assertSee($plan->instrument->ticker);
    $this->get(route('plans.index'))->assertOk()->assertSee('PAC attivi');
    $this->get(route('instruments.index'))->assertOk()->assertSee($plan->instrument->ticker);
    $this->get($detail)->assertOk()->assertSee('Calcola questo mese')->assertSee('Storico mensile');

    $this->post(route('logout'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('lets a local guest sign in as the configured development admin and resume their intended page', function () {
    $this->app->instance('env', 'local');
    $admin = User::factory()->create();
    $otherUser = User::factory()->create();
    $plan = Plan::factory()->for($admin)->create();
    config(['auth.development_admin_email' => $admin->email]);

    $detail = route('plans.show', $plan);
    $this->get($detail)->assertRedirect(route('login'));
    $this->get(route('login'))->assertOk()->assertSee('Accedi come admin');
    $this->post(route('login.development'))->assertStatus(419);
    $this->post(route('login.development'), ['_token' => csrf_token(), 'email' => $otherUser->email])
        ->assertRedirect($detail);

    $this->assertAuthenticatedAs($admin);
});

it('hides and rejects development sign-in in production or outside local hosts and addresses', function (string $environment, string $host, string $address) {
    $this->app->instance('env', $environment);
    $admin = User::factory()->create();
    config(['auth.development_admin_email' => $admin->email]);

    $this->withServerVariables(['REMOTE_ADDR' => $address]);
    $this->get("http://{$host}/login")->assertOk()->assertDontSee('Accedi come admin');
    $this->post("http://{$host}/login/sviluppo", ['_token' => csrf_token()])->assertNotFound();

    $this->assertGuest();
})->with([
    'production on a local host' => ['production', 'va-tracker.test', '127.0.0.1'],
    'a remote caller using the local host name' => ['local', 'va-tracker.test', '203.0.113.10'],
    'a caller through a public host' => ['staging', 'public.example.com', '127.0.0.1'],
]);

it('keeps the regular login available when the configured development account is missing', function () {
    $this->app->instance('env', 'local');
    config(['auth.development_admin_email' => 'missing@example.test']);

    $this->get(route('login'))->assertOk();
    $this->post(route('login.development'), ['_token' => csrf_token()])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('development_login');

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
});

it('keeps private plans and recordings off other accounts and unrelated URLs', function () {
    $plan = Plan::factory()->create();
    $otherPlan = Plan::factory()->create();
    $investment = Investment::factory()->for($otherPlan)->create();
    $user = $plan->user;
    $other = $otherPlan->user;

    $this->actingAs($user)
        ->get(route('investments.edit', ['plan' => $plan, 'investment' => $investment]))
        ->assertNotFound();

    $this->actingAs($other)->get(route('plans.show', $plan))->assertNotFound();
    $this->get(route('investments.create', $plan))->assertNotFound();
    $this->get(route('plans.edit', $plan))->assertNotFound();
});

it('previews the price, updates the actual amount and records the confirmed quantity', function () {
    $plan = Plan::factory()->create(['start_period' => '2026-11-01']);
    $this->actingAs($plan->user)->get(route('investments.create', $plan))->assertOk()->assertSee('Mese da registrare');
    $this->get(route('plans.index'))->assertOk()
        ->assertSee(route('plans.show', $plan))
        ->assertSee('Mese da registrare')
        ->assertDontSee(route('investments.create', $plan));

    $form = Livewire::test(InvestmentForm::class, ['plan' => $plan])
        ->call('save')->assertHasErrors('expected_fingerprint')
        ->set('unit_price', '52,50')
        ->call('calculate')
        ->assertHasNoErrors()
        ->assertSet('purchased_quantity', '14')
        ->assertSee('quote suggerite');

    $this->assertDatabaseCount('investments', 0);

    $form->set('purchased_quantity', '13')
        ->assertSet('calculation.snapshot.purchased_amount', 68250)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('plans.show', $plan));

    $this->assertDatabaseHas('investments', ['plan_id' => $plan->id, 'purchased_quantity' => 13, 'purchased_amount' => 68250]);
    $this->get(route('plans.show', $plan))->assertOk()->assertSee('Registrazione salvata.')->assertSee('Registrato');
    $this->get(route('plans.index'))->assertOk()->assertSee('Mese registrato')->assertSee('682,50 €');
});

it('supports a fresh preview and a confirmed month with zero purchases', function () {
    $plan = Plan::factory()->create(['start_period' => '2026-11-01']);
    $form = Livewire::actingAs($plan->user)->test(InvestmentForm::class, ['plan' => $plan])
        ->set('unit_price', '50')
        ->call('calculate');

    $plan->update(['monthly_increment' => '350.00']);

    $form->call('save')->assertHasErrors('expected_fingerprint')->assertSet('calculation', null);
    $this->assertDatabaseCount('investments', 0);

    $form->call('calculate')->set('purchased_quantity', '0')
        ->assertSee('Registra senza acquisto')
        ->call('save')->assertHasNoErrors()->assertRedirect(route('plans.show', $plan));

    $this->assertDatabaseHas('investments', ['plan_id' => $plan->id, 'purchased_quantity' => 0]);
    $this->get(route('plans.index'))->assertOk()->assertSee('Mese registrato')->assertSee('Nessun acquisto');
});

it('corrects and deletes the latest record through the web components', function () {
    $plan = Plan::factory()->create(['start_period' => '2026-11-01']);
    $input = ['period' => '2026-11', 'price_date' => '2026-11-12', 'unit_price' => '50', 'purchased_quantity' => '10'];
    $preview = PreviewInvestment::run($plan->user, $plan, $input);
    $investment = SaveInvestment::run($plan->user, $plan, $input, $preview['fingerprint']);

    $this->actingAs($plan->user)
        ->get(route('investments.edit', [$plan, $investment]))->assertOk()->assertSee('Correggi registrazione');

    Livewire::test(InvestmentForm::class, ['plan' => $plan, 'investment' => $investment])
        ->set('unit_price', '55')->call('calculate')
        ->set('purchased_quantity', '9')
        ->call('save')->assertHasNoErrors()->assertRedirect(route('plans.show', $plan));

    $this->assertDatabaseHas('investments', ['id' => $investment->id, 'purchased_quantity' => 9]);
    Livewire::test(PlanDetail::class, ['plan' => $plan->fresh()])
        ->call('deleteInvestment')->assertHasNoErrors()->assertRedirect(route('plans.show', $plan));

    $this->assertModelMissing($investment);
    expect($plan->instrument->fresh()->latest_price)->toBe('50');
});

it('opens a plan with a balance and connects a successor through their forms', function () {
    $user = User::factory()->create();
    $instrument = Instrument::factory()->create();
    $this->actingAs($user)->get(route('plans.create'))->assertOk()->assertSee('Nuovo PAC');

    Livewire::test(PlanForm::class)
        ->set('instrument_id', (string) $instrument->id)
        ->set('start_period', '2026-09')
        ->set('monthly_increment', '200')
        ->set('opening_mode', 'existing')
        ->set('opening_period', '2026-10')
        ->set('opening_quantity', '4')
        ->set('opening_invested_amount', '450')
        ->set('opening_virtual_liquidity', '0')
        ->call('preview')->assertHasNoErrors()->assertSee('Primo obiettivo')
        ->call('save')->assertHasNoErrors();

    $plan = Plan::query()->sole();
    $this->get(route('plans.edit', $plan))->assertOk()->assertSee('Modifica configurazione');
    $this->get(route('plans.successor', $plan))->assertOk()->assertSee('Prosegui il PAC');

    Livewire::test(PlanForm::class, ['plan' => $plan, 'successor' => true])
        ->set('monthly_increment', '250')
        ->call('preview')->assertHasNoErrors()->assertSee('Conferma nuovo PAC')
        ->call('save')->assertHasNoErrors();

    $this->assertDatabaseHas('plans', ['id' => $plan->id, 'status' => 'closed']);
    $this->assertDatabaseHas('plans', ['previous_plan_id' => $plan->id, 'opening_quantity' => 4, 'monthly_increment' => 25000]);
});

it('adds an instrument, updates its quote and returns to the relevant plan', function () {
    $user = User::factory()->admin()->create();
    $this->actingAs($user)->get(route('instruments.create'))->assertOk()->assertSee('Nuovo titolo');

    Livewire::test(InstrumentForm::class)
        ->set('ticker', 'swda')->set('name', 'MSCI World')
        ->call('save')->assertHasNoErrors()->assertRedirect(route('instruments.index'));

    $instrument = Instrument::query()->sole();
    $plan = Plan::factory()->for($user)->for($instrument)->create();
    $this->get(route('instruments.edit', $instrument))->assertOk()->assertSee('Modifica titolo');
    $this->get(route('quotes.edit', ['instrument' => $instrument, 'pac' => $plan->id]))
        ->assertOk()->assertSee('Torna a SWDA');

    Livewire::withQueryParams(['pac' => $plan->id])->test(QuoteForm::class, ['instrument' => $instrument])
        ->set('unit_price', '123,456789')->call('save')
        ->assertHasNoErrors()->assertRedirect(route('plans.show', $plan));

    $this->assertDatabaseHas('instruments', ['id' => $instrument->id, 'ticker' => 'SWDA', 'latest_price' => 123456789]);

    $quoteForm = Livewire::withQueryParams(['pac' => $plan->id])->test(QuoteForm::class, ['instrument' => $instrument->refresh()])
        ->assertDontSee('Sto correggendo una quotazione precedente')
        ->set('unit_price', '125')
        ->set('price_date', '2026-11-11')
        ->call('save')->assertHasErrors('price_date');

    $this->assertDatabaseHas('instruments', ['id' => $instrument->id, 'latest_price' => 123456789, 'latest_price_date' => '2026-11-12']);

    $quoteForm->set('price_date', '2026-11-12')->call('save')->assertRedirect(route('plans.show', $plan));
    $this->assertDatabaseHas('instruments', ['id' => $instrument->id, 'latest_price' => 125000000, 'latest_price_date' => '2026-11-12']);
});

it('registers, corrects and removes a sale through the plan pages', function () {
    $this->travelTo('2026-12-10 12:00:00');
    $plan = Plan::factory()->create([
        'start_period' => '2026-11-01',
        'opening_period' => '2026-10-01',
        'opening_quantity' => 150,
        'opening_invested_amount' => 1_598_465,
        'opening_target_amount' => 1_950_000,
        'monthly_increment' => 35_000,
    ]);
    $other = User::factory()->create();
    $create = route('sales.create', $plan);
    $this->get($create)->assertRedirect(route('login'));
    $this->actingAs($other)->get($create)->assertNotFound();
    $this->actingAs($plan->user)->get($create)->assertOk()->assertSee('Registra vendita');

    $form = Livewire::test(SaleForm::class, ['plan' => $plan])
        ->set('sold_quantity', '151')->set('unit_price', '123,00')
        ->call('calculate')->assertHasErrors('sold_quantity')
        ->set('sold_quantity', '20')
        ->set('reduce_target', '1')
        ->call('calculate')->assertHasNoErrors()
        ->assertSee('328,71 €')->assertSee('Obiettivo ridotto da 20.200,00 € a 16.000,00 €');
    $this->assertDatabaseCount('sales', 0);
    $form->set('fees', '5')->call('save')->assertHasErrors('expected_fingerprint')
        ->call('calculate')->assertSee('323,71 €')
        ->call('save')->assertHasNoErrors()->assertRedirect(route('plans.show', $plan));

    $sale = $plan->sales()->sole();
    $this->get(route('plans.show', $plan))->assertOk()
        ->assertSee('Costo delle quote rimaste')->assertSee('13.853,36 €')
        ->assertSee('2.455,00 €')->assertSee('Correggi vendita')->assertSee('Elimina vendita');
    $this->get(route('sales.edit', [$plan, $sale]))->assertOk()->assertSee('Correggi vendita');
    $this->actingAs($other)->get(route('sales.edit', [$plan, $sale]))->assertNotFound();
    $this->actingAs($plan->user);

    Livewire::test(SaleForm::class, ['plan' => $plan, 'sale' => $sale])
        ->set('reduce_target', '0')
        ->call('calculate')->assertSee('Obiettivo mantenuto.')->assertSee('Base di calcolo: 20.200,00 €')
        ->call('save')->assertHasNoErrors()->assertRedirect(route('plans.show', $plan));
    Livewire::test(PlanDetail::class, ['plan' => $plan->refresh()])
        ->call('deleteSale')->assertHasNoErrors()->assertRedirect(route('plans.show', $plan));
    $this->assertModelMissing($sale);
    expect($plan->refresh()->quantity())->toBe(150);
});

it('shows the actual January target in both the sale preview and its saved history', function () {
    $this->travelTo('2026-12-10 12:00:00');
    $plan = Plan::factory()->create([
        'start_period' => '2026-11-01',
        'opening_period' => '2026-10-01',
        'opening_quantity' => 150,
        'opening_invested_amount' => 1_598_465,
        'opening_target_amount' => 1_950_000,
        'monthly_increment' => 35_000,
    ]);
    $observation = ['period' => '2026-12', 'unit_price' => '123', 'price_date' => '2026-12-10', 'purchased_quantity' => '0'];
    $confirmed = PreviewInvestment::run($plan->user, $plan, $observation);
    SaveInvestment::run($plan->user, $plan, $observation, $confirmed['fingerprint']);
    $this->actingAs($plan->user);

    Livewire::test(SaleForm::class, ['plan' => $plan->refresh()])
        ->set('sold_quantity', '20')
        ->set('unit_price', '123')
        ->set('reduce_target', '1')
        ->call('calculate')->assertHasNoErrors()
        ->assertSee('gennaio 2027')->assertSee('16.350,00 €')
        ->call('save')->assertHasNoErrors();

    $this->get(route('plans.show', $plan))->assertOk()
        ->assertSee('Obiettivo ridotto da 20.200,00 € a 16.000,00 €')
        ->assertSee('gennaio 2027')->assertSee('16.350,00 €');
    expect($plan->refresh()->targetFor('2026-12-01'))->toBe(2_020_000);
});

it('shows when a sale becomes available if the opening balance covers the current month', function () {
    $this->travelTo('2026-12-10 12:00:00');
    $plan = Plan::factory()->create([
        'start_period' => '2026-11-01',
        'opening_period' => '2026-12-01',
        'opening_quantity' => 10,
        'opening_invested_amount' => 100_000,
        'opening_target_amount' => 150_000,
    ]);
    $this->actingAs($plan->user);

    $this->get(route('plans.show', $plan))->assertOk()
        ->assertDontSee('Registra vendita')
        ->assertSee('Puoi registrare una vendita dal 1 gennaio 2027.');

    $this->travelTo('2027-01-01 12:00:00');
    $this->get(route('sales.create', $plan))->assertOk()->assertSee('min="2027-01-01"', escape: false);
});

it('hides sale management in an outdated detail after declining its stale deletion', function () {
    $this->travelTo('2026-12-10 12:00:00');
    $plan = Plan::factory()->create([
        'start_period' => '2026-11-01',
        'opening_period' => '2026-11-01',
        'opening_quantity' => 10,
        'opening_invested_amount' => 100_000,
        'opening_target_amount' => 75_000,
    ]);
    $this->actingAs($plan->user);

    Livewire::test(SaleForm::class, ['plan' => $plan])->set('sold_quantity', '1')->set('unit_price', '111')->call('calculate')->call('save');
    $oldDetail = Livewire::test(PlanDetail::class, ['plan' => $plan->refresh()])
        ->assertSee('Correggi vendita')->assertSee('Elimina vendita');
    Livewire::test(SaleForm::class, ['plan' => $plan])->set('sold_quantity', '1')->set('unit_price', '112')->call('calculate')->call('save');

    $oldDetail->call('deleteSale')->assertHasErrors('sale')
        ->assertDontSee('Correggi vendita')->assertDontSee('Elimina vendita');

    $this->assertDatabaseCount('sales', 2);
    $this->get(route('plans.show', $plan))->assertOk()->assertSee('Correggi vendita')->assertSee('Elimina vendita');
});
