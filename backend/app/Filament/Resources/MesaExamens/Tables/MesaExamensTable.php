<?php

namespace App\Filament\Resources\MesaExamens\Tables;

use App\Actions\Mesas\CerrarMesaExamenAction;
use App\Enums\LlamadoExamen;
use App\Models\MesaExamen;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class MesaExamensTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('convocatoria.nombre')
                    ->label('Convocatoria')
                    ->searchable(),
                TextColumn::make('materia.nombre')
                    ->label('Materia')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('llamado')
                    ->label('Llamado')
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof LlamadoExamen ? $state->label() : (string) $state),
                TextColumn::make('fecha')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('inscripciones_count')
                    ->label('Inscriptos'),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'abierta' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('convocatoria_id')
                    ->label('Convocatoria')
                    ->relationship('convocatoria', 'nombre'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('cerrarMesa')
                    ->label('Cerrar Mesa')
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (MesaExamen $record): bool => $record->estado === 'abierta')
                    ->authorize(fn (): bool => Auth::user()?->can('mesas_examen.close') ?? false)
                    ->action(function (MesaExamen $record, CerrarMesaExamenAction $cerrarMesa): void {
                        /** @var User $actor */
                        $actor = Auth::user();
                        $res = $cerrarMesa->handle($record, $actor);

                        Notification::make()
                            ->title("Mesa cerrada: {$res['aprobados_consolidados']} aprobados, {$res['ausentes_marcados']} ausentes, {$res['actas_cerradas']} actas cerradas")
                            ->success()
                            ->send();
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
