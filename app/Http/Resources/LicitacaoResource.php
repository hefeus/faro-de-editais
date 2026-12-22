<?php

namespace App\Http\Resources;

use App\Models\Licitacao;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Licitacao
 */
class LicitacaoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'numero_controle_pncp' => $this->numero_controle_pncp,
            'objeto' => $this->objeto,
            'orgao_nome' => $this->orgao_nome,
            'unidade_nome' => $this->unidade_nome,
            'modalidade_nome' => $this->modalidade_nome,
            'situacao_nome' => $this->situacao_nome,
            'uf' => $this->uf,
            'municipio' => $this->municipio,
            'valor_estimado' => $this->valor_estimado === null ? null : (float) $this->valor_estimado,
            'srp' => $this->srp,
            'publicada_em' => $this->publicada_em->toIso8601String(),
            'abertura_em' => $this->abertura_em?->toIso8601String(),
            'encerramento_em' => $this->encerramento_em?->toIso8601String(),
            'aberta' => $this->isAberta(),
            'pncp_url' => $this->pncpUrl(),
            'salva' => (bool) ($this->salva ?? false),
        ];
    }
}
