<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Localidad extends Model
{
    protected $table = 'localidades';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nombre',
        'departamento',
        'provincia',
        'codigo_postal',
    ];

    public function alumnos(): HasMany
    {
        return $this->hasMany(Alumno::class);
    }
}
