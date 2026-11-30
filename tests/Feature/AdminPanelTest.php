<?php

use App\Actions\DeleteInstrument;
use App\Actions\SetUserAdminStatus;
use App\Filament\Resources\Instruments\Pages\ManageInstruments;
use App\Filament\Resources\Investments\Pages\ManageInvestments;
use App\Filament\Resources\Plans\Pages\ManagePlans;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Livewire\InstrumentForm;
use App\Livewire\InvestmentForm;
use App\Livewire\QuoteForm;
use App\Models\Instrument;
use App\Models\Investment;
use App\Models\Plan;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('redirects guests to the admin login and forbids ordinary accounts from every admin page', function () {
    $user = User::factory()->create();

    $this->get('/admin')->assertRedirect(route('filament.admin.auth.login'));
    $this->get('/admin/login')->assertOk()->assertSee('VA Tracker Admin');
    $this->actingAs($user);

    foreach (['/admin', '/admin/users', '/admin/instruments', '/admin/plans', '/admin/investments'] as $path) {
        $this->get($path)->assertForbidden();
    }
});

it('lets an administrator open the panel and consult other users’ plans and investments', function () {
    $plan = Plan::factory()->create();
    $investment = Investment::factory()->for($plan)->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->get('/admin')->assertRedirect(route('filament.admin.resources.users.index'));
    $this->get('/admin/users')->assertOk()->assertSee($plan->user->email);
    $this->get('/admin/instruments')->assertOk()->assertSee($plan->instrument->ticker);
    $this->get('/admin/plans')->assertOk()->assertSee($plan->user->email);
    $this->get('/admin/investments')->assertOk()->assertSee($plan->instrument->ticker);

    Livewire::test(ManagePlans::class)
        ->assertActionDoesNotExist('create')
        ->assertActionDoesNotExist(TestAction::make('edit')->table($plan))
        ->assertActionDoesNotExist(TestAction::make('delete')->table($plan))
        ->mountAction(TestAction::make('view')->table($plan))
        ->assertActionMounted()
        ->assertSchemaComponentExists('monthly_increment');

    Livewire::test(ManageInvestments::class)
        ->assertActionDoesNotExist('create')
        ->assertActionDoesNotExist(TestAction::make('edit')->table($investment))
        ->assertActionDoesNotExist(TestAction::make('delete')->table($investment))
        ->mountAction(TestAction::make('view')->table($investment))
        ->assertActionMounted()
        ->assertSchemaComponentExists('unit_price');
});

it('grants the first administrator only to the account specified in the command', function () {
    $account = User::factory()->create();
    $other = User::factory()->create();

    $this->artisan('app:grant-admin-access', ['email' => 'missing@example.test'])->assertFailed();
    $this->artisan('app:grant-admin-access', ['email' => $account->email])->assertSuccessful();

    expect($account->refresh()->is_admin)->toBeTrue()
        ->and($other->refresh()->is_admin)->toBeFalse();
});

it('lets administrators create accounts, edit their details and grant or revoke admin access', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);
    $email = 'new-user@example.test';
    $page = Livewire::test(ManageUsers::class);

    $page->callAction('create', ['name' => 'New User', 'email' => $email, 'password' => 'initial-password'])
        ->assertHasNoActionErrors();

    $account = User::query()->where('email', $email)->sole();
    expect($account->is_admin)->toBeFalse();
    expect(Hash::check('initial-password', $account->password))->toBeTrue();

    $page->callAction(TestAction::make('edit')->table($account), ['name' => 'Updated User', 'email' => $email, 'password' => null])
        ->assertHasNoActionErrors();
    $this->assertDatabaseHas('users', ['id' => $account->id, 'name' => 'Updated User', 'password' => $account->password]);

    $roleAction = TestAction::make('manageAdminAccess')->table($account);
    $page->callAction($roleAction, ['is_admin' => true])->assertHasNoActionErrors();
    expect($account->refresh()->is_admin)->toBeTrue();

    $page->callAction($roleAction, ['is_admin' => false])->assertHasNoActionErrors();
    expect($account->refresh()->is_admin)->toBeFalse();

    $page->assertActionHidden(TestAction::make('manageAdminAccess')->table($admin));
    expect(fn () => SetUserAdminStatus::run($admin, $admin, false))->toThrow(AuthorizationException::class);
});

it('lets administrators manage catalog records and their quotes through the panel', function () {
    $this->actingAs(User::factory()->admin()->create());
    $page = Livewire::test(ManageInstruments::class);

    $page->callAction(TestAction::make('create')->table(), ['ticker' => ' swda ', 'name' => 'World'])
        ->assertHasNoActionErrors();

    $instrument = Instrument::query()->sole();
    $page->callAction(TestAction::make('edit')->table($instrument), ['ticker' => 'SWDA', 'name' => 'MSCI World'])
        ->assertHasNoActionErrors();
    $this->assertDatabaseHas('instruments', ['id' => $instrument->id, 'ticker' => 'SWDA', 'name' => 'MSCI World']);

    $quoteAction = TestAction::make('updateQuote')->table($instrument);
    $page->callAction($quoteAction, ['unit_price' => '102,123456', 'price_date' => '2026-11-12'])
        ->assertHasNoActionErrors();
    $this->assertDatabaseHas('instruments', ['id' => $instrument->id, 'latest_price' => 102123456]);

    $page->callAction($quoteAction, ['unit_price' => '101', 'price_date' => '2026-11-11'])
        ->assertHasActionErrors(['price_date']);
    $page->unmountAction();

    $page->callAction(TestAction::make('delete')->table($instrument));
    $this->assertModelMissing($instrument);
});

it('lets ordinary users consult the catalog and update quotes while blocking changes to catalog entries', function () {
    $instrument = Instrument::factory()->create();
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->get(route('instruments.index'))->assertOk()
        ->assertSee($instrument->ticker)
        ->assertDontSee(route('instruments.edit', $instrument))
        ->assertSee(route('quotes.edit', $instrument));
    $this->get(route('instruments.create'))->assertForbidden();
    $this->get(route('instruments.edit', $instrument))->assertForbidden();
    $this->get(route('quotes.edit', $instrument))->assertOk();

    expect(fn () => DeleteInstrument::run($user, $instrument))->toThrow(AuthorizationException::class);
    $this->assertModelExists($instrument);
});

it('blocks a catalog deletion submitted from a form opened before admin access was revoked', function () {
    $admin = User::factory()->admin()->create();
    $instrument = Instrument::factory()->create();
    $form = Livewire::actingAs($admin)->test(InstrumentForm::class, ['instrument' => $instrument]);
    SetUserAdminStatus::run(User::factory()->admin()->create(), $admin, false);
    $this->actingAs($admin->refresh());

    $form->call('delete')->assertForbidden();

    $this->assertModelExists($instrument);
});

it('lets an ordinary user publish a shared quote both from an investment and from the catalog', function () {
    $this->travelTo('2026-11-12 12:00:00');
    $instrument = Instrument::factory()->create(['latest_price' => '100', 'latest_price_date' => '2026-11-10']);
    $plan = Plan::factory()->for($instrument)->create(['start_period' => '2026-11-01']);
    $otherPlan = Plan::factory()->for($instrument)->create(['start_period' => '2026-11-01']);

    Livewire::actingAs($plan->user)->test(InvestmentForm::class, ['plan' => $plan])
        ->set('unit_price', '200')->call('calculate')->set('purchased_quantity', '1')
        ->call('save')->assertHasNoErrors();

    $this->assertDatabaseHas('investments', ['plan_id' => $plan->id, 'unit_price' => 200000000]);
    $this->assertDatabaseHas('instruments', ['id' => $instrument->id, 'latest_price' => 200000000]);
    $this->actingAs($otherPlan->user)->get(route('plans.show', $otherPlan))->assertOk()->assertSee('200,00 €');

    Livewire::test(QuoteForm::class, ['instrument' => $instrument->refresh()])
        ->set('unit_price', '300')->call('save')->assertHasNoErrors();

    $this->assertDatabaseHas('instruments', ['id' => $instrument->id, 'latest_price' => 300000000]);
    $this->actingAs($plan->user)->get(route('plans.show', $plan))->assertOk()->assertSee('300,00 €');
});
