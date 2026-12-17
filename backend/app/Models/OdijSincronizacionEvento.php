<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OdijSincronizacionEvento extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'odij_sincronizacion_eventos';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sincronizacion_id',
        'nivel',
        'dni',
        'mensaje',
        'contexto',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'contexto' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function sincronizacion(): BelongsTo
    {
        return $this->belongsTo(OdijSincronizacion::class, 'sincronizacion_id');
    }
}
