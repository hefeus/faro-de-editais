<?php

namespace App\Integrations\Pncp\Data;

use App\Integrations\Pncp\InvalidPncpPayload;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;

final readonly class Contratacao
{
    public function __construct(
        public string $numeroControlePncp,
        public string $orgaoCnpj,
        public string $orgaoNome,
        public ?string $unidadeNome,
        public int $anoCompra,
        public int $sequencialCompra,
        public ?string $numeroCompra,
        public int $modalidadeId,
        public string $modalidadeNome,
        public int $situacaoId,
        public string $situacaoNome,
        public string $objeto,
        public ?string $informacaoComplementar,
        public ?string $valorEstimado,
        public bool $srp,
        public string $uf,
        public ?string $municipio,
        public ?string $codigoIbge,
        public ?string $linkSistemaOrigem,
        public CarbonImmutable $publicadaEm,
        public ?CarbonImmutable $aberturaEm,
        public ?CarbonImmutable $encerramentoEm,
        public ?CarbonImmutable $atualizadaNoPncpEm,
        public ?string $processo,
        public ?string $modoDisputaNome,
        public ?string $amparoLegalNome,
        public ?string $amparoLegalDescricao,
        public ?string $instrumentoConvocatorioNome,
        public ?string $plataformaNome,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     *
     * @throws InvalidPncpPayload
     */
    public static function fromArray(array $payload): self
    {
        $valorEstimado = Arr::get($payload, 'valorTotalEstimado');

        return new self(
            numeroControlePncp: self::requiredString($payload, 'numeroControlePNCP'),
            orgaoCnpj: self::requiredString($payload, 'orgaoEntidade.cnpj'),
            orgaoNome: self::requiredString($payload, 'orgaoEntidade.razaoSocial'),
            unidadeNome: self::optionalString($payload, 'unidadeOrgao.nomeUnidade'),
            anoCompra: (int) self::requiredString($payload, 'anoCompra'),
            sequencialCompra: (int) self::requiredString($payload, 'sequencialCompra'),
            numeroCompra: self::optionalString($payload, 'numeroCompra'),
            modalidadeId: (int) self::requiredString($payload, 'modalidadeId'),
            modalidadeNome: self::requiredString($payload, 'modalidadeNome'),
            situacaoId: (int) self::requiredString($payload, 'situacaoCompraId'),
            situacaoNome: self::requiredString($payload, 'situacaoCompraNome'),
            objeto: self::requiredString($payload, 'objetoCompra'),
            informacaoComplementar: self::optionalString($payload, 'informacaoComplementar'),
            valorEstimado: is_numeric($valorEstimado) ? number_format((float) $valorEstimado, 2, '.', '') : null,
            srp: (bool) Arr::get($payload, 'srp', false),
            uf: self::requiredString($payload, 'unidadeOrgao.ufSigla'),
            municipio: self::optionalString($payload, 'unidadeOrgao.municipioNome'),
            codigoIbge: self::optionalString($payload, 'unidadeOrgao.codigoIbge'),
            linkSistemaOrigem: self::optionalString($payload, 'linkSistemaOrigem'),
            publicadaEm: self::requiredDate($payload, 'dataPublicacaoPncp'),
            aberturaEm: self::optionalDate($payload, 'dataAberturaProposta'),
            encerramentoEm: self::optionalDate($payload, 'dataEncerramentoProposta'),
            atualizadaNoPncpEm: self::optionalDate($payload, 'dataAtualizacaoGlobal'),
            processo: self::optionalString($payload, 'processo'),
            modoDisputaNome: self::optionalString($payload, 'modoDisputaNome'),
            amparoLegalNome: self::optionalString($payload, 'amparoLegal.nome'),
            amparoLegalDescricao: self::optionalString($payload, 'amparoLegal.descricao'),
            instrumentoConvocatorioNome: self::optionalString($payload, 'tipoInstrumentoConvocatorioNome'),
            plataformaNome: self::optionalString($payload, 'usuarioNome'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabaseRow(): array
    {
        return [
            'numero_controle_pncp' => $this->numeroControlePncp,
            'orgao_cnpj' => $this->orgaoCnpj,
            'orgao_nome' => $this->orgaoNome,
            'unidade_nome' => $this->unidadeNome,
            'ano_compra' => $this->anoCompra,
            'sequencial_compra' => $this->sequencialCompra,
            'numero_compra' => $this->numeroCompra,
            'modalidade_id' => $this->modalidadeId,
            'modalidade_nome' => $this->modalidadeNome,
            'situacao_id' => $this->situacaoId,
            'situacao_nome' => $this->situacaoNome,
            'objeto' => $this->objeto,
            'informacao_complementar' => $this->informacaoComplementar,
            'valor_estimado' => $this->valorEstimado,
            'srp' => $this->srp,
            'uf' => $this->uf,
            'municipio' => $this->municipio,
            'codigo_ibge' => $this->codigoIbge,
            'link_sistema_origem' => $this->linkSistemaOrigem,
            'publicada_em' => $this->publicadaEm,
            'abertura_em' => $this->aberturaEm,
            'encerramento_em' => $this->encerramentoEm,
            'atualizada_no_pncp_em' => $this->atualizadaNoPncpEm,
            'processo' => $this->processo,
            'modo_disputa_nome' => $this->modoDisputaNome,
            'amparo_legal_nome' => $this->amparoLegalNome,
            'amparo_legal_descricao' => $this->amparoLegalDescricao,
            'instrumento_convocatorio_nome' => $this->instrumentoConvocatorioNome,
            'plataforma_nome' => $this->plataformaNome,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function requiredString(array $payload, string $key): string
    {
        return self::optionalString($payload, $key) ?? throw InvalidPncpPayload::missing($key);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function optionalString(array $payload, string $key): ?string
    {
        $value = Arr::get($payload, $key);

        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function requiredDate(array $payload, string $key): CarbonImmutable
    {
        return self::optionalDate($payload, $key) ?? throw InvalidPncpPayload::missing($key);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function optionalDate(array $payload, string $key): ?CarbonImmutable
    {
        $value = self::optionalString($payload, $key);

        if ($value === null) {
            return null;
        }

        return CarbonImmutable::parse($value, config()->string('pncp.timezone'))->utc();
    }
}
