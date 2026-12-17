<?php

namespace App\Http\Requests\Docente;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePerfilDocenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->docente !== null;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $user = $this->user();
        $docenteId = $user?->docente?->id;

        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:150'],
            'apellido' => ['sometimes', 'required', 'string', 'max:150'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('docentes', 'email')->ignore($docenteId),
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'telefono' => ['sometimes', 'nullable', 'string', 'max:60'],
            'domicilio' => ['sometimes', 'nullable', 'string', 'max:255'],
            'fecha_nacimiento' => ['sometimes', 'nullable', 'date', 'before:today'],
            'titulo_academico' => ['sometimes', 'nullable', 'string', 'max:200'],
            'foto_perfil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
