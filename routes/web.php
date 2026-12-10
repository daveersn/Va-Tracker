<?php

use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\SessionController;
use App\Livewire\InstrumentForm;
use App\Livewire\InvestmentForm;
use App\Livewire\PlanDetail;
use App\Livewire\PlanForm;
use App\Livewire\QuoteForm;
use App\Livewire\SaleForm;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->name('login.store');
    Route::post('/login/sviluppo', [SessionController::class, 'storeDevelopment'])->name('login.development');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/', [PortfolioController::class, 'overview'])->name('dashboard');
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');

    Route::get('/pacs', [PortfolioController::class, 'plans'])->name('plans.index');
    Route::livewire('/pacs/nuovo', PlanForm::class)->name('plans.create');
    Route::livewire('/pac/{plan}', PlanDetail::class)->whereNumber('plan')->name('plans.show');
    Route::livewire('/pac/{plan}/configurazione', PlanForm::class)->whereNumber('plan')->name('plans.edit');
    Route::livewire('/pac/{plan}/prosegui', PlanForm::class)->whereNumber('plan')->defaults('successor', true)->name('plans.successor');
    Route::livewire('/pac/{plan}/investimento', InvestmentForm::class)->whereNumber('plan')->name('investments.create');
    Route::livewire('/pac/{plan}/investimento/{investment}', InvestmentForm::class)
        ->whereNumber(['plan', 'investment'])->name('investments.edit');
    Route::livewire('/pac/{plan}/vendita', SaleForm::class)->whereNumber('plan')->name('sales.create');
    Route::livewire('/pac/{plan}/vendita/{sale}', SaleForm::class)
        ->whereNumber(['plan', 'sale'])->scopeBindings()->name('sales.edit');

    Route::get('/instruments', [PortfolioController::class, 'instruments'])->name('instruments.index');
    Route::livewire('/instruments/nuovo', InstrumentForm::class)->name('instruments.create');
    Route::livewire('/instruments/{instrument}/modifica', InstrumentForm::class)->whereNumber('instrument')->name('instruments.edit');
    Route::livewire('/instruments/{instrument}/quotazione', QuoteForm::class)->whereNumber('instrument')->name('quotes.edit');
});
