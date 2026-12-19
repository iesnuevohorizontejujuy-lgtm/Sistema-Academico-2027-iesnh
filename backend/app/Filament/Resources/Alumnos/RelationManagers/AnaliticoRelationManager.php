<?php

namespace App\Filament\Resources\Alumnos\RelationManagers;

use App\Services\Analiticos\CertificadoAnaliticoPdfService;
use App\Services\Analiticos\CertificadoAnaliticoWordService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnaliticoRelationManager extends RelationManager
{
    protected static string $relationship = 'analiticos';

    protected static ?string $title = 'Analítico';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('view', $ownerRecord) && (Auth::user()?->can('libro_matriz.view') ?? false);
    }

    public function table(Table $table): Table
    {
        return $table
            ->headerActions([
                Action::make('descargarAnaliticoPdf')
                    ->label('Descargar analítico PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->schema([
                        Select::make('carrera_id')
                            ->label('Carrera')
                            ->options(fn (): array => $this->getOwnerRecord()->carreras()
                                ->wherePivotNotNull('plan_estudio_id')
                                ->pluck('carreras.nombre', 'carreras.id')
                                ->all())
                            ->required()
                            ->searchable(),
                    ])
                    ->action(function (array $data, CertificadoAnaliticoPdfService $pdfService): StreamedResponse {
                        $alumno = $this->getOwnerRecord();
                        Gate::authorize('view', $alumno);
                        abort_unless(Auth::user()?->can('libro_matriz.view'), 403);

                        $carrera = $alumno->carreras()
                            ->wherePivotNotNull('plan_estudio_id')
                            ->where('carreras.id', $data['carrera_id'])
                            ->firstOrFail();
                        $pdf = $pdfService->render($alumno, $carrera->id);

                        return response()->streamDownload(
                            static function () use ($pdf): void {
                                echo $pdf;
                            },
                            "analitico-{$alumno->dni}.pdf",
                            ['Content-Type' => 'application/pdf'],
                        );
                    }),
                Action::make('descargarAnaliticoWord')
                    ->label('Descargar analítico Word')
                    ->icon('heroicon-o-document-arrow-down')
                    ->schema([
                        Select::make('carrera_id')
                            ->label('Carrera')
                            ->options(fn (): array => $this->getOwnerRecord()->carreras()
                                ->wherePivotNotNull('plan_estudio_id')
                                ->pluck('carreras.nombre', 'carreras.id')
                                ->all())
                            ->required()
                            ->searchable(),
                    ])
                    ->action(function (array $data, CertificadoAnaliticoWordService $wordService): StreamedResponse {
                        $alumno = $this->getOwnerRecord();
                        Gate::authorize('view', $alumno);
                        abort_unless(Auth::user()?->can('libro_matriz.view'), 403);

                        $carrera = $alumno->carreras()
                            ->wherePivotNotNull('plan_estudio_id')
                            ->where('carreras.id', $data['carrera_id'])
                            ->firstOrFail();
                        $documento = $wordService->render($alumno, $carrera->id);

                        return response()->streamDownload(
                            static function () use ($documento): void {
                                echo $documento;
                            },
                            "analitico-{$alumno->dni}.docx",
                            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
                        );
                    }),
            ])
            ->columns([
                TextColumn::make('carrera.nombre')->label('Carrera')->searchable(),
                TextColumn::make('planEstudio.nombre')->label('Plan de estudio')->placeholder('—'),
                TextColumn::make('materia.nombre')->label('Materia')->searchable(),
                TextColumn::make('condicion_final')
                    ->label('Condición')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Adeuda' ? 'warning' : 'success')
                    ->formatStateUsing(fn (string $state): string => $state === 'Promocion' ? 'Promoción' : $state),
                TextColumn::make('nota_final')->label('Nota final')->placeholder('—'),
                TextColumn::make('fecha_nota_final')->label('Fecha')->date('d/m/Y')->sortable()->placeholder('—'),
                TextColumn::make('libro')->label('Libro')->placeholder('—'),
                TextColumn::make('folio')->label('Folio')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('carrera_id')->label('Carrera')->relationship('carrera', 'nombre'),
            ])
            ->defaultSort('fecha_nota_final', 'desc')
            ->emptyStateHeading('Este alumno todavía no tiene registros en el analítico');
    }
}
