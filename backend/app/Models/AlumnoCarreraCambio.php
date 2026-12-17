<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlumnoCarreraCambio extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'alumno_carrera_cambios';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'alumno_id',
        'carrera_origen_id',
        'plan_origen_id',
        'carrera_destino_id',
        'plan_destino_id',
        'cursadas_cerradas',
        'equivalencias_generadas',
        'motivo',
        'realizado_por_id',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cursadas_cerradas' => 'array',
            'equivalencias_generadas' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class);
    }

    public function carreraOrigen(): BelongsTo
    {
        return $this->belongsTo(Carrera::class, 'carrera_origen_id');
    }

    public function planOrigen(): BelongsTo
    {
        return $this->belongsTo(PlanEstudio::class, 'plan_origen_id');
    }

    public function carreraDestino(): BelongsTo
    {
        return $this->belongsTo(Carrera::class, 'carrera_destino_id');
    }

    public function planDestino(): BelongsTo
    {
        return $this->belongsTo(PlanEstudio::class, 'plan_destino_id');
    }

    public function realizadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'realizado_por_id');
    }
}
