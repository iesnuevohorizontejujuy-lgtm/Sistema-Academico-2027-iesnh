<?php

namespace App\Models;

use App\Enums\EstadoTramiteAcademico;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TramiteEvento extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'tramite_eventos';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tramite_id',
        'estado_anterior',
        'estado_nuevo',
        'comentario',
        'actor_id',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estado_anterior' => EstadoTramiteAcademico::class,
            'estado_nuevo' => EstadoTramiteAcademico::class,
            'created_at' => 'datetime',
        ];
    }

    public function tramite(): BelongsTo
    {
        return $this->belongsTo(TramiteAcademico::class, 'tramite_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
