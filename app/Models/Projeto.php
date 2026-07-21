<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Scopes\EscopoDoDono;
use Database\Factories\ProjetoFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $nome
 * @property string $cor
 */
#[ScopedBy(EscopoDoDono::class)]
class Projeto extends Model
{
    /** @use HasFactory<ProjetoFactory> */
    use HasFactory;

    protected $table = 'projetos';

    // `user_id` fica fora de propósito: o dono vem sempre de quem está logado,
    // nunca do que o navegador mandou.
    protected $fillable = ['nome', 'cor'];

    /** @return BelongsTo<User, $this> */
    public function dono(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
