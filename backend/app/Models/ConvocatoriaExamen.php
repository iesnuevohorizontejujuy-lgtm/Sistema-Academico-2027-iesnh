<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ConvocatoriaExamen extends Model
{
    use SoftDeletes;

    protected $table = 'convocatorias_examen';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nombre',
        'fecha_inicio',
        'fecha_fin',
        'monto',
        'modo_cobro',
        'cantidad_llamados',
        'permite_multiples_llamados_misma_materia',
        'permite_libre_sin_cursada',
        'max_materias_por_ficha',
        'habilitado',
        'mensaje',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'datetime',
            'fecha_fin' => 'datetime',
            'monto' => 'decimal:2',
            'cantidad_llamados' => 'integer',
            'permite_multiples_llamados_misma_materia' => 'boolean',
            'permite_libre_sin_cursada' => 'boolean',
            'max_materias_por_ficha' => 'integer',
            'habilitado' => 'boolean',
        ];
    }

    public function mesas(): HasMany
    {
        return $this->hasMany(MesaExamen::class, 'convocatoria_id');
    }

    public function fichas(): HasMany
    {
        return $this->hasMany(FichaPermisoExamen::class, 'convocatoria_id');
    }

    #[Scope]
    protected function vigente(Builder $query, ?CarbonInterface $ahora = null): Builder
    {
        $momento = $ahora ?? now();

        return $query->where('habilitado', true)
            ->where('fecha_inicio', '<=', $momento)
            ->where('fecha_fin', '>=', $momento);
    }
}
