<?php

namespace App\Filament\Pages;

use App\Models\AuditLog;
use App\Models\ConfiguracionAcademica;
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
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class ConfiguracionAcademicaPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Configuración';

    protected static ?string $navigationLabel = 'Parámetros Académicos';

    protected static ?string $title = 'Configuración Académica del Sistema';

    protected string $view = 'filament.pages.configuracion-academica-page';

    public static function canAccess(): bool
    {
        return Auth::user()?->can('configuracion.manage') ?? false;
    }

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('editarParametros')
                ->label('Actualizar Parámetros')
                ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                ->authorize(fn (): bool => Auth::user()?->can('configuracion.manage') ?? false)
                ->fillForm(fn (): array => [
                    'anios_vigencia_regularidad' => ConfiguracionAcademica::obtener('anios_vigencia_regularidad'),
                    'bloquear_choque_horario_materias' => (bool) ConfiguracionAcademica::obtener('bloquear_choque_horario_materias', false),
                ])
                ->schema([
                    TextInput::make('anios_vigencia_regularidad')
                        ->label('Años de vigencia de regularidad (vacío = sin vencimiento)')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(10)
                        ->nullable(),
                    Toggle::make('bloquear_choque_horario_materias')
                        ->label('Bloquear inscripción a materias ante choque horario'),
                ])
                ->action(function (array $data): void {
                    /** @var User $actor */
                    $actor = Auth::user();

                    $aniosAntes = ConfiguracionAcademica::obtener('anios_vigencia_regularidad');
                    $choqueAntes = (bool) ConfiguracionAcademica::obtener('bloquear_choque_horario_materias', false);

                    $aniosNuevo = filled($data['anios_vigencia_regularidad'] ?? null)
                        ? (int) $data['anios_vigencia_regularidad']
                        : null;
                    $choqueNuevo = (bool) ($data['bloquear_choque_horario_materias'] ?? false);

                    ConfiguracionAcademica::query()->updateOrCreate(
                        ['clave' => 'anios_vigencia_regularidad'],
                        [
                            'valor' => ['value' => $aniosNuevo],
                            'descripcion' => 'Cantidad de años de vigencia de la regularidad al cerrar cursada (null = sin vencimiento).',
                        ],
                    );

                    ConfiguracionAcademica::query()->updateOrCreate(
                        ['clave' => 'bloquear_choque_horario_materias'],
                        [
                            'valor' => ['value' => $choqueNuevo],
                            'descripcion' => 'Si es true, el carrito de materias bloquea la inscripción ante superposición horaria.',
                        ],
                    );

                    AuditLog::query()->create([
                        'actor_id' => $actor->id,
                        'accion' => 'configuracion_academica_actualizada',
                        'entidad_tipo' => ConfiguracionAcademica::class,
                        'entidad_id' => 0,
                        'datos_antes' => [
                            'anios_vigencia_regularidad' => $aniosAntes,
                            'bloquear_choque_horario_materias' => $choqueAntes,
                        ],
                        'datos_despues' => [
                            'anios_vigencia_regularidad' => $aniosNuevo,
                            'bloquear_choque_horario_materias' => $choqueNuevo,
                        ],
                        'motivo' => 'Actualización de parámetros académicos globales',
                        'created_at' => now(),
                    ]);

                    Notification::make()
                        ->title('Parámetros académicos guardados')
                        ->success()
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(ConfiguracionAcademica::query()->orderBy('clave'))
            ->columns([
                TextColumn::make('clave')
                    ->label('Clave')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('valor_mostrado')
                    ->label('Valor Vigente')
                    ->state(function (ConfiguracionAcademica $record): string {
                        $valorArray = is_array($record->valor) ? $record->valor : [];
                        $val = array_key_exists('value', $valorArray)
                            ? $valorArray['value']
                            : $record->valor;

                        if ($val === null) {
                            return 'Sin vencimiento / null';
                        }

                        if (is_bool($val)) {
                            return $val ? 'Sí (true)' : 'No (false)';
                        }

                        if (is_array($val)) {
                            return (string) json_encode($val);
                        }

                        return (string) $val;
                    })
                    ->badge(),
                TextColumn::make('descripcion')
                    ->label('Descripción')
                    ->wrap(),
                TextColumn::make('updated_at')
                    ->label('Última actualización')
                    ->dateTime('d/m/Y H:i'),
            ]);
    }
}
