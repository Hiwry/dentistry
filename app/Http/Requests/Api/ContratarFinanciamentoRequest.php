<?php

namespace App\Http\Requests\Api;

class ContratarFinanciamentoRequest extends SimularFinanciamentoRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'opcao_escolhida' => ['required', 'array'],
            'opcao_escolhida.parcelas' => ['required', 'integer', 'min:1'],
            'opcao_escolhida.valor_parcela' => ['required', 'numeric', 'min:0.01'],
            'opcao_escolhida.taxa_juros' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
