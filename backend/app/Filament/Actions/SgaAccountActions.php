<?php

namespace App\Filament\Actions;

use App\Actions\Auth\AprovisionarCuentaSgaAction;
use App\Models\Alumno;
use App\Models\Docente;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Facades\Auth;

class SgaAccountActions
{
    public static function columnaCuenta(): TextColumn
    {
        return TextColumn::make('user.userName')
            ->label('Cuenta SGA')
            ->badge()
            ->placeholder('Sin cuenta')
            ->color(fn (?string $state): string => filled($state) ? 'success' : 'warning');
    }

    public static function generarCuenta(?callable $afterAction = null): Action
    {
        return Action::make('generarCuentaSga')
            ->label('Generar cuenta SGA')
            ->icon(Heroicon::OutlinedUserPlus)
            ->visible(fn (Alumno|Docente $record): bool => $record->user_id === null)
            ->authorize(fn (Alumno|Docente $record): bool => Auth::user()?->can('update', $record) ?? false)
            ->action(function (Alumno|Docente $record) use ($afterAction): void {
                $user = $record instanceof Alumno
                    ? app(AprovisionarCuentaSgaAction::class)->paraAlumno($record)
                    : app(AprovisionarCuentaSgaAction::class)->paraDocente($record);

                if ($afterAction !== null) {
                    $afterAction($record);
                }

                Notification::make()
                    ->title('Cuenta SGA generada')
                    ->body("Usuario: {$user->userName} | Clave inicial: {$user->userName} (se pedirá cambiarla al ingresar).")
                    ->success()
                    ->send();
            });
    }

    public static function blanquearClave(?callable $afterAction = null): Action
    {
        return Action::make('blanquearClaveSga')
            ->label('Blanquear clave al DNI')
            ->icon(Heroicon::OutlinedKey)
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading('Blanquear contraseña al DNI')
            ->modalDescription('La contraseña volverá a ser el DNI y el usuario deberá cambiarla en su próximo ingreso al SGA.')
            ->visible(fn (Alumno|Docente $record): bool => $record->user_id !== null)
            ->authorize(fn (Alumno|Docente $record): bool => Auth::user()?->can('update', $record) ?? false)
            ->action(function (Alumno|Docente $record) use ($afterAction): void {
                /** @var User|null $user */
                $user = $record->user()->first();

                if ($user === null) {
                    Notification::make()
                        ->title('Sin usuario vinculado')
                        ->body('Generá primero la cuenta SGA para este registro.')
                        ->warning()
                        ->send();

                    return;
                }

                app(AprovisionarCuentaSgaAction::class)->blanquearClaveAlDni($user, (string) $record->dni);

                if ($afterAction !== null) {
                    $afterAction($record);
                }

                Notification::make()
                    ->title('Contraseña restablecida')
                    ->body("Usuario {$user->userName}: la clave actual es su DNI y se exigirá cambio al ingresar.")
                    ->success()
                    ->send();
            });
    }
}
