<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\LicitacaoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Table('licitacoes')]
#[Hidden(['search_vector'])]
#[Fillable([
    'numero_controle_pncp', 'orgao_cnpj', 'orgao_nome', 'unidade_nome', 'ano_compra', 'sequencial_compra',
    'numero_compra', 'modalidade_id', 'modalidade_nome', 'situacao_id', 'situacao_nome', 'objeto',
    'informacao_complementar', 'valor_estimado', 'srp', 'uf', 'municipio', 'codigo_ibge', 'link_sistema_origem',
    'publicada_em', 'abertura_em', 'encerramento_em', 'atualizada_no_pncp_em',
])]
class Licitacao extends Model
{
    /** @use HasFactory<LicitacaoFactory> */
    use HasFactory;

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
