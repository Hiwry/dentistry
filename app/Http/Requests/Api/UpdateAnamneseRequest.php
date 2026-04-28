<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAnamneseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'alergias' => ['nullable', 'string'],
            'medicamentos_uso' => ['nullable', 'string'],
            'doencas_sistemicas' => ['nullable', 'array'],
            'pressao_arterial' => ['nullable', 'string', 'max:50'],
            'gravidez' => ['nullable', 'boolean'],
            'fumante' => ['nullable', 'boolean'],
            'observacoes_medicas' => ['nullable', 'string'],
        ];
    }
}
