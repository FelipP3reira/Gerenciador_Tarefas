<?php

declare(strict_types=1);

use App\Http\Controllers\ConclusaoController;
use App\Http\Controllers\DependenciaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjetoController;
use App\Http\Controllers\TarefaController;
use App\Http\Controllers\TarefaViewController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('projetos', [ProjetoController::class, 'index'])->name('projetos.index');
    Route::post('projetos', [ProjetoController::class, 'store'])->name('projetos.store');
    Route::put('projetos/{projeto}', [ProjetoController::class, 'update'])->name('projetos.update');
    Route::delete('projetos/{projeto}', [ProjetoController::class, 'destroy'])->name('projetos.destroy');

    // Visões: hoje, atrasadas, por projeto. O filtro vem na query string.
    Route::get('tarefas', [TarefaViewController::class, 'index'])->name('tarefas.index');
    Route::post('tarefas', [TarefaController::class, 'store'])->name('tarefas.store');
    Route::put('tarefas/{tarefa}', [TarefaController::class, 'update'])->name('tarefas.update');
    Route::delete('tarefas/{tarefa}', [TarefaController::class, 'destroy'])->name('tarefas.destroy');

    Route::post('tarefas/{tarefa}/conclusao', [ConclusaoController::class, 'store'])
        ->name('tarefas.concluir');
    Route::delete('tarefas/{tarefa}/conclusao', [ConclusaoController::class, 'destroy'])
        ->name('tarefas.reabrir');

    Route::post('tarefas/{tarefa}/dependencias', [DependenciaController::class, 'store'])
        ->name('tarefas.dependencias.store');
    Route::delete('tarefas/{tarefa}/dependencias/{dependeDe}', [DependenciaController::class, 'destroy'])
        ->name('tarefas.dependencias.destroy');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
