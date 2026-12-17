<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracionAcademica extends Model
{
    protected $table = 'configuracion_academica';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'clave',
        'valor',
        'descripcion',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor' => 'array',
        ];
    }

    public static function obtener(string $clave, mixed $default = null): mixed
    {
        $registro = static::query()->where('clave', $clave)->first();

        if ($registro === null) {
            return $default;
        }

        if (is_array($registro->valor) && array_key_exists('value', $registro->valor)) {
            return $registro->valor['value'] ?? $default;
        }

        return $registro->valor ?? $default;
    }
}
