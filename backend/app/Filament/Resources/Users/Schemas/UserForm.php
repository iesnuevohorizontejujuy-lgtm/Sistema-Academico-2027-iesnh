<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use App\Support\BackendRoleAssignments;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Cuenta y Acceso')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nombre completo')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('userName')
                            ->label('Usuario / DNI')
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        TextInput::make('password')
                            ->label('Contraseña')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state)),
                        Select::make('roles')
                            ->label('Roles')
                            ->multiple()
                            ->required()
                            ->options(function (): array {
                                $actor = Auth::user();

                                return $actor instanceof User
                                    ? BackendRoleAssignments::assignableRolesFor($actor)
                                    : [];
                            })
                            ->dehydrated(false)
                            ->afterStateHydrated(function (Select $component, ?User $record): void {
                                if ($record !== null) {
                                    $component->state($record->getRoleNames()->values()->all());
                                }
                            }),
                        Toggle::make('must_change_password')
                            ->label('Debe cambiar contraseña al ingresar')
                            ->default(true),
                    ]),
            ]);
    }
}
