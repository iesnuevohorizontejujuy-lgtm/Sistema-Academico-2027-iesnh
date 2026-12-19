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
            ->visible(fn (Alumno|Docente|User $record): bool => $record instanceof User
                ? filled($record->alumno?->dni)
                : $record->user_id !== null)
            ->authorize(fn (Alumno|Docente|User $record): bool => Auth::user()?->can('update', $record) ?? false)
            ->action(function (Alumno|Docente|User $record) use ($afterAction): void {
                $user = $record instanceof User ? $record : $record->user()->first();
                $dni = $record instanceof User ? $record->alumno()->first()?->dni : $record->dni;

                if ($user === null || blank($dni)) {
                    Notification::make()
                        ->title('No se pudo restablecer la contraseña')
                        ->body('Verificá que la cuenta esté vinculada a un perfil con DNI.')
                        ->warning()
                        ->send();

                    return;
                }

                app(AprovisionarCuentaSgaAction::class)->blanquearClaveAlDni($user, (string) $dni);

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
