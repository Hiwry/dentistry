<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreConsultaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = $this->user()?->tenant_id;

        return [
            'paciente_id' => [
                'required',
                Rule::exists('pacientes', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
            'dentista_id' => [
                'required',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
            'cadeira' => ['nullable', 'string', 'max:100'],
            'data_hora' => ['required', 'date'],
            'duracao_minutos' => ['nullable', 'integer', 'min:15', 'max:480'],
            'status' => ['nullable', Rule::in(['agendado', 'confirmado', 'realizado', 'falta', 'cancelado', 'agendada', 'confirmada', 'realizada', 'cancelada'])],
            'observacoes' => ['nullable', 'string'],
            'origem' => ['nullable', Rule::in(['sistema', 'whatsapp', 'telefone', 'site'])],
        ];
    }
}
