<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Projeto;
use App\Support\Autenticado;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class GravarProjetoRequest extends FormRequest
{
    /**
     * @return array<string, list<Unique|ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'nome' => [
                'required',
                'string',
                'max:120',
                // O nome é único por dono, não global: dois usuários podem ter
                // um projeto "Casa" sem se atrapalharem.
                Rule::unique(Projeto::class, 'nome')
                    ->where('user_id', Autenticado::de($this)->id)
                    ->ignore($this->route('projeto')),
            ],
            'cor' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nome.required' => 'Dê um nome ao projeto.',
            'nome.unique' => 'Você já tem um projeto com esse nome.',
            'nome.max' => 'O nome do projeto passa de 120 caracteres.',
            'cor.required' => 'Escolha uma cor para o projeto.',
            'cor.regex' => 'A cor precisa estar no formato #rrggbb.',
        ];
    }
}
