<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Scopes\EscopoDoDono;
use Database\Factories\TagFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $nome
 */
#[ScopedBy(EscopoDoDono::class)]
class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
    use HasFactory;

    protected $table = 'tags';

    protected $fillable = ['nome'];

    /** @return BelongsToMany<Tarefa, $this> */
    public function tarefas(): BelongsToMany
    {
        return $this->belongsToMany(Tarefa::class, 'tarefa_tag');
    }
}
