<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FichaPermisoExamenItem extends Model
{
    protected $table = 'ficha_permiso_examen_items';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'ficha_id',
        'mesa_examen_id',
        'materia_id',
        'cursada_id',
        'condicion',
        'llamado',
        'fecha_examen',
        'inscripcion_mesa_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_examen' => 'date',
        ];
    }

    public function ficha(): BelongsTo
    {
        return $this->belongsTo(FichaPermisoExamen::class, 'ficha_id');
    }

    public function mesaExamen(): BelongsTo
    {
        return $this->belongsTo(MesaExamen::class, 'mesa_examen_id');
    }

    public function materia(): BelongsTo
    {
        return $this->belongsTo(Materia::class);
    }

    public function cursada(): BelongsTo
    {
        return $this->belongsTo(Cursada::class);
    }

    public function inscripcionMesa(): BelongsTo
    {
        return $this->belongsTo(InscripcionMesa::class, 'inscripcion_mesa_id');
    }
}
