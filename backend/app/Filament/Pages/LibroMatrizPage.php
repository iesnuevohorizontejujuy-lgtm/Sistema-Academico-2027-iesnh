<?php

namespace App\Filament\Pages;

use App\Actions\Academico\GuardarRegistroHistoriaAcademicaAction;
use App\Actions\Academico\ImportarHistoriaAcademicaAction;
use App\Exports\PlantillaHistoriaAcademicaExport;
use App\Models\Alumno;
use App\Models\Analitico;
use App\Models\Materia;
use App\Models\NotaAuditoria;
use App\Models\PlanEstudio;
use App\Models\User;
use App\Services\Analiticos\CertificadoAnaliticoPdfService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class LibroMatrizPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Estudiantes';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Libro Matriz';

    protected static ?string $title = 'Libro Matriz — Historia Académica';

    protected string $view = 'filament.pages.libro-matriz-page';

    public static function canAccess(): bool
    {
        return Auth::user()?->can('libro_matriz.view') ?? false;
    }

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('cargarNotaCelda')
                ->label('Cargar Nota (Celda)')
                ->icon(Heroicon::OutlinedPlus)
                ->authorize(fn (): bool => Auth::user()?->can('libro_matriz.manage') ?? false)
                ->schema([
                    Select::make('alumno_id')
                        ->label('Alumno')
                        ->required()
                        ->searchable()
                        ->options(fn (): array => Alumno::query()
                            ->orderBy('apellido')
                            ->limit(250)
                            ->get()
                            ->mapWithKeys(fn (Alumno $alumno): array => [
                                $alumno->id => "{$alumno->apellido}, {$alumno->nombre} (DNI {$alumno->dni})",
                            ])
                            ->all()),
                    Select::make('materia_id')
                        ->label('Materia')
                        ->required()
                        ->searchable()
                        ->options(fn (): array => Materia::query()
                            ->with('carrera')
                            ->where('activa', true)
                            ->orderBy('nombre')
                            ->get()
                            ->mapWithKeys(fn (Materia $materia): array => [
                                $materia->id => "{$materia->nombre} ({$materia->carrera->nombre})",
                            ])
                            ->all()),
                    Select::make('condicion_final')
                        ->label('Condición Final')
                        ->options([
                            'Promocion' => 'Promoción',
                            'Examen Final' => 'Examen Final',
                            'Equivalencia' => 'Equivalencia',
                            'Adeuda' => 'Adeuda',
                        ])
                        ->required(),
                    TextInput::make('nota_final')
                        ->label('Nota final')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(10),
                    DatePicker::make('fecha_nota_final')
                        ->label('Fecha')
                        ->default(now()->toDateString()),
                    TextInput::make('libro')
                        ->label('Libro')
                        ->maxLength(50),
                    TextInput::make('folio')
                        ->label('Folio')
                        ->maxLength(50),
                    Toggle::make('sobrescribir_aprobada')
                        ->label('Sobrescribir si ya está aprobada')
                        ->default(false),
                    Textarea::make('motivo')
                        ->label('Motivo / Respaldo')
                        ->maxLength(500),
                ])
                ->action(function (array $data, GuardarRegistroHistoriaAcademicaAction $guardarHistoria): void {
                    /** @var Alumno $alumno */
                    $alumno = Alumno::query()->findOrFail((int) $data['alumno_id']);
                    /** @var Materia $materia */
                    $materia = Materia::query()->findOrFail((int) $data['materia_id']);

                    $guardarHistoria->handle(
                        alumno: $alumno,
                        materia: $materia,
                        condicionFinal: (string) $data['condicion_final'],
                        notaFinal: isset($data['nota_final']) && $data['nota_final'] !== '' ? (float) $data['nota_final'] : null,
                        fechaNotaFinal: $data['fecha_nota_final'] ?? null,
                        libro: $data['libro'] ?? null,
                        folio: $data['folio'] ?? null,
                        sobrescribirAprobada: (bool) ($data['sobrescribir_aprobada'] ?? false),
                        actorId: Auth::id(),
                        motivo: $data['motivo'] ?? 'Carga manual en Libro Matriz',
                        origenAuditoria: 'libro_matriz',
                    );

                    Notification::make()
                        ->title('Registro guardado en Libro Matriz')
                        ->success()
                        ->send();
                }),

            Action::make('descargarPlantilla')
                ->label('Descargar Plantilla Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->authorize(fn (): bool => Auth::user()?->can('libro_matriz.manage') ?? false)
                ->schema([
                    Select::make('plan_estudio_id')
                        ->label('Plan de Estudio')
                        ->required()
                        ->searchable()
                        ->options(fn (): array => PlanEstudio::query()
                            ->with('carrera')
                            ->orderBy('id')
                            ->get()
                            ->mapWithKeys(fn (PlanEstudio $plan): array => [
                                $plan->id => "{$plan->carrera->nombre} — {$plan->nombre}",
                            ])
                            ->all()),
                ])
                ->action(function (array $data): BinaryFileResponse {
                    $planId = (int) $data['plan_estudio_id'];

                    return Excel::download(
                        new PlantillaHistoriaAcademicaExport($planId),
                        "plantilla-libro-matriz-plan-{$planId}.xlsx",
                    );
                }),

            Action::make('importarExcel')
                ->label('Importar Excel')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->authorize(fn (): bool => Auth::user()?->can('libro_matriz.manage') ?? false)
                ->schema([
                    Select::make('plan_estudio_id')
                        ->label('Plan de Estudio')
                        ->required()
                        ->searchable()
                        ->options(fn (): array => PlanEstudio::query()
                            ->with('carrera')
                            ->orderBy('id')
                            ->get()
                            ->mapWithKeys(fn (PlanEstudio $plan): array => [
                                $plan->id => "{$plan->carrera->nombre} — {$plan->nombre}",
                            ])
                            ->all()),
                    FileUpload::make('archivo')
                        ->label('Archivo Excel (.xlsx / .csv)')
                        ->required()
                        ->disk('local')
                        ->directory('tmp/libro-matriz')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                            'text/csv',
                        ]),
                    Toggle::make('sobrescribir_aprobadas')
                        ->label('Sobrescribir aprobadas existentes')
                        ->default(false),
                    Textarea::make('motivo')
                        ->label('Motivo de importación')
                        ->maxLength(500),
                ])
                ->action(function (array $data, ImportarHistoriaAcademicaAction $importador): void {
                    /** @var User $actor */
                    $actor = Auth::user();
                    $archivoRef = $data['archivo'];
                    $path = $archivoRef instanceof UploadedFile
                        ? $archivoRef
                        : Storage::disk('local')->path((string) $archivoRef);

                    $resumen = $importador->importarArchivo(
                        planEstudioId: (int) $data['plan_estudio_id'],
                        archivo: $path,
                        actor: $actor,
                        sobrescribirAprobadas: (bool) ($data['sobrescribir_aprobadas'] ?? false),
                        motivo: $data['motivo'] ?? null,
                    );

                    Notification::make()
                        ->title("Importación finalizada: {$resumen['procesadas']} procesadas, {$resumen['omitidas']} omitidas")
                        ->success()
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Analitico::query()
                    ->with(['alumno', 'carrera', 'planEstudio', 'materia.modulo'])
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id'),
            )
            ->columns([
                TextColumn::make('alumno.dni')
                    ->label('DNI')
                    ->searchable(),
                TextColumn::make('alumno.apellido')
                    ->label('Alumno')
                    ->formatStateUsing(fn (mixed $state, Analitico $record): string => "{$record->alumno->apellido}, {$record->alumno->nombre}")
                    ->searchable(),
                TextColumn::make('carrera.nombre')
                    ->label('Carrera'),
                TextColumn::make('materia.nombre')
                    ->label('Materia')
                    ->searchable(),
                TextColumn::make('condicion_final')
                    ->label('Condición')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Adeuda' ? 'warning' : 'success'),
                TextColumn::make('nota_final')
                    ->label('Nota')
                    ->placeholder('-'),
                TextColumn::make('libro')
                    ->label('Libro')
                    ->placeholder('-'),
                TextColumn::make('folio')
                    ->label('Folio')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('carrera_id')
                    ->label('Carrera')
                    ->relationship('carrera', 'nombre'),
            ])
            ->recordActions([
                Action::make('rectificar')
                    ->label('Rectificar')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->authorize(fn (): bool => Auth::user()?->can('libro_matriz.manage') ?? false)
                    ->fillForm(fn (Analitico $record): array => [
                        'condicion_final' => $record->condicion_final,
                        'nota_final' => $record->nota_final,
                        'fecha_nota_final' => $record->fecha_nota_final?->toDateString(),
                        'libro' => $record->libro,
                        'folio' => $record->folio,
                    ])
                    ->schema([
                        Select::make('condicion_final')
                            ->label('Condición Final')
                            ->options([
                                'Promocion' => 'Promoción',
                                'Examen Final' => 'Examen Final',
                                'Equivalencia' => 'Equivalencia',
                                'Adeuda' => 'Adeuda',
                            ])
                            ->required(),
                        TextInput::make('nota_final')
                            ->label('Nota final')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(10),
                        DatePicker::make('fecha_nota_final')
                            ->label('Fecha'),
                        TextInput::make('libro')
                            ->label('Libro')
                            ->maxLength(50),
                        TextInput::make('folio')
                            ->label('Folio')
                            ->maxLength(50),
                        Textarea::make('motivo')
                            ->label('Motivo de rectificación')
                            ->required()
                            ->maxLength(500),
                    ])
                    ->action(function (Analitico $record, array $data, GuardarRegistroHistoriaAcademicaAction $guardarHistoria): void {
                        $record->loadMissing(['alumno', 'materia']);

                        $guardarHistoria->handle(
                            alumno: $record->alumno,
                            materia: $record->materia,
                            condicionFinal: (string) $data['condicion_final'],
                            notaFinal: isset($data['nota_final']) && $data['nota_final'] !== '' ? (float) $data['nota_final'] : null,
                            fechaNotaFinal: $data['fecha_nota_final'] ?? null,
                            libro: $data['libro'] ?? null,
                            folio: $data['folio'] ?? null,
                            sobrescribirAprobada: true,
                            actorId: Auth::id(),
                            motivo: (string) $data['motivo'],
                            origenAuditoria: 'rectificacion_libro_matriz',
                        );

                        Notification::make()
                            ->title('Registro rectificado en Libro Matriz')
                            ->success()
                            ->send();
                    }),

                Action::make('verRespaldo')
                    ->label('Respaldo')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->modalHeading('Historial inmutable de nota')
                    ->modalSubmitAction(false)
                    ->modalContent(function (Analitico $record): View {
                        $auditorias = NotaAuditoria::query()
                            ->where('alumno_id', $record->alumno_id)
                            ->where('materia_id', $record->materia_id)
                            ->with('actor')
                            ->orderByDesc('id')
                            ->get();

                        return view('filament.pages.partials.nota-auditorias-modal', [
                            'auditorias' => $auditorias,
                        ]);
                    }),

                Action::make('descargarAnaliticoPdf')
                    ->label('Analítico PDF')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->action(function (Analitico $record, CertificadoAnaliticoPdfService $pdfService): StreamedResponse {
                        $record->loadMissing('alumno');
                        $pdf = $pdfService->render($record->alumno, $record->carrera_id);

                        return response()->streamDownload(
                            static function () use ($pdf): void {
                                echo $pdf;
                            },
                            "analitico-{$record->alumno->dni}.pdf",
                            ['Content-Type' => 'application/pdf'],
                        );
                    }),
            ]);
    }
}
