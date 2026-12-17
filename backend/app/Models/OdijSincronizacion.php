<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OdijSincronizacion extends Model
{
    protected $table = 'odij_sincronizaciones';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'origen',
        'tipo_operacion',
        'estado',
        'filtros',
        'progreso_actual',
        'progreso_total',
        'estadisticas',
        'iniciado_por_id',
        'iniciado_at',
        'finalizado_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'filtros' => 'array',
            'progreso_actual' => 'integer',
            'progreso_total' => 'integer',
            'estadisticas' => 'array',
            'iniciado_at' => 'datetime',
            'finalizado_at' => 'datetime',
        ];
    }

    public function iniciadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'iniciado_por_id');
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(OdijSincronizacionEvento::class, 'sincronizacion_id')
            ->orderByDesc('id');
    }
}
