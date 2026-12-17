<?php

namespace App\Models;

use App\Enums\ActaVolanteEstadoNomina;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ActaVolanteInscripto extends Model
{
    protected $table = 'acta_volante_inscriptos';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'acta_volante_id',
        'identity_key',
        'alumno_id',
        'dni',
        'apellido',
        'nombres',
        'condicion',
        'origen_resuelto',
        'estado_academico',
        'nota_snapshot',
        'estado_nomina',
        'orden',
        'motivo_exclusion',
        'excluido_by',
        'excluido_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dni' => 'encrypted',
            'apellido' => 'encrypted',
            'nombres' => 'encrypted',
            'nota_snapshot' => 'decimal:2',
            'estado_nomina' => ActaVolanteEstadoNomina::class,
            'orden' => 'integer',
            'excluido_at' => 'datetime',
        ];
    }

    public function actaVolante(): BelongsTo
    {
        return $this->belongsTo(ActaVolante::class, 'acta_volante_id');
    }

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class);
    }

    public function fuentes(): HasMany
    {
        return $this->hasMany(ActaVolanteInscriptoFuente::class, 'acta_volante_inscripto_id');
    }
}
