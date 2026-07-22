<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    // A partir do Laravel 11 o controller base vem vazio. Sem este trait,
    // `$this->authorize(...)` nem existe: a chamada estoura em vez de autorizar.
    use AuthorizesRequests;
}
