<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OdijCursoEquivalencia extends Model
{
    protected $table = 'odij_curso_equivalencias';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'odij_carrera_equivalencia_id',
        'modulo_id',
        'nombre_externo',
        'clave_externa',
        'activa',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
        ];
    }

    public function carreraEquivalencia(): BelongsTo
    {
        return $this->belongsTo(OdijCarreraEquivalencia::class, 'odij_carrera_equivalencia_id');
    }

    public function modulo(): BelongsTo
    {
        return $this->belongsTo(Modulo::class);
    }

    #[Scope]
    protected function activas(Builder $query): Builder
    {
        return $query->where('activa', true);
    }
}
