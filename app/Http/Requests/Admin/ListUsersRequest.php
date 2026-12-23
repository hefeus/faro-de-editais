<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ListUsersRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'busca' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function busca(): ?string
    {
        $busca = trim((string) $this->validated('busca'));

        return $busca === '' ? null : $busca;
    }
}
