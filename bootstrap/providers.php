<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use Livewire\LivewireServiceProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    LivewireServiceProvider::class,
];
