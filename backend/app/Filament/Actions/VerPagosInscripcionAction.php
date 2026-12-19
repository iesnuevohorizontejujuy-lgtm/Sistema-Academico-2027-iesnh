<?php

namespace App\Filament\Actions;

use App\Models\AlumnoCurso;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;

class VerPagosInscripcionAction extends Action
{
    private const MESES_POR_CUOTA = [
        1 => 'Marzo',
        2 => 'Abril',
        3 => 'Mayo',
        4 => 'Junio',
        5 => 'Julio',
        6 => 'Agosto',
        7 => 'Septiembre',
        8 => 'Octubre',
        9 => 'Noviembre',
        10 => 'Diciembre',
    ];

    public static function getDefaultName(): string
    {
        return 'verPagosInscripcion';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Ver pagos')
            ->icon(Heroicon::OutlinedReceiptPercent)
            ->modalHeading('Pagos de la inscripción')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Cerrar')
            ->modalContent(fn (AlumnoCurso $record): View => view('filament.pagos-inscripcion-modal', [
                'inscripcion' => $record,
                'cuotas' => collect($record->cuotas_odij ?? [])->sortKeys(SORT_NATURAL),
                'mesesPorCuota' => self::MESES_POR_CUOTA,
            ]));
    }
}
