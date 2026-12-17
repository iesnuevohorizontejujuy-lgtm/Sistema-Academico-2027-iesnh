<?php

namespace App\Http\Requests\Docente;

use App\Models\Clase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarNotasFinalesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $docente = $this->user()?->docente;
        $clase = $this->route('clase');

        return $docente !== null
            && $clase instanceof Clase
            && $clase->docente_id === $docente->id;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'cerrar_planilla' => ['sometimes', 'boolean'],
            'registros' => ['required', 'array', 'min:1'],
            'registros.*.cursada_id' => ['required', 'integer', 'distinct', 'exists:cursadas,id'],
            'registros.*.estado' => ['required', 'string', Rule::in(['promocionado', 'regularizado', 'libre', 'ausente', 'equivalencia'])],
            'registros.*.nota_final' => ['nullable', 'numeric', 'min:1', 'max:10'],
            'registros.*.fecha_nota_final' => ['nullable', 'date'],
        ];
    }
}
