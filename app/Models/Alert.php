<?php

namespace App\Models;

use App\Data\LicitacaoFilters;
use App\Enums\Uf;
use Carbon\CarbonImmutable;
use Database\Factories\AlertFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string|null $palavra_chave
 * @property Uf|null $uf
 * @property bool $somente_abertas
 * @property bool $ativo
 * @property CarbonImmutable|null $last_sent_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 */
#[Fillable(['palavra_chave', 'uf', 'somente_abertas', 'ativo'])]
class Alert extends Model
{
    /** @use HasFactory<AlertFactory> */
    use HasFactory;

    public const int MAX_PER_USER = 10;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'somente_abertas' => false,
        'ativo' => true,
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsToMany<Licitacao, $this>
     */
    public function licitacoesEntregues(): BelongsToMany
    {
        return $this->belongsToMany(Licitacao::class, 'alert_deliveries')->withPivot('sent_at');
    }

    public function filters(): LicitacaoFilters
    {
        return new LicitacaoFilters(
            palavraChave: $this->palavra_chave,
            uf: $this->uf,
            somenteAbertas: $this->somente_abertas,
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'uf' => Uf::class,
            'somente_abertas' => 'boolean',
            'ativo' => 'boolean',
            'last_sent_at' => 'immutable_datetime',
        ];
    }
}
