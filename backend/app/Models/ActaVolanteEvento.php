<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActaVolanteEvento extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'acta_volante_eventos';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'acta_volante_id',
        'evento',
        'actor_id',
        'actor_nombre',
        'metadata',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actaVolante(): BelongsTo
    {
        return $this->belongsTo(ActaVolante::class, 'acta_volante_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
