<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAutomacaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255'],
            'gatilho' => ['required', Rule::in(['consulta_agendada', 'D-1', 'pos_consulta', 'parcela_vencida', 'inativo_90dias'])],
            'delay_horas' => ['nullable', 'integer', 'min:0', 'max:8760'],
            'template_mensagem' => ['required', 'string'],
            'ativo' => ['nullable', 'boolean'],
        ];
    }
}
