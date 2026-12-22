<?php

namespace App\Http\Requests;

use App\Data\LicitacaoFilters;
use App\Enums\Ordenacao;
use App\Enums\Periodo;
use App\Enums\Uf;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListLicitacoesRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'palavra_chave' => ['nullable', 'string', 'max:120'],
            'uf' => ['nullable', Rule::enum(Uf::class)],
            'periodo' => ['nullable', Rule::enum(Periodo::class)],
            'somente_abertas' => ['nullable', 'boolean'],
            'ordenacao' => ['nullable', Rule::enum(Ordenacao::class)],
        ];
    }

    public function filters(): LicitacaoFilters
    {
        $palavraChave = $this->string('palavra_chave')->trim()->toString();

        return new LicitacaoFilters(
            palavraChave: $palavraChave === '' ? null : $palavraChave,
            uf: $this->enum('uf', Uf::class),
            somenteAbertas: $this->boolean('somente_abertas'),
        );
    }

    public function periodo(): Periodo
    {
        return $this->enum('periodo', Periodo::class) ?? Periodo::SeteDias;
    }

    public function ordenacao(): Ordenacao
    {
        return $this->enum('ordenacao', Ordenacao::class) ?? Ordenacao::Recentes;
    }
}
