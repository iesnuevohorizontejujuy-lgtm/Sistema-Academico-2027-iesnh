<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InscripcionMesa extends Model
{
    protected $table = 'inscripciones_mesa';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'mesa_examen_id',
        'alumno_id',
        'cursada_id',
        'ficha_permiso_examen_id',
        'condicion_inscripcion',
        'nota',
        'estado',
        'libro',
        'folio',
        'observaciones',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nota' => 'decimal:2',
        ];
    }

    public function mesaExamen(): BelongsTo
    {
        return $this->belongsTo(MesaExamen::class, 'mesa_examen_id');
    }

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class);
    }

    public function cursada(): BelongsTo
    {
        return $this->belongsTo(Cursada::class);
    }

    public function fichaPermisoExamen(): BelongsTo
    {
        return $this->belongsTo(FichaPermisoExamen::class, 'ficha_permiso_examen_id');
    }
}
