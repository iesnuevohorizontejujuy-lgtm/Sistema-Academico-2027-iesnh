<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Docente extends Model
{
    use HasFactory;

    protected $table = 'docentes';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'dni',
        'cuil',
        'apellido',
        'nombre',
        'email',
        'telefono',
        'domicilio',
        'fecha_nacimiento',
        'titulo_academico',
        'estado',
        'datos_personales_actualizados_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
            'datos_personales_actualizados_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function clases(): HasMany
    {
        return $this->hasMany(Clase::class);
    }
}
