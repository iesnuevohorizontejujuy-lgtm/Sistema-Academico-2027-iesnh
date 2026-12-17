<?php

namespace App\Filament\Resources\Alumnos\RelationManagers;

use App\Enums\EstadoDocumentoAlumno;
use App\Enums\TipoDocumentoAlumno;
use App\Models\Alumno;
use App\Models\AlumnoDocumento;
use App\Models\User;
use App\Services\Alumno\AlumnoDocumentoService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentosRelationManager extends RelationManager
{
    protected static string $relationship = 'documentos';

    protected static ?string $title = 'Legajo Documental';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['media', 'verificadoPor']))
            ->columns([
                TextColumn::make('tipo_documento')
                    ->label('Documento')
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof TipoDocumentoAlumno
                        ? $state->label()
                        : TipoDocumentoAlumno::from((string) $state)->label()),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof EstadoDocumentoAlumno
                        ? $state->label()
                        : EstadoDocumentoAlumno::from((string) $state)->label())
                    ->color(fn (mixed $state): string => match ($state instanceof EstadoDocumentoAlumno ? $state : EstadoDocumentoAlumno::from((string) $state)) {
                        EstadoDocumentoAlumno::Verificado => 'success',
                        EstadoDocumentoAlumno::PresentadoDigital, EstadoDocumentoAlumno::PresentadoFisico => 'info',
                        EstadoDocumentoAlumno::Observado => 'danger',
                        default => 'warning',
                    }),
                IconColumn::make('presentado_fisico')
                    ->label('Físico')
                    ->boolean(),
                TextColumn::make('archivo')
                    ->label('Archivo Digital')
                    ->state(fn (AlumnoDocumento $record): string => $record->getFirstMedia('archivo_documento')?->file_name ?? 'Sin adjunto'),
                TextColumn::make('verificadoPor.name')
                    ->label('Verificado por')
                    ->placeholder('-'),
                TextColumn::make('verificado_at')
                    ->label('Fecha Verif.')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-'),
                TextColumn::make('observaciones')
                    ->label('Observaciones')
                    ->placeholder('-')
                    ->limit(40),
            ])
            ->recordActions([
                Action::make('descargarArchivo')
                    ->label('Descargar')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->visible(fn (AlumnoDocumento $record): bool => $record->getFirstMedia('archivo_documento') !== null)
                    ->action(function (AlumnoDocumento $record): BinaryFileResponse {
                        $media = $record->getFirstMedia('archivo_documento');
                        abort_if($media === null, 404);

                        return response()->download($media->getPath(), $media->file_name);
                    }),
                Action::make('actualizarEstado')
                    ->label('Verificar / Observar')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->authorize(function (): bool {
                        /** @var Alumno $owner */
                        $owner = $this->getOwnerRecord();

                        return Auth::user()?->can('verifyDocuments', $owner) ?? false;
                    })
                    ->fillForm(fn (AlumnoDocumento $record): array => [
                        'estado' => $record->estado instanceof EstadoDocumentoAlumno ? $record->estado->value : (string) $record->estado,
                        'presentado_fisico' => (bool) $record->presentado_fisico,
                        'observaciones' => $record->observaciones,
                    ])
                    ->schema([
                        Select::make('estado')
                            ->label('Nuevo Estado')
                            ->options(collect(EstadoDocumentoAlumno::cases())->mapWithKeys(
                                fn (EstadoDocumentoAlumno $estado): array => [$estado->value => $estado->label()],
                            )->all())
                            ->required(),
                        Toggle::make('presentado_fisico')
                            ->label('Presentado en soporte físico en Preceptoría'),
                        Textarea::make('observaciones')
                            ->label('Observaciones')
                            ->maxLength(500),
                    ])
                    ->action(function (AlumnoDocumento $record, array $data, AlumnoDocumentoService $documentoService): void {
                        /** @var User $actor */
                        $actor = Auth::user();

                        $documentoService->actualizarEstadoPreceptor(
                            documento: $record,
                            nuevoEstado: EstadoDocumentoAlumno::from((string) $data['estado']),
                            actor: $actor,
                            presentadoFisico: (bool) ($data['presentado_fisico'] ?? false),
                            observaciones: filled($data['observaciones'] ?? null) ? (string) $data['observaciones'] : null,
                        );

                        Notification::make()
                            ->title('Documento actualizado')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
