{{ $titulo }}
{{ $descricaoFiltros }}

@foreach ($licitacoes as $licitacao)
- [{{ $licitacao->isAberta() ? 'Aberta' : 'Encerrada' }}] {{ Str::limit($licitacao->objeto, 180) }}
  {{ $licitacao->orgao_nome }} · {{ $licitacao->municipio ? "{$licitacao->municipio}/{$licitacao->uf}" : $licitacao->uf }}
  {{ route('licitacoes.show', $licitacao) }}

@endforeach
@if ($restantes > 0)
E mais {{ $restantes }} no painel.
@endif
Ver todas: {{ $painelUrl }}

Gerenciar alertas: {{ $alertasUrl }}
