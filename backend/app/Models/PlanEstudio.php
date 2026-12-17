<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanEstudio extends Model
{
    use HasFactory;

    protected $table = 'planes_estudio';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'carrera_id',
        'nombre',
        'resolucion',
        'cohorte_desde',
        'cohorte_hasta',
        'activo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cohorte_desde' => 'integer',
            'cohorte_hasta' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function carrera(): BelongsTo
    {
        return $this->belongsTo(Carrera::class);
    }

    public function modulos(): HasMany
    {
        return $this->hasMany(Modulo::class, 'plan_estudio_id')->orderBy('orden');
    }

    public function alumnoCarreras(): HasMany
    {
        return $this->hasMany(AlumnoCarrera::class, 'plan_estudio_id');
    }
}
