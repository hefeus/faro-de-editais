<x-mail::message>
# Novas licitações para o seu alerta

**Filtros:** {{ $alert->palavra_chave ? '"'.$alert->palavra_chave.'"' : 'qualquer objeto' }} · {{ $alert->uf?->value ?? 'todos os estados' }}{{ $alert->somente_abertas ? ' · somente abertas' : '' }}

@foreach ($licitacoes as $licitacao)
<x-mail::panel>
**[{{ $licitacao->objeto }}]({{ route('licitacoes.show', $licitacao) }})**

{{ $licitacao->orgao_nome }} · {{ $licitacao->municipio ? $licitacao->municipio.' / ' : '' }}{{ $licitacao->uf }}

Valor estimado: {{ $licitacao->valor_estimado === null ? 'não informado' : 'R$ '.number_format((float) $licitacao->valor_estimado, 2, ',', '.') }} · Encerramento: {{ $licitacao->encerramento_em?->timezone(config('pncp.timezone'))->format('d/m/Y H:i') ?? 'não informado' }}
</x-mail::panel>
@endforeach

@if ($restantes > 0)
E mais {{ $restantes }} {{ $restantes === 1 ? 'licitação' : 'licitações' }} no painel.
@endif

<x-mail::button :url="$painelUrl">
Ver todas no painel
</x-mail::button>

Você recebe este e-mail porque criou um alerta no {{ config('app.name') }}. [Gerenciar alertas]({{ $alertasUrl }})
</x-mail::message>
