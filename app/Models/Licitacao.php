<?php

namespace App\Models;

use App\Data\LicitacaoFilters;
use App\Enums\Ordenacao;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\LicitacaoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property string $numero_controle_pncp
 * @property string $orgao_cnpj
 * @property string $orgao_nome
 * @property string|null $unidade_nome
 * @property int $ano_compra
 * @property int $sequencial_compra
 * @property string|null $numero_compra
 * @property int $modalidade_id
 * @property string $modalidade_nome
 * @property int $situacao_id
 * @property string $situacao_nome
 * @property string $objeto
 * @property string|null $informacao_complementar
 * @property string|null $valor_estimado
 * @property bool $srp
 * @property string $uf
 * @property string|null $municipio
 * @property string|null $codigo_ibge
 * @property string|null $link_sistema_origem
 * @property CarbonImmutable $publicada_em
 * @property CarbonImmutable|null $abertura_em
 * @property CarbonImmutable|null $encerramento_em
 * @property CarbonImmutable|null $atualizada_no_pncp_em
 * @property string|null $processo
 * @property string|null $modo_disputa_nome
 * @property string|null $amparo_legal_nome
 * @property string|null $amparo_legal_descricao
 * @property string|null $instrumento_convocatorio_nome
 * @property string|null $plataforma_nome
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property bool|null $salva
 */
#[Table('licitacoes')]
#[Hidden(['search_vector'])]
#[Fillable([
    'numero_controle_pncp', 'orgao_cnpj', 'orgao_nome', 'unidade_nome', 'ano_compra', 'sequencial_compra',
    'numero_compra', 'modalidade_id', 'modalidade_nome', 'situacao_id', 'situacao_nome', 'objeto',
    'informacao_complementar', 'valor_estimado', 'srp', 'uf', 'municipio', 'codigo_ibge', 'link_sistema_origem',
    'publicada_em', 'abertura_em', 'encerramento_em', 'atualizada_no_pncp_em', 'processo', 'modo_disputa_nome',
    'amparo_legal_nome', 'amparo_legal_descricao', 'instrumento_convocatorio_nome', 'plataforma_nome',
])]
class Licitacao extends Model
{
    /** @use HasFactory<LicitacaoFactory> */
    use HasFactory;

    /**
     * @return BelongsToMany<User, $this>
     */
    public function salvaPor(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_licitacoes')->withTimestamps();
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withSalvaPor(Builder $query, ?User $user): void
    {
        if ($user === null) {
            return;
        }

        $query->withExists(['salvaPor as salva' => fn (Builder $query) => $query->whereKey($user->getKey())]);
    }

    public function isAberta(): bool
    {
        return $this->encerramento_em?->isFuture() ?? false;
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, LicitacaoFilters $filters): void
    {
        $query
            ->when($filters->palavraChave, fn (Builder $query, string $termo) => $query->search($termo))
            ->when($filters->uf, fn (Builder $query, $uf) => $query->where('uf', $uf->value))
            ->when($filters->somenteAbertas, fn (Builder $query) => $query->abertas());
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $termo): void
    {
        $query->whereRaw(
            "search_vector @@ websearch_to_tsquery('portuguese', immutable_unaccent(?))",
            [$termo],
        );
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function abertas(Builder $query): void
    {
        $query->where('encerramento_em', '>', now());
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function publicadasDesde(Builder $query, CarbonInterface $inicio): void
    {
        $query->where('publicada_em', '>=', $inicio);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ordenadasPor(Builder $query, Ordenacao $ordenacao): void
    {
        match ($ordenacao) {
            Ordenacao::Recentes => $query->orderByDesc('publicada_em'),
            Ordenacao::Encerramento => $query
                ->orderByRaw('CASE WHEN encerramento_em > ? THEN encerramento_em END ASC NULLS LAST', [now()])
                ->orderByRaw('encerramento_em DESC NULLS FIRST'),
            Ordenacao::MaiorValor => $query->orderByRaw('valor_estimado DESC NULLS LAST'),
        };

        $query->orderByDesc('id');
    }

    public function diasParaEncerramento(): ?int
    {
        if ($this->encerramento_em === null) {
            return null;
        }

        $timezone = config()->string('pncp.timezone');
        $hoje = now($timezone)->startOfDay();
        $diaDoEncerramento = $this->encerramento_em->setTimezone($timezone)->startOfDay();

        return (int) round($hoje->diffInDays($diaDoEncerramento, absolute: false));
    }

    public function linkSistemaOrigemSeguro(): ?string
    {
        $link = $this->link_sistema_origem;

        if ($link === null) {
            return null;
        }

        $scheme = mb_strtolower((string) parse_url($link, PHP_URL_SCHEME));
        $hasHost = (string) parse_url($link, PHP_URL_HOST) !== '';
        $isWebUrl = in_array($scheme, ['http', 'https'], true) && $hasHost;

        return $isWebUrl ? $link : null;
    }

    public function pncpUrl(): string
    {
        return sprintf(
            'https://pncp.gov.br/app/editais/%s/%d/%d',
            $this->orgao_cnpj,
            $this->ano_compra,
            $this->sequencial_compra,
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ano_compra' => 'integer',
            'sequencial_compra' => 'integer',
            'modalidade_id' => 'integer',
            'situacao_id' => 'integer',
            'valor_estimado' => 'decimal:2',
            'srp' => 'boolean',
            'publicada_em' => 'immutable_datetime',
            'abertura_em' => 'immutable_datetime',
            'encerramento_em' => 'immutable_datetime',
            'atualizada_no_pncp_em' => 'immutable_datetime',
        ];
    }
}
