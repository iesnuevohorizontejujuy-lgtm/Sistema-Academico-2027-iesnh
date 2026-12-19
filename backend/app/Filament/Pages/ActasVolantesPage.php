<?php

namespace App\Filament\Pages;

use App\Actions\Actas\AnularActaVolanteAction;
use App\Actions\Actas\EmitirActaVolanteAction;
use App\Actions\Actas\GuardarBorradorActaVolanteAction;
use App\Enums\ActaVolanteEstado;
use App\Enums\LlamadoExamen;
use App\Models\ActaVolante;
use App\Models\MesaExamen;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class ActasVolantesPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static string|UnitEnum|null $navigationGroup = 'Mesas y Actas';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Actas Volantes';

    protected static ?string $title = 'Actas Volantes de Examen';

    protected string $view = 'filament.pages.actas-volantes-page';

    public static function canAccess(): bool
    {
        return Auth::user()?->can('actas_volantes.view') ?? false;
    }

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('generarBorrador')
                ->label('Generar Borrador de Acta')
                ->icon(Heroicon::OutlinedDocumentPlus)
                ->authorize(fn (): bool => Auth::user()?->can('actas_volantes.generate') ?? false)
                ->schema([
                    Select::make('mesa_examen_id')
                        ->label('Mesa de Examen')
                        ->required()
                        ->searchable()
                        ->options(fn (): array => MesaExamen::query()
                            ->with(['materia', 'convocatoria'])
                            ->orderByDesc('fecha')
                            ->limit(200)
                            ->get()
                            ->mapWithKeys(function (MesaExamen $mesa): array {
                                $llamado = $mesa->llamado instanceof LlamadoExamen
                                    ? $mesa->llamado->label()
                                    : (string) $mesa->llamado;

                                return [
                                    $mesa->id => "{$mesa->materia->nombre} · {$llamado} ({$mesa->fecha->format('d/m/Y')})",
                                ];
                            })
                            ->all()),
                    Select::make('condicion')
                        ->label('Condición')
                        ->options([
                            'todas' => 'Todas',
                            'regular' => 'Regular',
                            'libre' => 'Libre',
                        ])
                        ->required()
                        ->default('todas'),
                    TextInput::make('libro')
                        ->label('Libro')
                        ->maxLength(50),
                    TextInput::make('folio')
                        ->label('Folio')
                        ->maxLength(50),
                ])
                ->action(function (array $data, GuardarBorradorActaVolanteAction $borradorAction): void {
                    /** @var MesaExamen $mesa */
                    $mesa = MesaExamen::query()->findOrFail((int) $data['mesa_examen_id']);
                    /** @var User $actor */
                    $actor = Auth::user();

                    $acta = $borradorAction->guardarParaMesa(
                        mesa: $mesa,
                        actor: $actor,
                        condicion: (string) ($data['condicion'] ?? 'todas'),
                        libro: $data['libro'] ?? null,
                        folio: $data['folio'] ?? null,
                    );

                    Notification::make()
                        ->title("Borrador de Acta v{$acta->version} generado ({$acta->cantidad_incluidos} inscriptos)")
                        ->success()
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                ActaVolante::query()
                    ->with(['mesaExamen', 'convocatoria'])
                    ->orderByDesc('id'),
            )
            ->columns([
                TextColumn::make('version')
                    ->label('Ver.'),
                TextColumn::make('materia_nombre')
                    ->label('Materia')
                    ->searchable(),
                TextColumn::make('carrera_nombre')
                    ->label('Carrera'),
                TextColumn::make('llamado')
                    ->label('Llamado'),
                TextColumn::make('fecha_examen')
                    ->label('Fecha')
                    ->date('d/m/Y'),
                TextColumn::make('cantidad_incluidos')
                    ->label('Incluidos'),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof ActaVolanteEstado ? $state->label() : (string) $state)
                    ->color(fn (mixed $state): string => match ($state) {
                        ActaVolanteEstado::Emitida => 'warning',
                        ActaVolanteEstado::Cerrada => 'success',
                        ActaVolanteEstado::Anulada => 'danger',
                        default => 'gray',
                    }),
            ])
            ->recordActions([
                Action::make('emitirPdf')
                    ->label('Emitir PDF')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->requiresConfirmation()
                    ->visible(fn (ActaVolante $record): bool => $record->estado === ActaVolanteEstado::Borrador)
                    ->authorize(fn (): bool => Auth::user()?->can('actas_volantes.generate') ?? false)
                    ->action(function (ActaVolante $record, EmitirActaVolanteAction $emitirAction): void {
                        /** @var User $actor */
                        $actor = Auth::user();
                        $acta = $emitirAction->handle($record, $actor);

                        Notification::make()
                            ->title('Acta emitida (SHA-256: '.substr((string) $acta->pdf_sha256, 0, 12).'...)')
                            ->success()
                            ->send();
                    }),

                Action::make('descargarPdf')
                    ->label('Descargar PDF')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->visible(fn (ActaVolante $record): bool => $record->pdf_path !== null && $record->pdf_disk !== null)
                    ->action(function (ActaVolante $record): StreamedResponse {
                        $content = Storage::disk((string) $record->pdf_disk)->get((string) $record->pdf_path);

                        return response()->streamDownload(
                            static function () use ($content): void {
                                echo $content;
                            },
                            "acta-volante-{$record->uuid}.pdf",
                            ['Content-Type' => 'application/pdf'],
                        );
                    }),

                Action::make('anular')
                    ->label('Anular')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (ActaVolante $record): bool => in_array($record->estado, [ActaVolanteEstado::Borrador, ActaVolanteEstado::Emitida], true))
                    ->authorize(fn (): bool => Auth::user()?->can('actas_volantes.generate') ?? false)
                    ->schema([
                        Textarea::make('motivo')
                            ->label('Motivo de anulación')
                            ->required()
                            ->maxLength(500),
                    ])
                    ->action(function (ActaVolante $record, array $data, AnularActaVolanteAction $anularAction): void {
                        /** @var User $actor */
                        $actor = Auth::user();
                        $anularAction->handle($record, $actor, (string) $data['motivo']);

                        Notification::make()
                            ->title('Acta volante anulada')
                            ->warning()
                            ->send();
                    }),
            ]);
    }
}
