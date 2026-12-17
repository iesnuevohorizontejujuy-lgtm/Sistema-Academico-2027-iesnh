<?php

namespace App\Models;

use App\Enums\RegimenAprobacion;
use App\Enums\RegimenMateria;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Materia extends Model
{
    use HasFactory;

    protected $table = 'materias';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'carrera_id',
        'modulo_id',
        'nombre',
        'codigo',
        'anio',
        'orden',
        'regimen',
        'regimen_aprobacion',
        'es_practica_profesional',
        'horas_catedra',
        'horas_totales',
        'activa',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'orden' => 'integer',
            'regimen' => RegimenMateria::class,
            'regimen_aprobacion' => RegimenAprobacion::class,
            'es_practica_profesional' => 'boolean',
            'horas_catedra' => 'integer',
            'horas_totales' => 'integer',
            'activa' => 'boolean',
        ];
    }

    public function carrera(): BelongsTo
    {
        return $this->belongsTo(Carrera::class);
    }

    public function modulo(): BelongsTo
    {
        return $this->belongsTo(Modulo::class);
    }

    public function correlativas(): BelongsToMany
    {
        return $this->belongsToMany(
            Materia::class,
            'materia_correlativas',
            'materia_id',
            'correlativa_id',
        )->withPivot('condicion')->withTimestamps();
    }

    public function correlativaRegistros(): HasMany
    {
        return $this->hasMany(MateriaCorrelativa::class, 'materia_id');
    }

    public function clases(): HasMany
    {
        return $this->hasMany(Clase::class);
    }
}
