<?php

namespace App\Http\Requests\Alumno;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePerfilAlumnoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->alumno !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->user();
        $alumno = $user?->alumno;

        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:150'],
            'apellido' => ['sometimes', 'required', 'string', 'max:150'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('alumnos', 'email')->ignore($alumno?->id),
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'cuil' => ['nullable', 'string', 'max:20'],
            'telefono' => ['nullable', 'string', 'max:60'],
            'telefono_alternativo' => ['nullable', 'string', 'max:60'],
            'fecha_nacimiento' => ['nullable', 'date', 'before:today'],
            'sexo' => ['nullable', 'string', 'max:30'],
            'estado_civil' => ['nullable', 'string', 'max:40'],
            'nacionalidad' => ['nullable', 'string', 'max:80'],
            'anio_egreso' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'domicilio' => ['nullable', 'string', 'max:255'],
            'domicilio_detalle' => ['nullable', 'array'],
            'localidad_id' => ['nullable', 'integer', 'exists:localidades,id'],
            'foto_perfil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
