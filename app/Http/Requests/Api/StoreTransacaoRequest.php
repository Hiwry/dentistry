<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransacaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = $this->user()?->tenant_id;

        return [
            'paciente_id' => ['nullable', Rule::exists('pacientes', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId))],
            'consulta_id' => ['nullable', Rule::exists('consultas', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId))],
            'tipo' => ['required', Rule::in(['receita', 'despesa'])],
            'categoria' => ['required', 'string', 'max:100'],
            'descricao' => ['required', 'string', 'max:255'],
            'valor' => ['required', 'numeric', 'min:0.01'],
            'vencimento' => ['required', 'date'],
            'pago_em' => ['nullable', 'date'],
            'status' => ['nullable', Rule::in(['pendente', 'pago', 'cancelado'])],
            'forma_pagamento' => ['nullable', Rule::in(['dinheiro', 'pix', 'cartao_credito', 'cartao_debito', 'boleto', 'convenio'])],
            'comprovante' => ['nullable', 'string', 'max:255'],
        ];
    }
}
