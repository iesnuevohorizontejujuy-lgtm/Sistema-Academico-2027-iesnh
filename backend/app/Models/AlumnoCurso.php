<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlumnoCurso extends Model
{
    protected $table = 'alumno_curso';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'alumno_id',
        'alumno_carrera_id',
        'curso_id',
        'ciclo_lectivo',
        'odij_inscripcion_id',
        'nro_ficha',
        'fecha_inscripcion',
        'estado_odij',
        'matricula_pagada',
        'practica_profesional_pagada',
        'cuotas_odij',
        'excepcion_matricula_por_id',
        'motivo_excepcion',
        'origen',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ciclo_lectivo' => 'integer',
            'odij_inscripcion_id' => 'integer',
            'nro_ficha' => 'integer',
            'fecha_inscripcion' => 'date',
            'matricula_pagada' => 'boolean',
            'practica_profesional_pagada' => 'boolean',
            'cuotas_odij' => 'array',
        ];
    }

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class);
    }

    public function alumnoCarrera(): BelongsTo
    {
        return $this->belongsTo(AlumnoCarrera::class, 'alumno_carrera_id');
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    public function excepcionMatriculaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'excepcion_matricula_por_id');
    }

    public function estaHabilitadoParaCursar(): bool
    {
        return $this->matricula_pagada || $this->excepcion_matricula_por_id !== null;
    }
}
