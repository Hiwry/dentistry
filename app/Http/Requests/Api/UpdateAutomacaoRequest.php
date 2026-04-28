<?php

namespace App\Http\Requests\Api;

class UpdateAutomacaoRequest extends StoreAutomacaoRequest
{
    public function rules(): array
    {
        $rules = parent::rules();

        foreach ($rules as $field => $fieldRules) {
            $rules[$field] = collect($fieldRules)
                ->reject(fn ($rule) => $rule === 'required')
                ->prepend('sometimes')
                ->values()
                ->all();
        }

        return $rules;
    }
}
