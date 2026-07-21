<?php

declare(strict_types=1);

use App\Models\Projeto;
use App\Models\User;
use App\Policies\ProjetoPolicy;
use Illuminate\Support\Facades\Gate;

/**
 * Pela HTTP a policy quase nunca reprova: o escopo global esconde o registro
 * alheio antes, e a rota devolve 404. Estes testes cutucam a segunda camada
 * direto, senão ela poderia estar quebrada sem ninguém notar — foi o que
 * aconteceu quando o `authorize()` não existia no controller base.
 */
test('o dono pode ver, editar e apagar', function () {
    $dono = User::factory()->create();
    $projeto = Projeto::factory()->de($dono)->create();
    $policy = new ProjetoPolicy;

    expect($policy->view($dono, $projeto))->toBeTrue()
        ->and($policy->update($dono, $projeto))->toBeTrue()
        ->and($policy->delete($dono, $projeto))->toBeTrue();
});

test('quem não é dono não pode nada', function () {
    $estranho = User::factory()->create();
    $projeto = Projeto::factory()->de(User::factory()->create())->create();
    $policy = new ProjetoPolicy;

    expect($policy->view($estranho, $projeto))->toBeFalse()
        ->and($policy->update($estranho, $projeto))->toBeFalse()
        ->and($policy->delete($estranho, $projeto))->toBeFalse();
});

test('a policy é encontrada pela convenção de nomes', function () {
    // A descoberta automática liga Projeto a ProjetoPolicy pelo nome. Renomear
    // a classe ou trocá-la de pasta desligaria a autorização em silêncio.
    expect(Gate::getPolicyFor(Projeto::class))->toBeInstanceOf(ProjetoPolicy::class);
});

test('a policy está registrada e o controller sabe autorizar', function () {
    // Guarda de regressão: o controller base do Laravel 11+ vem sem o trait
    // AuthorizesRequests, e `$this->authorize()` estoura em vez de autorizar.
    $dono = User::factory()->create();
    $projeto = Projeto::factory()->de($dono)->create(['nome' => 'Antigo']);

    $this->actingAs($dono)
        ->put("/projetos/{$projeto->id}", ['nome' => 'Novo', 'cor' => '#123456'])
        ->assertRedirect('/projetos');

    expect($projeto->refresh()->nome)->toBe('Novo');
});
