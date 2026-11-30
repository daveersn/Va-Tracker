<?php

namespace App\Filament\Resources\Plans;

use App\Filament\Resources\Plans\Pages\ManagePlans;
use App\Models\Plan;
use App\Support\Decimal;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class PlanResource extends Resource
{
    protected static ?string $model = Plan::class;

    protected static ?string $modelLabel = 'PAC';

    protected static ?string $pluralModelLabel = 'PAC';

    protected static string|UnitEnum|null $navigationGroup = 'PAC e investimenti';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('user.email')->label('Utente'),
            TextEntry::make('instrument.ticker')->label('Titolo'),
            TextEntry::make('status')->label('Stato')->formatStateUsing(self::statusLabel(...)),
            TextEntry::make('start_period')->label('Mese di avvio')->date('m/Y'),
            TextEntry::make('closed_period')->label('Mese di chiusura')->date('m/Y'),
            TextEntry::make('monthly_increment')->label('Incremento mensile')
                ->state(fn (Plan $record): string => Decimal::formatEuro((int) $record->getRawOriginal('monthly_increment'))),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')->label('PAC')->sortable(),
                TextColumn::make('user.email')->label('Utente')->searchable(),
                TextColumn::make('instrument.ticker')->label('Titolo')->searchable(),
                TextColumn::make('status')->label('Stato')->formatStateUsing(self::statusLabel(...)),
                TextColumn::make('start_period')->label('Mese di avvio')->date('m/Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Stato')->options(['active' => 'Attivo', 'closed' => 'Chiuso']),
                SelectFilter::make('instrument')->label('Titolo')->relationship('instrument', 'ticker')->searchable(),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePlans::route('/')];
    }

    private static function statusLabel(string $state): string
    {
        return $state === 'active' ? 'Attivo' : 'Chiuso';
    }
}
