<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProntuarioRequest extends FormRequest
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
            'consulta_id' => ['nullable', Rule::exists('consultas', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId))],
            'evolucao' => ['nullable', 'string'],
            'dentes' => ['nullable', 'array'],
            'procedimentos_realizados' => ['nullable', 'array'],
            'observacoes' => ['nullable', 'string'],
        ];
    }
}
