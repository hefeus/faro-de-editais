# Radar Licitações

Painel de licitações públicas sincronizado com o [PNCP](https://pncp.gov.br) (Portal Nacional de Contratações Públicas).
O usuário busca pregões e concorrências, salva oportunidades, consulta os documentos e itens do edital e recebe um resumo diário por e-mail com as novas licitações dos seus alertas.

**Stack:** Laravel 13 · Inertia v3 + React 19 + TypeScript · Tailwind + shadcn/ui · PostgreSQL 18 · Pest 5

## Funcionalidades

- **Painel público** com busca por palavra-chave, UF, período de publicação, "somente abertas" e ordenação.
- **Detalhe da licitação** com os documentos do edital (Edital, Termo de Referência...) e a tabela de itens, carregados do PNCP sob demanda.
- **Login com Google** (Socialite), além de e-mail e senha. Conta existente com o mesmo e-mail verificado é vinculada; quem tem 2FA ativo passa pelo desafio do código.
- **Salvas:** o usuário logado marca licitações para acompanhar.
- **Alertas diários:** às 7h de Brasília, um e-mail por alerta com as licitações novas que casam com os filtros. Sem novidade, sem e-mail.

## Arquitetura

```
 Scheduler (America/Sao_Paulo)
 ├─ */30 min  pncp:sync            → SyncPncpPublications ─► PncpClient (lote) ─► PNCP /contratacoes/publicacao
 │                                      upsert por numero_controle_pncp ─► licitacoes (tsvector + GIN)
 └─ 07:00     alerts:send-digests  → SendDailyAlertDigests ─► alert_deliveries ─► DailyAlertDigest (fila)

 Inertia (React)
 ├─ /                    licitações  ── LicitacaoFilters ──► scopes matching/search/abertas
 ├─ /licitacoes/{id}     detalhe     ── deferred prop ──► FetchCompraDetalhes ─► PncpClient (interativo, cache 6h)
 ├─ /salvas              salvas
 └─ /alertas             alertas     ── o mesmo LicitacaoFilters define o que o alerta envia
```

Decisões principais:

| Decisão                                                        | Por quê                                                                                                                                                                                |
| -------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Sincronizar o PNCP no banco local, em vez de consultar ao vivo | A API não busca por texto e os alertas precisam comparar com o que já foi enviado.                                                                                                     |
| Busca full-text do PostgreSQL (`portuguese` + `unaccent`)      | "pavimentacao trator" encontra "Pavimentação ... tratores" usando índice GIN.                                                                                                          |
| Um único `LicitacaoFilters` para o painel e os alertas         | O e-mail envia exatamente o que o usuário veria no painel com os mesmos filtros.                                                                                                       |
| `alert_deliveries` com `unique(alert_id, licitacao_id)`        | Rodar o resumo duas vezes não duplica e-mails. Usar o `created_at` local também pega publicações atrasadas e dias em que o sync falhou.                                                |
| `PncpClient` com modo lote e modo interativo                   | O PNCP responde 429 após uma rajada curta e não envia `Retry-After`. O sync espaça as requisições (3 s) e espera o limite passar. A tela de detalhe falha rápido e mostra um fallback. |
| Modalidades competitivas (6, 4, 7, 5)                          | Dispensa e Inexigibilidade triplicam o volume e quase nunca aceitam novos fornecedores. A lista fica em `config/pncp.php`.                                                             |

## Como rodar

Requisitos: PHP 8.3+, Composer, Node 22+ e Docker.

```bash
docker compose up -d                 # PostgreSQL 18 (porta 54329) e Mailpit (8025)
composer setup                       # dependências, .env, APP_KEY, migrations e build
php artisan db:seed                  # usuário demo@radar-licitacoes.test / senha "password"
php artisan pncp:sync                # importa ontem e hoje do PNCP (~3 min por causa do pacing)
composer dev                         # servidor e Vite
```

Em outros terminais, para os jobs:

```bash
php artisan schedule:work            # roda o sync a cada 30 min e os resumos às 7h
php artisan queue:work               # envia os e-mails da fila
php artisan alerts:send-digests      # dispara os resumos agora, sem esperar as 7h
```

Para o login com Google, crie um OAuth Client do tipo "Aplicativo da Web" no Google Cloud Console com o URI de redirecionamento `http://localhost:8000/auth/google/callback` e preencha `GOOGLE_CLIENT_ID` e `GOOGLE_CLIENT_SECRET` no `.env`.

Por padrão os e-mails vão para `storage/logs/laravel.log` (`MAIL_MAILER=log`). Para vê-los no Mailpit, use `MAIL_MAILER=smtp` e abra http://localhost:8025.

## Testes

```bash
./vendor/bin/pest                    # 94 testes rodando em PostgreSQL (banco radar_licitacoes_test)
./vendor/bin/phpstan analyse         # nível 7
./vendor/bin/pint --test
npm run check && npm run types:check
```

As chamadas ao PNCP são simuladas com `Http::fake()` a partir de respostas reais em `tests/Fixtures/pncp`, e `Http::preventStrayRequests()` bloqueia qualquer chamada externa nos testes.

## Próximos passos

- Resumo do edital por IA (job assíncrono `SummarizeEdital`).
- Acompanhar mudanças de situação de licitações antigas (endpoint `/contratacoes/atualizacao`).
- Traduzir os textos padrão do Laravel (e-mails de verificação e reset) para pt-BR.
