<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Frequencia;
use App\Enums\Prioridade;
use App\Models\Scopes\EscopoDoDono;
use Carbon\CarbonImmutable;
use Database\Factories\TarefaFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $projeto_id
 * @property int|null $tarefa_pai_id
 * @property string $titulo
 * @property string|null $notas
 * @property Prioridade $prioridade
 * @property CarbonImmutable|null $vence_em
 * @property CarbonImmutable|null $concluida_em
 * @property Frequencia|null $recorrencia_frequencia
 * @property int $recorrencia_intervalo
 */
#[ScopedBy(EscopoDoDono::class)]
class Tarefa extends Model
{
    /** @use HasFactory<TarefaFactory> */
    use HasFactory;

    protected $table = 'tarefas';

    // user_id fora: o dono vem sempre de quem está logado.
    protected $fillable = [
        'projeto_id',
        'tarefa_pai_id',
        'titulo',
        'notas',
        'prioridade',
        'vence_em',
        'recorrencia_frequencia',
        'recorrencia_intervalo',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'prioridade' => Prioridade::class,
            'recorrencia_frequencia' => Frequencia::class,
            'vence_em' => 'immutable_datetime',
            'concluida_em' => 'immutable_datetime',
        ];
    }

    public function estaConcluida(): bool
    {
        return $this->concluida_em !== null;
    }

    public function eRecorrente(): bool
    {
        return $this->recorrencia_frequencia !== null;
    }

    /** @return BelongsTo<User, $this> */
    public function dono(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Projeto, $this> */
    public function projeto(): BelongsTo
    {
        return $this->belongsTo(Projeto::class);
    }

    /** @return BelongsTo<Tarefa, $this> */
    public function pai(): BelongsTo
    {
        return $this->belongsTo(Tarefa::class, 'tarefa_pai_id');
    }

    /** @return HasMany<Tarefa, $this> */
    public function subtarefas(): HasMany
    {
        return $this->hasMany(Tarefa::class, 'tarefa_pai_id');
    }

    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'tarefa_tag');
    }

    /**
     * As tarefas das quais esta depende — as que precisam terminar primeiro.
     *
     * @return BelongsToMany<Tarefa, $this>
     */
    public function dependeDe(): BelongsToMany
    {
        return $this->belongsToMany(Tarefa::class, 'dependencias', 'tarefa_id', 'depende_de_id');
    }

    /**
     * As tarefas que dependem desta — as que esperam por ela.
     *
     * @return BelongsToMany<Tarefa, $this>
     */
    public function bloqueia(): BelongsToMany
    {
        return $this->belongsToMany(Tarefa::class, 'dependencias', 'depende_de_id', 'tarefa_id');
    }
}
