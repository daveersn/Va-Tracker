<?php

namespace App\Filament\Resources\Instruments;

use App\Actions\DeleteInstrument;
use App\Actions\SaveInstrument;
use App\Actions\UpdateQuote;
use App\Filament\Resources\Instruments\Pages\ManageInstruments;
use App\Models\Instrument;
use App\Support\Decimal;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class InstrumentResource extends Resource
{
    protected static ?string $model = Instrument::class;

    protected static ?string $modelLabel = 'titolo';

    protected static ?string $pluralModelLabel = 'titoli e quotazioni';

    protected static ?string $navigationLabel = 'Titoli e quotazioni';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $recordTitleAttribute = 'ticker';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('ticker')->label('Ticker')->required()->maxLength(32),
            TextInput::make('name')->label('Nome')->required()->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('ticker')
            ->columns([
                TextColumn::make('ticker')->label('Ticker')->searchable()->sortable(),
                TextColumn::make('name')->label('Nome')->searchable()->sortable(),
                TextColumn::make('latest_price')->label('Ultima quotazione')
                    ->formatStateUsing(fn (string $state): string => Decimal::formatUnitPriceForDisplay($state).' €'),
                TextColumn::make('latest_price_date')->label('Data quotazione')->date('d/m/Y'),
            ])
            ->headerActions([
                CreateAction::make()->createAnother(false)
                    ->using(fn (array $data, Action $action): Instrument => self::saveInstrument($data, $action)),
            ])
            ->recordActions([
                EditAction::make()
                    ->using(fn (array $data, Instrument $record, Action $action): Instrument => self::saveInstrument($data, $action, $record)),
                Action::make('updateQuote')
                    ->label('Aggiorna quotazione')
                    ->authorize('updateQuote')
                    ->schema([
                        TextInput::make('unit_price')->label('Prezzo per quota (€)')->required(),
                        DatePicker::make('price_date')->label('Data del prezzo')->required(),
                        Hidden::make('expected_fingerprint')->required(),
                    ])
                    ->fillForm(fn (Instrument $record): array => [
                        'price_date' => today()->toDateString(),
                        'expected_fingerprint' => UpdateQuote::fingerprint($record),
                    ])
                    ->action(function (array $data, Instrument $record, Action $action): void {
                        $data['unit_price'] = str_replace(',', '.', trim($data['unit_price']));

                        self::runWithFormErrors($action, fn (): Instrument => UpdateQuote::run(
                            auth()->user(), $record, $data, $data['expected_fingerprint'],
                        ));
                    })
                    ->successNotificationTitle('Quotazione aggiornata'),
                DeleteAction::make()->using(function (Instrument $record, Action $action): bool {
                    try {
                        DeleteInstrument::run(auth()->user(), $record);
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title($exception->getMessage())->send();
                        $action->halt();
                    }

                    return true;
                }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageInstruments::route('/')];
    }

    private static function saveInstrument(array $data, Action $action, ?Instrument $record = null): Instrument
    {
        $data['name'] = trim($data['name']);

        return self::runWithFormErrors($action, fn (): Instrument => SaveInstrument::run(auth()->user(), $data, $record));
    }

    /** @param Closure(): Instrument $operation */
    private static function runWithFormErrors(Action $action, Closure $operation): Instrument
    {
        try {
            return $operation();
        } catch (ValidationException $exception) {
            $errors = $exception->errors();

            if (isset($errors['expected_fingerprint'])) {
                $errors['unit_price'] = ['La quotazione è cambiata. Riapri il modulo per vedere l’ultimo prezzo.'];
                unset($errors['expected_fingerprint']);
            }

            $livewire = $action->getLivewire();
            $path = $livewire->getSchema($livewire->getMountedActionSchemaName())->getStatePath();
            $messages = [];

            foreach ($errors as $field => $fieldErrors) {
                $messages[$path.'.'.$field] = $fieldErrors;
            }

            throw ValidationException::withMessages($messages);
        }
    }
}
