<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

// O blade monta a página com @vite, que procura o arquivo no manifest. Sem
// isto a suíte só passaria depois de um `npm run build`, e o que se testa aqui
// é o backend, não o bundle.
pest()->beforeEach(function () {
    $this->withoutVite();
})->in('Feature');
