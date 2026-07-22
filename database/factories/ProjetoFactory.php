<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Projeto;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Projeto>
 */
class ProjetoFactory extends Factory
{
    protected $model = Projeto::class;

    /**
     * @return array<model-property<Projeto>, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            // `words(2, true)` devolveria array quando o segundo argumento é
            // falso; `sentence` já entrega string, e o `unique` evita esbarrar
            // no índice de nome por dono.
            'nome' => ucfirst(fake()->unique()->sentence(2)),
            'cor' => fake()->hexColor(),
        ];
    }

    public function de(User $dono): self
    {
        return $this->state(['user_id' => $dono->id]);
    }
}
