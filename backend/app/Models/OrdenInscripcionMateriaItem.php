<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrdenInscripcionMateriaItem extends Model
{
    protected $table = 'orden_inscripcion_materia_items';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'orden_id',
        'materia_id',
        'clase_id',
        'es_recursada',
        'tipo_inscripcion',
        'cursada_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'es_recursada' => 'boolean',
        ];
    }

    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenInscripcionMateria::class, 'orden_id');
    }

    public function materia(): BelongsTo
    {
        return $this->belongsTo(Materia::class);
    }

    public function clase(): BelongsTo
    {
        return $this->belongsTo(Clase::class);
    }

    public function cursada(): BelongsTo
    {
        return $this->belongsTo(Cursada::class);
    }
}
