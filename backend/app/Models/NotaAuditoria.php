<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotaAuditoria extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'nota_auditorias';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'alumno_id',
        'materia_id',
        'origen',
        'referencia_id',
        'condicion_anterior',
        'nota_anterior',
        'condicion_nueva',
        'nota_nueva',
        'libro',
        'folio',
        'actor_id',
        'motivo',
        'ip',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nota_anterior' => 'decimal:2',
            'nota_nueva' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class);
    }

    public function materia(): BelongsTo
    {
        return $this->belongsTo(Materia::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
