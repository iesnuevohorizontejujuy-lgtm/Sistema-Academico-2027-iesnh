<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActaVolanteInscriptoFuente extends Model
{
    protected $table = 'acta_volante_inscripto_fuentes';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'acta_volante_inscripto_id',
        'sistema',
        'source_key',
        'inscripcion_mesa_id',
        'ficha_permiso_examen_id',
        'external_reference',
        'snapshot',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
        ];
    }

    public function inscripto(): BelongsTo
    {
        return $this->belongsTo(ActaVolanteInscripto::class, 'acta_volante_inscripto_id');
    }

    public function inscripcionMesa(): BelongsTo
    {
        return $this->belongsTo(InscripcionMesa::class, 'inscripcion_mesa_id');
    }

    public function fichaPermisoExamen(): BelongsTo
    {
        return $this->belongsTo(FichaPermisoExamen::class, 'ficha_permiso_examen_id');
    }
}
