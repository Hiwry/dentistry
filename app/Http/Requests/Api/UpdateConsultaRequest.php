<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateConsultaRequest extends FormRequest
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
                'sometimes',
                Rule::exists('pacientes', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
            'dentista_id' => [
                'sometimes',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
            'cadeira' => ['nullable', 'string', 'max:100'],
            'data_hora' => ['sometimes', 'date'],
            'duracao_minutos' => ['sometimes', 'integer', 'min:15', 'max:480'],
            'status' => ['sometimes', Rule::in(['agendado', 'confirmado', 'realizado', 'falta', 'cancelado', 'agendada', 'confirmada', 'realizada', 'cancelada'])],
            'observacoes' => ['nullable', 'string'],
            'origem' => ['sometimes', Rule::in(['sistema', 'whatsapp', 'telefone', 'site'])],
        ];
    }
}
