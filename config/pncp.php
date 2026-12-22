<?php

return [

    'base_url' => env('PNCP_BASE_URL', 'https://pncp.gov.br'),

    'user_agent' => env('PNCP_USER_AGENT', 'radar-licitacoes/1.0'),

    'timeout' => (int) env('PNCP_TIMEOUT', 30),

    // The consulta API rejects page sizes above 50 with HTTP 400.
    'page_size' => 50,

    // 6 Pregão Eletrônico, 4 Concorrência Eletrônica, 7 Pregão Presencial, 5 Concorrência Presencial.
    'modalidades' => [6, 4, 7, 5],

    // PNCP answers HTTP 429 after a short burst and sends no Retry-After header.
    'min_request_interval_ms' => (int) env('PNCP_MIN_REQUEST_INTERVAL_MS', 3000),

    'sync_lookback_days' => (int) env('PNCP_SYNC_LOOKBACK_DAYS', 1),

    // PNCP returns local Brasília times without an offset.
    'timezone' => 'America/Sao_Paulo',

    'details_cache_ttl' => (int) env('PNCP_DETAILS_CACHE_TTL', 6 * 60 * 60),

];
