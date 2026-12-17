<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class FichaPermisoExamen extends Model
{
    protected $table = 'fichas_permiso_examen';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_token',
        'alumno_id',
        'carrera_id',
        'plan_estudio_id',
        'convocatoria_id',
        'turno',
        'llamado',
        'apellido',
        'nombres',
        'dni',
        'telefono',
        'fecha',
        'materias',
        'monto',
        'currency_id',
        'status',
        'preference_id',
        'checkout_url',
        'payment_id',
        'payment_status_detail',
        'request_fingerprint',
        'paid_at',
        'last_webhook_at',
        'alta_administrativa_por_id',
        'motivo_alta_administrativa',
        'alta_administrativa_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $ficha): void {
            if (blank($ficha->public_token)) {
                $ficha->public_token = (string) Str::uuid();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'materias' => 'array',
            'monto' => 'decimal:2',
            'paid_at' => 'datetime',
            'last_webhook_at' => 'datetime',
            'alta_administrativa_at' => 'datetime',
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

    public function convocatoria(): BelongsTo
    {
        return $this->belongsTo(ConvocatoriaExamen::class, 'convocatoria_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(FichaPermisoExamenItem::class, 'ficha_id');
    }

    public function inscripcionesMesa(): HasMany
    {
        return $this->hasMany(InscripcionMesa::class, 'ficha_permiso_examen_id');
    }

    public function altaAdministrativaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'alta_administrativa_por_id');
    }
}
