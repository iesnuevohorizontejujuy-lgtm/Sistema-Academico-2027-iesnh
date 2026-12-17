<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Horario extends Model
{
    protected $table = 'horarios';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'clase_id',
        'dia_semana',
        'hora_inicio',
        'hora_fin',
        'aula',
    ];

    public function clase(): BelongsTo
    {
        return $this->belongsTo(Clase::class);
    }
}
