<?php

namespace App\Models;

use App\Enums\LlamadoExamen;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MesaExamen extends Model
{
    use SoftDeletes;

    protected $table = 'mesas_examenes';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'convocatoria_id',
        'materia_id',
        'fecha',
        'hora',
        'fecha_limite_inscripcion',
        'llamado',
        'turno',
        'ciclo_lectivo',
        'aula',
        'presidente_id',
        'vocal1_id',
        'vocal2_id',
        'estado',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'fecha_limite_inscripcion' => 'datetime',
            'llamado' => LlamadoExamen::class,
            'ciclo_lectivo' => 'integer',
        ];
    }

    public function convocatoria(): BelongsTo
    {
        return $this->belongsTo(ConvocatoriaExamen::class, 'convocatoria_id');
    }

    public function materia(): BelongsTo
    {
        return $this->belongsTo(Materia::class);
    }

    public function presidente(): BelongsTo
    {
        return $this->belongsTo(Docente::class, 'presidente_id');
    }

    public function vocal1(): BelongsTo
    {
        return $this->belongsTo(Docente::class, 'vocal1_id');
    }

    public function vocal2(): BelongsTo
    {
        return $this->belongsTo(Docente::class, 'vocal2_id');
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(InscripcionMesa::class, 'mesa_examen_id');
    }

    public function fichaItems(): HasMany
    {
        return $this->hasMany(FichaPermisoExamenItem::class, 'mesa_examen_id');
    }

    public function actasVolantes(): HasMany
    {
        return $this->hasMany(ActaVolante::class, 'mesa_examen_id');
    }
}
