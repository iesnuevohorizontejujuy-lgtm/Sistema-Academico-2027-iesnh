<?php

namespace App\Filament\Resources\FichaPermisoExamens\Tables;

use App\Models\FichaPermisoExamen;
use App\Services\Inscripcion\FichaPermisoPdfService;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FichaPermisoExamensTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('public_token')
                    ->label('Token')
                    ->copyable()
                    ->limit(12),
                TextColumn::make('dni')
                    ->label('DNI')
                    ->searchable(),
                TextColumn::make('apellido')
                    ->label('Alumno')
                    ->formatStateUsing(fn (mixed $state, FichaPermisoExamen $record): string => "{$record->apellido}, {$record->nombres}")
                    ->searchable(),
                TextColumn::make('carrera.nombre')
                    ->label('Carrera'),
                TextColumn::make('convocatoria.nombre')
                    ->label('Convocatoria'),
                TextColumn::make('items_count')
                    ->label('Mesas'),
                TextColumn::make('monto')
                    ->label('Monto')
                    ->money('ARS'),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'pending', 'in_process', 'payment_pending' => 'warning',
                        default => 'danger',
                    }),
            ])
            ->filters([
                SelectFilter::make('convocatoria_id')
                    ->label('Convocatoria')
                    ->relationship('convocatoria', 'nombre'),
            ])
            ->recordActions([
                Action::make('descargarPdf')
                    ->label('PDF')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->visible(fn (FichaPermisoExamen $record): bool => $record->status === 'approved')
                    ->action(function (FichaPermisoExamen $record, FichaPermisoPdfService $pdfService): StreamedResponse {
                        $pdf = $pdfService->render($record);

                        return response()->streamDownload(
                            static function () use ($pdf): void {
                                echo $pdf;
                            },
                            "permiso-examen-{$record->public_token}.pdf",
                            ['Content-Type' => 'application/pdf'],
                        );
                    }),
            ]);
    }
}
