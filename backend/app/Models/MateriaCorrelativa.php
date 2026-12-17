<?php

namespace App\Models;

use App\Enums\CondicionCorrelativa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MateriaCorrelativa extends Model
{
    protected $table = 'materia_correlativas';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'materia_id',
        'correlativa_id',
        'condicion',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'condicion' => CondicionCorrelativa::class,
        ];
    }

    public function materia(): BelongsTo
    {
        return $this->belongsTo(Materia::class, 'materia_id');
    }

    public function correlativa(): BelongsTo
    {
        return $this->belongsTo(Materia::class, 'correlativa_id');
    }
}
