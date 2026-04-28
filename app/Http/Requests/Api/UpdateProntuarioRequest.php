<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProntuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'evolucao' => ['sometimes', 'nullable', 'string'],
            'dentes' => ['sometimes', 'array'],
            'procedimentos_realizados' => ['sometimes', 'array'],
            'observacoes' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
