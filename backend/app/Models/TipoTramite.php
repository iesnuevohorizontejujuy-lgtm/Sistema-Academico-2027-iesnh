<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoTramite extends Model
{
    protected $table = 'tipos_tramite';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'requiere_pago',
        'monto',
        'requiere_legajo_completo',
        'requiere_plan_completo',
        'campos_extra_schema',
        'activo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requiere_pago' => 'boolean',
            'monto' => 'decimal:2',
            'requiere_legajo_completo' => 'boolean',
            'requiere_plan_completo' => 'boolean',
            'campos_extra_schema' => 'array',
            'activo' => 'boolean',
        ];
    }
}
