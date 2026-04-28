<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTransacaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo' => ['sometimes', Rule::in(['receita', 'despesa'])],
            'categoria' => ['sometimes', 'string', 'max:100'],
            'descricao' => ['sometimes', 'string', 'max:255'],
            'valor' => ['sometimes', 'numeric', 'min:0.01'],
            'vencimento' => ['sometimes', 'date'],
            'pago_em' => ['nullable', 'date'],
            'status' => ['sometimes', Rule::in(['pendente', 'pago', 'cancelado'])],
            'forma_pagamento' => ['nullable', Rule::in(['dinheiro', 'pix', 'cartao_credito', 'cartao_debito', 'boleto', 'convenio'])],
            'comprovante' => ['nullable', 'string', 'max:255'],
        ];
    }
}
