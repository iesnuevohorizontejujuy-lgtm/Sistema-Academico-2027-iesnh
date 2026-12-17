<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Analitico extends Model
{
    protected $table = 'analiticos';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'alumno_id',
        'carrera_id',
        'plan_estudio_id',
        'materia_id',
        'cursada_id',
        'inscripcion_mesa_id',
        'acta_volante_id',
        'condicion_final',
        'nota_final',
        'fecha_nota_final',
        'libro',
        'folio',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nota_final' => 'decimal:2',
            'fecha_nota_final' => 'date',
        ];
    }

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class);
    }

    public function carrera(): BelongsTo
    {
        return $this->belongsTo(Carrera::class);
    }

    public function planEstudio(): BelongsTo
    {
        return $this->belongsTo(PlanEstudio::class, 'plan_estudio_id');
    }

    public function materia(): BelongsTo
    {
        return $this->belongsTo(Materia::class);
    }

    public function cursada(): BelongsTo
    {
        return $this->belongsTo(Cursada::class);
    }

    #[Scope]
    protected function aprobados(Builder $query): Builder
    {
        return $query->whereIn('condicion_final', [
            'Promocion',
            'Examen Final',
            'Equivalencia',
        ]);
    }
}
