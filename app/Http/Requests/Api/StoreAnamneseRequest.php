<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAnamneseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = $this->user()?->tenant_id;

        return [
            'paciente_id' => ['required', Rule::exists('pacientes', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId))],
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
