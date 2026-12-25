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

    protected static function booted(): void
    {
        static::created(function (Curso $curso): void {
            $materias = Materia::query()
                ->where('carrera_id', $curso->carrera_id)
                ->where('modulo_id', $curso->modulo_id)
                ->where('activa', true)
                ->pluck('id');

            foreach ($materias as $materiaId) {
                $curso->clases()->firstOrCreate(
                    ['materia_id' => $materiaId],
                    ['activa' => true],
                );
            }
        });
    }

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
