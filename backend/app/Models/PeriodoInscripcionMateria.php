<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PeriodoInscripcionMateria extends Model
{
    use SoftDeletes;

    protected $table = 'periodos_inscripcion_materias';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nombre',
        'ciclo_lectivo',
        'fecha_inicio',
        'fecha_fin',
        'monto',
        'modo_cobro',
        'exime_si_matricula_externa',
        'activo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ciclo_lectivo' => 'integer',
            'fecha_inicio' => 'datetime',
            'fecha_fin' => 'datetime',
            'monto' => 'decimal:2',
            'exime_si_matricula_externa' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    public function ordenes(): HasMany
    {
        return $this->hasMany(OrdenInscripcionMateria::class, 'periodo_inscripcion_id');
    }

    #[Scope]
    protected function vigente(Builder $query, ?CarbonInterface $ahora = null): Builder
    {
        $momento = $ahora ?? now();

        return $query->where('activo', true)
            ->where('fecha_inicio', '<=', $momento)
            ->where('fecha_fin', '>=', $momento);
    }
}
