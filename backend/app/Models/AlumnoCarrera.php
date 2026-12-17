<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AlumnoCarrera extends Model
{
    protected $table = 'alumno_carrera';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'alumno_id',
        'carrera_id',
        'plan_estudio_id',
        'cohorte',
        'estado',
        'origen_alta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cohorte' => 'integer',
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

    public function alumnoCursos(): HasMany
    {
        return $this->hasMany(AlumnoCurso::class, 'alumno_carrera_id');
    }
}
