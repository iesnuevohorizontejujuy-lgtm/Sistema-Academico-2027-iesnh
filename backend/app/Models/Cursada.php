<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cursada extends Model
{
    protected $table = 'cursadas';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'alumno_id',
        'clase_id',
        'orden_inscripcion_id',
        'ciclo_lectivo',
        'modalidad',
        'es_recursada',
        'tipo_inscripcion',
        'estado',
        'nota_final',
        'fecha_nota_final',
        'vencimiento_regularidad',
        'motivo_cierre',
        'cerrada_por_id',
        'cerrada_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ciclo_lectivo' => 'integer',
            'es_recursada' => 'boolean',
            'nota_final' => 'decimal:2',
            'fecha_nota_final' => 'date',
            'vencimiento_regularidad' => 'date',
            'cerrada_at' => 'datetime',
        ];
    }

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class);
    }

    public function clase(): BelongsTo
    {
        return $this->belongsTo(Clase::class);
    }

    public function ordenInscripcion(): BelongsTo
    {
        return $this->belongsTo(OrdenInscripcionMateria::class, 'orden_inscripcion_id');
    }

    public function cerradaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cerrada_por_id');
    }
}
