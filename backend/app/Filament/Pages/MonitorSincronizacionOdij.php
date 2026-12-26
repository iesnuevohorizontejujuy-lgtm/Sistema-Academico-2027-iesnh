<?php

namespace App\Filament\Pages;

use App\Actions\Integraciones\ProgramarSincronizacionOdijAction;
use App\Actions\Integraciones\ReintentarSincronizacionAutomaticaAction;
use App\Models\OdijSincronizacion;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class MonitorSincronizacionOdij extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static string|UnitEnum|null $navigationGroup = 'Integraciones';

    protected static ?string $navigationLabel = 'Sincronización ODIJ';

    protected static ?string $title = 'Monitor de Sincronización ODIJ';

    protected string $view = 'filament.pages.monitor-sincronizacion-odij';

    public static function canAccess(): bool
    {
        return Auth::user()?->can('integraciones.odij.sync') ?? false;
    }

    public function fechaPendiente(): ?string
    {
        if (! Schema::hasTable('odij_recuperacion_inscripciones')) {
            return null;
        }

        $fecha = DB::table('odij_recuperacion_inscripciones')->where('id', 1)->value('proxima_fecha');

        return is_string($fecha) && $fecha <= now('America/Argentina/Buenos_Aires')->subDay()->toDateString()
            ? $fecha
            : null;
    }

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('programarSincronizacion')
                ->label('Nueva Sincronización ODIJ')
                ->icon(Heroicon::OutlinedPlay)
                ->authorize(fn (): bool => Auth::user()?->can('integraciones.odij.sync') ?? false)
                ->schema([
                    TextInput::make('dni')
                        ->label('DNI puntual (opcional)')
                        ->maxLength(20),
                    TextInput::make('nombre')
                        ->label('Nombre en ODIJ (opcional)')
                        ->maxLength(255),
                    TextInput::make('search')
                        ->label('Búsqueda general en ODIJ (opcional)')
                        ->maxLength(255),
                    TextInput::make('periodo_desde')
                        ->label('Período desde')
                        ->numeric()
                        ->default((int) date('Y') - 1)
                        ->minValue(2020)
                        ->maxValue(2100),
                    TextInput::make('periodo_hasta')
                        ->label('Período hasta')
                        ->numeric()
                        ->default((int) date('Y') + 1)
                        ->minValue(2020)
                        ->maxValue(2100),
                    TextInput::make('carrera')
                        ->label('Filtrar carrera (opcional)')
                        ->maxLength(255),
                    Toggle::make('sync_carreras')
                        ->label('Sincronizar catálogo de carreras desde /carreras antes de importar')
                        ->default(false),
                ])
                ->action(function (array $data, ProgramarSincronizacionOdijAction $programarAction): void {
                    $actor = Auth::user();
                    $filtros = array_filter([
                        'dni' => $data['dni'] ?? null,
                        'nombre' => $data['nombre'] ?? null,
                        'search' => $data['search'] ?? null,
                        'periodo_desde' => $data['periodo_desde'] ?? null,
                        'periodo_hasta' => $data['periodo_hasta'] ?? null,
                        'carrera' => $data['carrera'] ?? null,
                        'sync_carreras' => (bool) ($data['sync_carreras'] ?? false),
                    ], fn (mixed $value): bool => $value !== null && $value !== '' && $value !== false);

                    $sincronizacion = $programarAction->handle(
                        filtros: $filtros,
                        actor: $actor instanceof User ? $actor : null,
                        tipoOperacion: ! empty($filtros['dni']) ? 'puntual_dni' : 'masiva',
                    );

                    Notification::make()
                        ->title("Sincronización #{$sincronizacion->id} encolada")
                        ->success()
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                OdijSincronizacion::query()
                    ->with('iniciadoPor')
                    ->withCount('eventos')
                    ->orderByDesc('created_at')
                    ->orderByDesc('id'),
            )
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('tipo_operacion')
                    ->label('Tipo')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'automatica_diaria' => 'Pagos automáticos',
                        'automatica_inscripciones' => 'Inscripciones automáticas',
                        default => $state,
                    }),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'requiere_revision' => 'Requiere revisión',
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'completado' => 'success',
                        'procesando' => 'warning',
                        'requiere_revision' => 'warning',
                        'fallido' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('fecha_consultada')
                    ->label('Fecha de inscripción')
                    ->state(fn (OdijSincronizacion $record): ?string => $record->filtros['inscripcion_fecha'] ?? null)
                    ->placeholder('Todas'),
                TextColumn::make('progreso_actual')
                    ->label('Progreso')
                    ->formatStateUsing(fn (mixed $state, OdijSincronizacion $record): string => "{$record->progreso_actual} / {$record->progreso_total} págs."),
                TextColumn::make('eventos_count')
                    ->label('Eventos'),
                TextColumn::make('alumnos_leidos')
                    ->label('Alumnos consultados')
                    ->state(fn (OdijSincronizacion $record): ?int => $record->estadisticas['total_alumnos_leidos'] ?? null)
                    ->placeholder('-'),
                TextColumn::make('pagos_actualizados')
                    ->label('Inscripciones con pagos actualizados')
                    ->state(fn (OdijSincronizacion $record): ?int => $record->estadisticas['inscripciones_actualizadas'] ?? null)
                    ->placeholder('-'),
                TextColumn::make('alumnos_actualizados')
                    ->label('Alumnos actualizados')
                    ->state(fn (OdijSincronizacion $record): ?int => $record->estadisticas['actualizados'] ?? null)
                    ->placeholder('-'),
                TextColumn::make('creados')
                    ->label('Alumnos creados')
                    ->state(fn (OdijSincronizacion $record): ?int => $record->estadisticas['creados'] ?? null)
                    ->placeholder('-'),
                TextColumn::make('omitidos')
                    ->label('Inscripciones omitidas')
                    ->state(fn (OdijSincronizacion $record): ?int => $record->estadisticas['inscripciones_omitidas'] ?? null)
                    ->placeholder('-'),
                TextColumn::make('alumnos_no_encontrados')
                    ->label('Alumnos no registrados')
                    ->state(fn (OdijSincronizacion $record): ?int => $record->estadisticas['alumnos_no_encontrados'] ?? null)
                    ->placeholder('-'),
                TextColumn::make('duracion')
                    ->label('Duración')
                    ->state(function (OdijSincronizacion $record): ?string {
                        if ($record->iniciado_at === null || $record->finalizado_at === null) {
                            return null;
                        }

                        $segundos = (int) $record->iniciado_at->diffInSeconds($record->finalizado_at);

                        return sprintf('%d min %02d s', intdiv($segundos, 60), $segundos % 60);
                    })
                    ->placeholder('-'),
                TextColumn::make('iniciadoPor.name')
                    ->label('Iniciado por')
                    ->placeholder('CLI / Sistema'),
                TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime('d/m/Y H:i'),
            ])
            ->recordActions([
                Action::make('reintentarSincronizacion')
                    ->label('Reintentar')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('warning')
                    ->visible(fn (OdijSincronizacion $record): bool => in_array($record->tipo_operacion, ['automatica_diaria', 'automatica_inscripciones'], true)
                        && in_array($record->estado, ['fallido', 'requiere_revision'], true))
                    ->authorize(fn (): bool => Auth::user()?->can('integraciones.odij.sync') ?? false)
                    ->requiresConfirmation()
                    ->modalHeading('Reintentar sincronización automática')
                    ->modalDescription('Se creará una nueva ejecución desde la primera página. El historial anterior se conservará.')
                    ->action(function (OdijSincronizacion $record, ReintentarSincronizacionAutomaticaAction $reintentar, ProgramarSincronizacionOdijAction $programar): void {
                        abort_unless(Auth::user()?->can('integraciones.odij.sync'), 403);

                        try {
                            $nueva = $reintentar->handle($record, Auth::user(), $programar);
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->title('No se pudo iniciar el reintento')
                                ->body(collect($exception->errors())->flatten()->first())
                                ->warning()
                                ->send();

                            return;
                        }

                        Notification::make()->title("Reintento #{$nueva->id} encolado")->success()->send();
                    }),
                Action::make('verEventos')
                    ->label('Ver eventos')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->modalHeading(fn (OdijSincronizacion $record): string => "Eventos de sincronización #{$record->id}")
                    ->modalSubmitAction(false)
                    ->modalContent(function (OdijSincronizacion $record): View {
                        $eventos = $record->eventos()->limit(50)->get();

                        return view('filament.pages.partials.odij-eventos-modal', [
                            'eventos' => $eventos,
                        ]);
                    }),
            ]);
    }
}
