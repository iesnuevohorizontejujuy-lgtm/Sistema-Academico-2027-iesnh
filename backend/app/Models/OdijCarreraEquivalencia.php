<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OdijCarreraEquivalencia extends Model
{
    protected $table = 'odij_carrera_equivalencias';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'carrera_id',
        'plan_estudio_id',
        'codigo_externo',
        'nombre_externo',
        'clave_externa',
        'periodo_desde',
        'periodo_hasta',
        'activa',
        'observaciones',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'periodo_desde' => 'integer',
            'periodo_hasta' => 'integer',
            'activa' => 'boolean',
        ];
    }

    public function carrera(): BelongsTo
    {
        return $this->belongsTo(Carrera::class);
    }

    public function planEstudio(): BelongsTo
    {
        return $this->belongsTo(PlanEstudio::class, 'plan_estudio_id');
    }

    public function cursoEquivalencias(): HasMany
    {
        return $this->hasMany(OdijCursoEquivalencia::class, 'odij_carrera_equivalencia_id');
    }

    #[Scope]
    protected function activas(Builder $query): Builder
    {
        return $query->where('activa', true);
    }

    #[Scope]
    protected function vigenteParaPeriodo(Builder $query, int $periodo): Builder
    {
        return $query->where('periodo_desde', '<=', $periodo)
            ->where('periodo_hasta', '>=', $periodo);
    }
}
