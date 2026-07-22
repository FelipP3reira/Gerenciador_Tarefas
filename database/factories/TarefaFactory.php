<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Prioridade;
use App\Models\Tarefa;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tarefa>
 */
class TarefaFactory extends Factory
{
    protected $model = Tarefa::class;

    /**
     * @return array<model-property<Tarefa>, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'titulo' => ucfirst(fake()->sentence(3)),
            'notas' => fake()->boolean() ? fake()->paragraph() : null,
            'prioridade' => fake()->randomElement(Prioridade::cases()),
            'vence_em' => fake()->boolean(70) ? fake()->dateTimeBetween('-3 days', '+10 days') : null,
        ];
    }

    public function de(User $dono): self
    {
        return $this->state(['user_id' => $dono->id]);
    }

    public function concluida(): self
    {
        return $this->state(['concluida_em' => now()]);
    }
}
