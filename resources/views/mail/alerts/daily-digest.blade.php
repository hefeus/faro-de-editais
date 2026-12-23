@php
    $brand = '#1f3d2b';
    $ink = '#0f172a';
    $muted = '#64748b';
    $line = '#e2e8f0';
    $font = "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif";
    $timezone = config('pncp.timezone');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $titulo }}</title>
    <style>
        @media only screen and (max-width: 480px) {
            .outer { padding: 12px 6px !important; }
            .gutter { padding-left: 16px !important; padding-right: 16px !important; }
            .card-body { padding: 16px !important; }
            .meta-col { display: block !important; width: 100% !important; padding: 0 0 10px !important; }
        }
    </style>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9;">
    <div style="display:none; max-height:0; overflow:hidden; mso-hide:all;">{{ $titulo }} · {{ $descricaoFiltros }}</div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f1f5f9">
        <tr>
            <td class="outer" align="center" style="padding:24px 12px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%; max-width:600px;">
                    <tr>
                        <td class="gutter" bgcolor="{{ $brand }}" style="padding:20px 28px; border-radius:12px 12px 0 0; font-family:{!! $font !!}; font-size:18px; font-weight:bold; color:#ffffff;">
                            Faro <span style="color:#e9b949;">de Editais</span>
                        </td>
                    </tr>

                    <tr>
                        <td class="gutter" bgcolor="#ffffff" style="padding:28px 28px 8px; font-family:{!! $font !!};">
                            <h1 style="margin:0 0 8px; font-size:22px; line-height:28px; color:{{ $ink }};">{{ $titulo }}</h1>
                            <p style="margin:0; font-size:14px; line-height:20px; color:{{ $muted }};">{{ $descricaoFiltros }}</p>
                        </td>
                    </tr>

                    @foreach ($licitacoes as $licitacao)
                        @php
                            $aberta = $licitacao->isAberta();
                            $local = $licitacao->municipio ? "{$licitacao->municipio}/{$licitacao->uf}" : $licitacao->uf;
                            $valor = $licitacao->valor_estimado === null
                                ? __('Not informed')
                                : 'R$ '.number_format((float) $licitacao->valor_estimado, 2, ',', '.');
                            $encerramentoLocal = $licitacao->encerramento_em?->timezone($timezone);
                            $encerramento = $encerramentoLocal === null
                                ? __('Not informed')
                                : __(':date at :time', ['date' => $encerramentoLocal->format('d/m/Y'), 'time' => $encerramentoLocal->format('H:i')]);
                        @endphp
                        <tr>
                            <td class="gutter" bgcolor="#ffffff" style="padding:12px 28px;">
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid {{ $line }}; border-radius:10px;">
                                    <tr>
                                        <td class="card-body" style="padding:18px 20px; font-family:{!! $font !!};">
                                            <p style="margin:0 0 10px; font-size:12px; line-height:16px; color:{{ $muted }};">
                                                <span style="display:inline-block; padding:2px 8px; border-radius:999px; font-weight:bold; {{ $aberta ? 'background-color:#e3eee6; color:#1f3d2b;' : 'background-color:#f1f5f9; color:#475569;' }}">{{ $aberta ? __('Open') : __('Closed') }}</span>
                                                &nbsp;{{ $licitacao->modalidade_nome }}
                                            </p>
                                            <a href="{{ route('licitacoes.show', $licitacao) }}" style="font-size:16px; line-height:22px; font-weight:bold; color:{{ $ink }}; text-decoration:none;">{{ Str::limit($licitacao->objeto, 180) }}</a>
                                            <p style="margin:6px 0 14px; font-size:13px; line-height:18px; color:{{ $muted }};">{{ $licitacao->orgao_nome }}</p>

                                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:13px; line-height:18px;">
                                                <tr>
                                                    <td class="meta-col" width="33%" valign="top" style="padding-right:8px; color:{{ $muted }};">{{ __('Location') }}<br><span style="color:{{ $ink }}; font-weight:bold;">{{ $local }}</span></td>
                                                    <td class="meta-col" width="34%" valign="top" style="padding-right:8px; color:{{ $muted }};">{{ __('Estimated value') }}<br><span style="color:{{ $ink }}; font-weight:bold;">{{ $valor }}</span></td>
                                                    <td class="meta-col" width="33%" valign="top" style="color:{{ $muted }};">{{ __('Closing') }}<br><span style="color:{{ $ink }}; font-weight:bold;">{{ $encerramento }}</span></td>
                                                </tr>
                                            </table>

                                            <p style="margin:14px 0 0; font-size:13px;">
                                                <a href="{{ route('licitacoes.show', $licitacao) }}" style="color:{{ $brand }}; font-weight:bold; text-decoration:none;">{{ __('View details and notice') }} &rarr;</a>
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    @endforeach

                    <tr>
                        <td class="gutter" bgcolor="#ffffff" align="center" style="padding:20px 28px 32px; font-family:{!! $font !!};">
                            @if ($restantes > 0)
                                <p style="margin:0 0 16px; font-size:14px; color:{{ $muted }};">{{ trans_choice('And :count more tender on the dashboard.|And :count more tenders on the dashboard.', $restantes) }}</p>
                            @endif
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td bgcolor="{{ $brand }}" style="border-radius:8px;">
                                        <a href="{{ $painelUrl }}" style="display:inline-block; padding:12px 24px; font-size:15px; font-weight:bold; color:#ffffff; text-decoration:none;">{{ __('View all on the dashboard') }}</a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td class="gutter" style="padding:20px 28px; border-radius:0 0 12px 12px; font-family:{!! $font !!}; font-size:12px; line-height:18px; color:{{ $muted }}; text-align:center;">
                            {{ __('You receive this email because you created an alert on :app.', ['app' => config('app.name')]) }}<br>
                            <a href="{{ $alertasUrl }}" style="color:{{ $brand }};">{{ __('Manage alerts') }}</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
