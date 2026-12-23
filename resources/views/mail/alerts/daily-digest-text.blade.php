{!! $titulo !!}
{!! $descricaoFiltros !!}

@foreach ($licitacoes as $licitacao)
- [{!! $licitacao->isAberta() ? __('Open') : __('Closed') !!}] {!! Str::limit($licitacao->objeto, 180) !!}
  {!! $licitacao->orgao_nome !!} · {!! $licitacao->municipio ? "{$licitacao->municipio}/{$licitacao->uf}" : $licitacao->uf !!}
  {!! route('licitacoes.show', $licitacao) !!}

@endforeach
@if ($restantes > 0)
{!! trans_choice('And :count more tender on the dashboard.|And :count more tenders on the dashboard.', $restantes) !!}
@endif
{!! __('View all') !!}: {!! $painelUrl !!}

{!! __('Manage alerts') !!}: {!! $alertasUrl !!}
