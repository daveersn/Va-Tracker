<?php

namespace App\Filament\Resources\Investments;

use App\Filament\Resources\Investments\Pages\ManageInvestments;
use App\Models\Investment;
use App\Support\Decimal;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class InvestmentResource extends Resource
{
    protected static ?string $model = Investment::class;

    protected static ?string $modelLabel = 'investimento';

    protected static ?string $pluralModelLabel = 'investimenti';

    protected static ?string $navigationLabel = 'Investimenti';

    protected static string|UnitEnum|null $navigationGroup = 'PAC e investimenti';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('plan_id')->label('PAC'),
            TextEntry::make('plan.user.email')->label('Utente'),
            TextEntry::make('plan.instrument.ticker')->label('Titolo'),
            TextEntry::make('period')->label('Mese')->date('m/Y'),
            TextEntry::make('price_date')->label('Data del prezzo')->date('d/m/Y'),
            TextEntry::make('unit_price')->label('Prezzo per quota')
                ->formatStateUsing(fn (string $state): string => Decimal::formatUnitPriceForDisplay($state).' €'),
            TextEntry::make('purchased_quantity')->label('Quote acquistate'),
            TextEntry::make('purchased_amount')->label('Importo acquistato')
                ->state(fn (Investment $record): string => Decimal::formatEuro((int) $record->getRawOriginal('purchased_amount'))),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('period', 'desc')
            ->columns([
                TextColumn::make('period')->label('Mese')->date('m/Y')->sortable(),
                TextColumn::make('plan_id')->label('PAC')->sortable(),
                TextColumn::make('plan.user.email')->label('Utente')->searchable(),
                TextColumn::make('plan.instrument.ticker')->label('Titolo')->searchable(),
                TextColumn::make('purchased_quantity')->label('Quote acquistate'),
                TextColumn::make('purchased_amount')->label('Importo acquistato')
                    ->state(fn (Investment $record): string => Decimal::formatEuro((int) $record->getRawOriginal('purchased_amount'))),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageInvestments::route('/')];
    }
}
