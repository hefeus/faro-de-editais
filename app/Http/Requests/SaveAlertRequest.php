<?php

namespace App\Http\Requests;

use App\Enums\Uf;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveAlertRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'palavra_chave' => ['nullable', 'string', 'max:120'],
            'uf' => ['nullable', Rule::enum(Uf::class)],
            'somente_abertas' => ['boolean'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $semFiltro = blank($this->input('palavra_chave')) && blank($this->input('uf'));

                if ($semFiltro) {
                    $validator->errors()->add('palavra_chave', 'Informe uma palavra-chave ou um estado.');
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'palavra_chave' => $this->string('palavra_chave')->trim()->toString() ?: null,
        ]);
    }
}
