<?php

namespace App\Filament\Resources\TramiteAcademicos\Pages;

use App\Enums\EstadoTramiteAcademico;
use App\Exports\TramitesBeguExport;
use App\Filament\Resources\TramiteAcademicos\TramiteAcademicoResource;
use App\Models\TramiteAcademico;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ListTramiteAcademicos extends ListRecords
{
    protected static string $resource = TramiteAcademicoResource::class;

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'todos' => Tab::make('Todos'),
            'begu' => Tab::make('Inscriptos BEGU')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereHas(
                    'tipoTramite',
                    fn (Builder $tipoQuery): Builder => $tipoQuery->where('codigo', 'begu'),
                ))
                ->badge(fn (): int => TramiteAcademico::query()
                    ->whereHas('tipoTramite', fn (Builder $tipoQuery): Builder => $tipoQuery->where('codigo', 'begu'))
                    ->count()),
            'begup' => Tab::make('Inscriptos BEGUP')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereHas(
                    'tipoTramite',
                    fn (Builder $tipoQuery): Builder => $tipoQuery->where('codigo', 'begup'),
                ))
                ->badge(fn (): int => TramiteAcademico::query()
                    ->whereHas('tipoTramite', fn (Builder $tipoQuery): Builder => $tipoQuery->where('codigo', 'begup'))
                    ->count()),
            'otros' => Tab::make('Certificados y constancias')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereHas(
                    'tipoTramite',
                    fn (Builder $tipoQuery): Builder => $tipoQuery->whereNotIn('codigo', ['begu', 'begup']),
                )),
        ];
    }

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportarBegu')
                ->label('Exportar BEGU / BEGUP (Excel)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->authorize(fn (): bool => Auth::user()?->can('tramites.export_begu') ?? false)
                ->schema([
                    Select::make('tipo_codigo')
                        ->label('Tipo de beneficio')
                        ->options([
                            'all' => 'BEGU y BEGUP',
                            'begu' => 'Solo BEGU (Municipal)',
                            'begup' => 'Solo BEGUP (Provincial)',
                        ])
                        ->default('all')
                        ->required(),
                    Select::make('estado')
                        ->label('Filtrar por estado (opcional)')
                        ->options(collect(EstadoTramiteAcademico::cases())->mapWithKeys(
                            fn (EstadoTramiteAcademico $estado): array => [$estado->value => $estado->label()],
                        )->all()),
                ])
                ->action(function (array $data): BinaryFileResponse {
                    $tipo = ($data['tipo_codigo'] ?? 'all') === 'all' ? null : (string) $data['tipo_codigo'];
                    $estado = ! empty($data['estado']) ? (string) $data['estado'] : null;

                    return Excel::download(
                        new TramitesBeguExport($tipo, $estado),
                        'tramites-begu.xlsx',
                    );
                }),
        ];
    }
}
