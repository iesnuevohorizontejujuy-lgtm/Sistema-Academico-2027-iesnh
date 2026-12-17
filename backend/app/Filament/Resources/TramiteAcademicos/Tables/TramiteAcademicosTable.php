<?php

namespace App\Filament\Resources\TramiteAcademicos\Tables;

use App\Enums\EstadoTramiteAcademico;
use App\Models\TramiteAcademico;
use App\Models\User;
use App\Services\Tramites\TramiteAcademicoService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TramiteAcademicosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('codigo_seguimiento')
                    ->label('Código')
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('alumno.dni')
                    ->label('DNI')
                    ->searchable(),
                TextColumn::make('alumno.apellido')
                    ->label('Estudiante')
                    ->formatStateUsing(fn (mixed $state, TramiteAcademico $record): string => $record->alumno ? "{$record->alumno->apellido}, {$record->alumno->nombre}" : '-')
                    ->searchable(['apellido', 'nombre']),
                TextColumn::make('tipoTramite.nombre')
                    ->label('Trámite')
                    ->searchable(),
                TextColumn::make('carrera.nombre')
                    ->label('Carrera'),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof EstadoTramiteAcademico
                        ? $state->label()
                        : EstadoTramiteAcademico::from((string) $state)->label())
                    ->color(fn (mixed $state): string => match ($state instanceof EstadoTramiteAcademico ? $state : EstadoTramiteAcademico::from((string) $state)) {
                        EstadoTramiteAcademico::Aprobado, EstadoTramiteAcademico::Entregado => 'success',
                        EstadoTramiteAcademico::CargadoEnPlataforma, EstadoTramiteAcademico::ListoParaRetirar => 'info',
                        EstadoTramiteAcademico::Observado, EstadoTramiteAcademico::Rechazado => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('pago_status')
                    ->label('Pago')
                    ->badge()
                    ->placeholder('Sin arancel')
                    ->color(fn (?string $state): string => match ($state) {
                        'approved' => 'success',
                        'pending', 'in_process' => 'warning',
                        null => 'gray',
                        default => 'danger',
                    }),
                TextColumn::make('monto')
                    ->label('Monto')
                    ->money('ARS'),
                TextColumn::make('created_at')
                    ->label('Solicitado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('tipo_tramite_id')
                    ->label('Tipo de trámite')
                    ->relationship('tipoTramite', 'nombre'),
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options(collect(EstadoTramiteAcademico::cases())->mapWithKeys(
                        fn (EstadoTramiteAcademico $estado): array => [$estado->value => $estado->label()],
                    )->all()),
            ])
            ->recordActions([
                Action::make('gestionarEstado')
                    ->label('Gestionar')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->authorize(fn (TramiteAcademico $record): bool => Auth::user()?->can('update', $record) ?? false)
                    ->visible(function (TramiteAcademico $record): bool {
                        $estadoActual = $record->estado instanceof EstadoTramiteAcademico
                            ? $record->estado
                            : EstadoTramiteAcademico::from((string) $record->estado);

                        return TramiteAcademicoService::transicionesPara($estadoActual) !== [];
                    })
                    ->schema([
                        Select::make('estado')
                            ->label('Nuevo Estado')
                            ->options(function (TramiteAcademico $record): array {
                                $estadoActual = $record->estado instanceof EstadoTramiteAcademico
                                    ? $record->estado
                                    : EstadoTramiteAcademico::from((string) $record->estado);

                                return collect(TramiteAcademicoService::transicionesPara($estadoActual))
                                    ->mapWithKeys(fn (EstadoTramiteAcademico $estado): array => [$estado->value => $estado->label()])
                                    ->all();
                            })
                            ->required(),
                        Textarea::make('observaciones')
                            ->label('Observaciones / Comentario')
                            ->maxLength(1000),
                    ])
                    ->action(function (TramiteAcademico $record, array $data, TramiteAcademicoService $tramiteService): void {
                        /** @var User $actor */
                        $actor = Auth::user();

                        $tramiteService->transicionarEstado(
                            tramite: $record,
                            nuevoEstado: EstadoTramiteAcademico::from((string) $data['estado']),
                            actor: $actor,
                            observaciones: filled($data['observaciones'] ?? null) ? (string) $data['observaciones'] : null,
                        );

                        Notification::make()
                            ->title('Trámite actualizado')
                            ->success()
                            ->send();
                    }),
                Action::make('descargarPdf')
                    ->label('PDF')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->visible(function (TramiteAcademico $record): bool {
                        $estado = $record->estado instanceof EstadoTramiteAcademico
                            ? $record->estado
                            : EstadoTramiteAcademico::from((string) $record->estado);

                        return $record->archivo_respuesta_path !== null
                            || in_array($estado, [
                                EstadoTramiteAcademico::Aprobado,
                                EstadoTramiteAcademico::ListoParaRetirar,
                                EstadoTramiteAcademico::Entregado,
                            ], true);
                    })
                    ->action(function (TramiteAcademico $record, TramiteAcademicoService $tramiteService): StreamedResponse {
                        $pdf = $tramiteService->obtenerPdfBytes($record);

                        return response()->streamDownload(
                            static function () use ($pdf): void {
                                echo $pdf;
                            },
                            "tramite-{$record->codigo_seguimiento}.pdf",
                            ['Content-Type' => 'application/pdf'],
                        );
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('marcarCargadoEnPlataforma')
                        ->label('Marcar Cargado en Plataforma (BEGU/BEGUP)')
                        ->icon(Heroicon::OutlinedCloudArrowUp)
                        ->authorize(fn (): bool => Auth::user()?->can('tramites.manage') ?? false)
                        ->deselectRecordsAfterCompletion()
                        ->action(function (Collection $records, TramiteAcademicoService $tramiteService): void {
                            /** @var User $actor */
                            $actor = Auth::user();
                            $actualizados = $tramiteService->marcarCargadoEnPlataformaBegu($records, $actor);

                            Notification::make()
                                ->title("{$actualizados} trámite(s) marcados como Cargado en Plataforma.")
                                ->success()
                                ->send();
                        }),
                ]),
            ]);
    }
}
