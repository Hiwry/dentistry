<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrcamentoRequest extends FormRequest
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
            'dentista_id' => ['nullable', Rule::exists('users', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId))],
            'itens' => ['required', 'array', 'min:1'],
            'itens.*.descricao' => ['required', 'string', 'max:255'],
            'itens.*.quantidade' => ['nullable', 'numeric', 'min:0.01'],
            'itens.*.valor_unitario' => ['nullable', 'numeric', 'min:0'],
            'itens.*.valor_total' => ['nullable', 'numeric', 'min:0'],
            'desconto' => ['nullable', 'numeric', 'min:0'],
            'parcelamento' => ['nullable', 'integer', 'min:1', 'max:36'],
            'validade' => ['required', 'date', 'after_or_equal:today'],
            'observacoes' => ['nullable', 'string'],
        ];
    }
}
