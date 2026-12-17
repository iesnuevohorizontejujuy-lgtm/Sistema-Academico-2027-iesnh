<?php

namespace App\Models;

use App\Enums\EstadoTramiteAcademico;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TramiteAcademico extends Model
{
    protected $table = 'tramites_academicos';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'codigo_seguimiento',
        'public_token',
        'alumno_id',
        'carrera_id',
        'plan_estudio_id',
        'tipo_tramite_id',
        'estado',
        'datos_solicitud',
        'observaciones_preceptor',
        'gestionado_por_id',
        'archivo_respuesta_path',
        'pago_status',
        'preference_id',
        'checkout_url',
        'payment_id',
        'monto',
        'resuelto_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estado' => EstadoTramiteAcademico::class,
            'datos_solicitud' => 'array',
            'monto' => 'decimal:2',
            'resuelto_at' => 'datetime',
        ];
    }

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class);
    }

    public function carrera(): BelongsTo
    {
        return $this->belongsTo(Carrera::class);
    }

    public function planEstudio(): BelongsTo
    {
        return $this->belongsTo(PlanEstudio::class, 'plan_estudio_id');
    }

    public function tipoTramite(): BelongsTo
    {
        return $this->belongsTo(TipoTramite::class, 'tipo_tramite_id');
    }

    public function gestionadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'gestionado_por_id');
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(TramiteEvento::class, 'tramite_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }
}
