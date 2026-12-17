<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class OrdenInscripcionMateria extends Model
{
    protected $table = 'ordenes_inscripcion_materias';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_token',
        'alumno_id',
        'carrera_id',
        'plan_estudio_id',
        'periodo_inscripcion_id',
        'ciclo_lectivo',
        'monto',
        'currency_id',
        'status',
        'exenta_pago',
        'origen_exencion',
        'preference_id',
        'checkout_url',
        'payment_id',
        'payment_status_detail',
        'request_fingerprint',
        'paid_at',
        'last_webhook_at',
        'alta_administrativa_por_id',
        'motivo_alta_administrativa',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $orden): void {
            if (blank($orden->public_token)) {
                $orden->public_token = (string) Str::uuid();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ciclo_lectivo' => 'integer',
            'monto' => 'decimal:2',
            'exenta_pago' => 'boolean',
            'paid_at' => 'datetime',
            'last_webhook_at' => 'datetime',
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

    public function periodoInscripcion(): BelongsTo
    {
        return $this->belongsTo(PeriodoInscripcionMateria::class, 'periodo_inscripcion_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrdenInscripcionMateriaItem::class, 'orden_id');
    }

    public function cursadas(): HasMany
    {
        return $this->hasMany(Cursada::class, 'orden_inscripcion_id');
    }

    public function altaAdministrativaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'alta_administrativa_por_id');
    }
}
