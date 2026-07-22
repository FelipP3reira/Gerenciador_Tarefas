<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\Frequencia;
use App\Enums\Prioridade;
use App\Models\Projeto;
use App\Models\Tag;
use App\Models\Tarefa;
use App\Support\Autenticado;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Exists;

class GravarTarefaRequest extends FormRequest
{
    /**
     * @return array<string, list<Enum|Exists|ValidationRule|string>>
     */
    public function rules(): array
    {
        $meusIds = Autenticado::de($this)->id;

        return [
            'titulo' => ['required', 'string', 'max:200'],
            'notas' => ['nullable', 'string', 'max:5000'],
            'prioridade' => ['required', Rule::enum(Prioridade::class)],
            'vence_em' => ['nullable', 'date'],

            // O projeto e a tarefa-pai têm que ser do próprio usuário: o `exists`
            // filtra por user_id para não deixar apontar para dado alheio.
            'projeto_id' => [
                'nullable',
                Rule::exists(Projeto::class, 'id')->where('user_id', $meusIds),
            ],
            'tarefa_pai_id' => [
                'nullable',
                Rule::exists(Tarefa::class, 'id')->where('user_id', $meusIds),
            ],

            'recorrencia_frequencia' => ['nullable', Rule::enum(Frequencia::class)],
            'recorrencia_intervalo' => ['nullable', 'integer', 'min:1', 'max:365'],

            'tags' => ['array'],
            'tags.*' => [Rule::exists(Tag::class, 'id')->where('user_id', $meusIds)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'titulo.required' => 'Dê um título à tarefa.',
            'titulo.max' => 'O título passa de 200 caracteres.',
            'prioridade.required' => 'Escolha uma prioridade.',
            'projeto_id.exists' => 'Esse projeto não existe ou não é seu.',
            'tarefa_pai_id.exists' => 'Essa tarefa-pai não existe ou não é sua.',
        ];
    }
}
