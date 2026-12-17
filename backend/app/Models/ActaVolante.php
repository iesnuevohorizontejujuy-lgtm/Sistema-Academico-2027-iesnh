<?php

namespace App\Models;

use App\Enums\ActaVolanteEstado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ActaVolante extends Model
{
    protected $table = 'actas_volantes';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'uuid',
        'selection_hash',
        'active_draft_key',
        'content_hash',
        'version',
        'reemplaza_acta_volante_id',
        'mesa_examen_id',
        'convocatoria_id',
        'carrera_id',
        'materia_id',
        'carrera_nombre',
        'materia_nombre',
        'materia_anio',
        'turno',
        'condicion',
        'llamado',
        'fecha_examen',
        'ciclo_lectivo',
        'libro',
        'folio',
        'estado',
        'cantidad_total',
        'cantidad_incluidos',
        'cantidad_excluidos',
        'pdf_disk',
        'pdf_path',
        'pdf_sha256',
        'pdf_size',
        'emitida_at',
        'cerrada_at',
        'anulada_at',
        'motivo_anulacion',
        'created_by',
        'updated_by',
        'emitida_by',
        'cerrada_by',
        'anulada_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $acta): void {
            if (blank($acta->uuid)) {
                $acta->uuid = (string) Str::uuid();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'materia_anio' => 'integer',
            'fecha_examen' => 'date',
            'ciclo_lectivo' => 'integer',
            'estado' => ActaVolanteEstado::class,
            'cantidad_total' => 'integer',
            'cantidad_incluidos' => 'integer',
            'cantidad_excluidos' => 'integer',
            'pdf_size' => 'integer',
            'emitida_at' => 'datetime',
            'cerrada_at' => 'datetime',
            'anulada_at' => 'datetime',
        ];
    }

    public function mesaExamen(): BelongsTo
    {
        return $this->belongsTo(MesaExamen::class, 'mesa_examen_id');
    }

    public function convocatoria(): BelongsTo
    {
        return $this->belongsTo(ConvocatoriaExamen::class, 'convocatoria_id');
    }

    public function carrera(): BelongsTo
    {
        return $this->belongsTo(Carrera::class);
    }

    public function materia(): BelongsTo
    {
        return $this->belongsTo(Materia::class);
    }

    public function reemplazaActa(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reemplaza_acta_volante_id');
    }

    public function inscriptos(): HasMany
    {
        return $this->hasMany(ActaVolanteInscripto::class, 'acta_volante_id')->orderBy('orden');
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(ActaVolanteEvento::class, 'acta_volante_id')->orderByDesc('id');
    }
}
