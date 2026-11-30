<?php

namespace App\Filament\Resources\Users;

use App\Actions\SetUserAdminStatus;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $modelLabel = 'utente';

    protected static ?string $pluralModelLabel = 'utenti';

    protected static ?string $navigationLabel = 'Utenti';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nome')->required()->maxLength(255),
            TextInput::make('email')->label('Email')->email()->required()->maxLength(255)
                ->unique(ignoreRecord: true),
            TextInput::make('password')->label('Password')->password()->minLength(12)->maxLength(72)
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (?string $state): bool => filled($state)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nome')->searchable()->sortable(),
                TextColumn::make('email')->label('Email')->searchable()->sortable(),
                IconColumn::make('is_admin')->label('Amministratore')->boolean(),
            ])
            ->recordActions([
                EditAction::make()->mutateRecordDataUsing(function (array $data): array {
                    unset($data['password']);

                    return $data;
                }),
                Action::make('manageAdminAccess')
                    ->label('Accesso admin')
                    ->authorize('manageAdminAccess')
                    ->schema([Toggle::make('is_admin')->label('Amministratore')])
                    ->fillForm(fn (User $record): array => ['is_admin' => $record->is_admin])
                    ->action(function (array $data, User $record): void {
                        SetUserAdminStatus::run(auth()->user(), $record, $data['is_admin']);
                    })
                    ->successNotificationTitle('Accesso aggiornato'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }
}
