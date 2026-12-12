<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users;

use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Support\AdminOnly;
use App\Filament\Support\FrenchLabels;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class UserResource extends Resource
{
    use AdminOnly;
    use FrenchLabels;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $modelLabel = 'utilisateur';

    protected static ?string $pluralModelLabel = 'utilisateurs';

    protected static string|\UnitEnum|null $navigationGroup = 'Réglages';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nom')->required()->maxLength(255),
            TextInput::make('email')->label('E-mail')->email()->required()->unique(ignoreRecord: true),
            Select::make('role')->label('Rôle')->options(UserRole::options())->required()->default(UserRole::Reception->value)
                ->disabled(fn (?User $record) => $record?->id === Auth::id())->dehydrated(fn (?User $record) => $record?->id !== Auth::id()),
            Toggle::make('is_active')->label('Compte actif')->default(true)
                ->disabled(fn (?User $record) => $record?->id === Auth::id())->dehydrated(fn (?User $record) => $record?->id !== Auth::id()),
            TextInput::make('password')->label('Mot de passe')->password()->revealable()->minLength(10)
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn (?string $state) => filled($state))
                ->helperText('Laisser vide pour ne pas changer.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Nom')->searchable(),
            TextColumn::make('email')->label('E-mail'),
            TextColumn::make('role')->label('Rôle')->badge()->formatStateUsing(fn (UserRole $state) => $state->label()),
            IconColumn::make('is_active')->label('Actif')->boolean(),
        ])->recordActions([EditAction::make()]);
    }

    public static function canDelete($record): bool
    {
        return false; // désactiver le compte plutôt que le supprimer (journal d'activité)
    }

    public static function getPages(): array
    {
        return ['index' => ListUsers::route('/'), 'create' => CreateUser::route('/create'), 'edit' => EditUser::route('/{record}/edit')];
    }
}
