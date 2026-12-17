<?php

namespace App\Models;

use App\Enums\Turno;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Curso extends Model
{
    use HasFactory;

    protected $table = 'cursos';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'carrera_id',
        'modulo_id',
        'ciclo_lectivo',
        'nombre',
        'turno',
        'estado',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ciclo_lectivo' => 'integer',
            'turno' => Turno::class,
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

    public function clases(): HasMany
    {
        return $this->hasMany(Clase::class);
    }

    public function alumnoCursos(): HasMany
    {
        return $this->hasMany(AlumnoCurso::class);
    }
}
