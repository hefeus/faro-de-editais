<div align="center">

# Faro de Editais

**Licitações públicas do PNCP com busca de verdade, oportunidades salvas e alertas diários por e-mail.**

[![tests](https://github.com/hefeus/faro-de-editais/actions/workflows/tests.yml/badge.svg)](https://github.com/hefeus/faro-de-editais/actions/workflows/tests.yml)
[![deploy](https://github.com/hefeus/faro-de-editais/actions/workflows/deploy.yml/badge.svg)](https://github.com/hefeus/faro-de-editais/actions/workflows/deploy.yml)
![PHP 8.5](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![React 19](https://img.shields.io/badge/React-19-61DAFB?logo=react&logoColor=black)
![PostgreSQL 18](https://img.shields.io/badge/PostgreSQL-18-4169E1?logo=postgresql&logoColor=white)

[**Demo ao vivo →** faro.yurisouza.com.br](https://faro.yurisouza.com.br)

</div>

> **In English:** Faro de Editais syncs Brazil's national public procurement portal (PNCP) into PostgreSQL every 30 minutes, adds accent-insensitive full-text search on top of an API that has none, and e-mails each user a daily digest of new tenders matching their saved filters. Built with Laravel 13, Inertia + React 19 + TypeScript, PostgreSQL 18, Pest, and deployed with Docker Compose through GitHub Actions.

![Painel de licitações filtrado por "pavimentação", somente abertas](docs/screenshots/painel.png)

## O problema

O [PNCP](https://pncp.gov.br) (Portal Nacional de Contratações Públicas) concentra as licitações do país desde a Lei 14.133/2021, mas a API pública **não busca por texto**: só filtra por data, modalidade e página. Uma empresa que vende pavimentação precisa varrer milhares de publicações por dia para achar as poucas que interessam, e ainda não fica sabendo das novas.

O Faro de Editais resolve isso em três frentes:

- **Sincroniza** o PNCP no banco local a cada 30 minutos, respeitando o rate limit da API.
- **Busca** por palavra-chave com full-text search em português, sem se importar com acentos.
- **Avisa**: todo dia às 7h, cada alerta envia um e-mail só com as licitações novas que casam com os filtros.

## Funcionalidades

|                       |                                                                                                                                                                                                                                |
| --------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **Painel público**    | Busca por palavra-chave, UF, período de publicação, "somente abertas" e ordenação por publicação ou encerramento.                                                                                                              |
| **Detalhe do edital** | Dados do edital (processo, modo de disputa, amparo legal), itens com valores, documentos para download e o botão para participar na plataforma de origem. Os dados do PNCP chegam como _deferred prop_ e não atrasam a página. |
| **Salvas**            | O usuário logado marca licitações para acompanhar.                                                                                                                                                                             |
| **Alertas diários**   | Até 10 alertas por usuário. Sem novidade, sem e-mail; rodar o envio duas vezes não duplica nada.                                                                                                                               |
| **Conta**             | E-mail e senha, login com Google, 2FA (TOTP) e passkeys, via Fortify.                                                                                                                                                          |

<table>
  <tr>
    <td width="50%"><img src="docs/screenshots/detalhe.png" alt="Detalhe da licitação com dados do edital, itens e documentos"></td>
    <td width="50%"><img src="docs/screenshots/alertas.png" alt="Tela de alertas com o formulário de novo alerta"><br><br><img src="docs/screenshots/email.png" alt="E-mail do resumo diário" width="70%"></td>
  </tr>
  <tr>
    <td align="center"><sub>Detalhe: dados do edital, itens e documentos</sub></td>
    <td align="center"><sub>Alertas e o e-mail do resumo diário</sub></td>
  </tr>
</table>

## Arquitetura

```
                          ┌──────────────────── PNCP (API pública) ────────────────────┐
                          │  /contratacoes/publicacao          /orgaos/.../compras/... │
                          └──────────▲─────────────────────────────────▲───────────────┘
                                     │ modo lote: 1 req / 3 s,         │ modo interativo:
                                     │ espera o 429 passar             │ falha rápido, cache 6 h
 Scheduler (America/Sao_Paulo)       │                                 │
 ├─ */30 min  pncp:sync ──▶ SyncPncpPublications ──▶ PncpClient ◀── FetchCompraDetalhes
 │                               │ upsert por numero_controle_pncp          ▲
 │                               ▼                                          │ deferred prop
 │                        licitacoes (tsvector + GIN)                       │
 │                               │                                          │
 └─ 07:00     alerts:send-digests ──▶ SendDailyAlertDigests          Inertia (React)
                                 │  alert_deliveries (unique)        ├─ /                 painel
                                 ▼                                   ├─ /licitacoes/{id}  detalhe
                          DailyAlertDigest (fila) ──▶ Resend         ├─ /salvas
                                                                     └─ /alertas
```

### Decisões principais

| Decisão                                                                   | Por quê                                                                                                                                               |
| ------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------- |
| Sincronizar o PNCP no banco local, em vez de consultar ao vivo            | A API não busca por texto, e os alertas precisam saber o que já foi enviado.                                                                          |
| Full-text do PostgreSQL (`portuguese` + `unaccent`) com índice GIN        | "pavimentacao trator" encontra "Pavimentação ... tratores" sem Elasticsearch.                                                                         |
| Um único DTO `LicitacaoFilters` para o painel e os alertas                | O e-mail envia exatamente o que o usuário veria no painel com os mesmos filtros.                                                                      |
| `alert_deliveries` com `unique(alert_id, licitacao_id)`                   | O envio é idempotente: rodar duas vezes não duplica e-mails, e publicações atrasadas ou dias com falha no sync ainda entram no próximo resumo.        |
| `PncpClient` com modo lote e modo interativo                              | O PNCP responde 429 depois de uma rajada curta, sem `Retry-After`. O sync espaça as requisições; a tela de detalhe falha rápido e mostra um fallback. |
| Só pregão e concorrência, eletrônicos e presenciais (códigos 6, 4, 7 e 5) | Dispensa e inexigibilidade triplicam o volume e quase nunca aceitam novos fornecedores. A lista fica em `config/pncp.php`.                            |

## Organização do código

O backend segue alguns padrões explícitos. Cada pasta tem uma responsabilidade só:

```
app/
├── Actions/               Um caso de uso por classe, invocável (__invoke)
│   ├── Pncp/                SyncPncpPublications · FetchCompraDetalhes
│   ├── Alerts/              SendDailyAlertDigests
│   ├── Auth/                AuthenticateWithGoogle
│   └── Licitacoes/          GetAuthShowcase
├── Integrations/Pncp/     Gateway para a API externa
│   ├── PncpClient           HTTP, pacing, retry e os dois modos (lote / interativo)
│   └── Data/                DTOs final readonly que validam o payload na fronteira
├── Data/                  DTOs internos (LicitacaoFilters, GoogleIdentity…)
├── Enums/                 Uf · Periodo · Ordenacao · SyncRunStatus
├── Models/                Eloquent + query scopes (matching, search, abertas)
├── Http/
│   ├── Controllers/         Finos: validam, chamam a Action, devolvem Inertia
│   ├── Requests/            Form Requests que montam o DTO de filtros
│   └── Resources/           API Resources: o contrato com o front
├── Policies/              AlertPolicy: o usuário só mexe nos próprios alertas
├── Mail/                  DailyAlertDigest (HTML em tabelas, compatível com clientes de e-mail)
└── Console/Commands/      pncp:sync · alerts:send-digests

resources/js/
├── pages/                 Uma página Inertia por rota (licitacoes, salvas, alertas, auth, settings)
├── components/            Componentes de domínio + shadcn/ui
└── routes/ · actions/     Gerados pelo Wayfinder: rotas Laravel tipadas no TypeScript
```

| Padrão               | Onde                                 | O que resolve aqui                                                                                                     |
| -------------------- | ------------------------------------ | ---------------------------------------------------------------------------------------------------------------------- |
| **Action** (Command) | `app/Actions`                        | Cada caso de uso é testável isoladamente e reaproveitado pelo comando, pelo controller e pelo job.                     |
| **Gateway**          | `Integrations/Pncp/PncpClient`       | Isola o PNCP: rate limit, retries e formato do payload não vazam para o domínio.                                       |
| **DTO**              | `Integrations/Pncp/Data`, `app/Data` | Payload externo vira objeto tipado na fronteira; um campo ausente falha com `InvalidPncpPayload`, não no meio da view. |
| **Query Scope**      | `Licitacao::matching()`              | A mesma regra de filtro serve o painel e os alertas.                                                                   |
| **Policy**           | `AlertPolicy`                        | Autorização declarativa, verificada nos testes.                                                                        |

**Sem Repository e sem Service:** o Eloquent já é a camada de persistência, e as Actions fazem a orquestração.

## Modelo de dados

```
users ──┬──< alerts ──< alert_deliveries >── licitacoes
        │      palavra_chave, uf,              numero_controle_pncp (unique)
        │      somente_abertas, ativo          objeto, orgao, uf, municipio
        │                                      valor_estimado, encerramento_em
        └──< saved_licitacoes >────────────────  plataforma_nome, link_sistema_origem
                                               search_vector (tsvector, GIN)

sync_runs   status, window_start/end, fetched, skipped, error   ← auditoria de cada sync
```

## Qualidade

| Ferramenta                       | Situação                                                        |
| -------------------------------- | --------------------------------------------------------------- |
| **Pest**                         | 148 testes no PostgreSQL de verdade (o full-text depende dele). |
| **PHPStan** (Larastan)           | Nível 7, sem baseline.                                          |
| **Pint** + **Vite+ lint/format** | Estilo verificado no CI.                                        |
| **TypeScript**                   | `strict`, rotas tipadas pelo Wayfinder.                         |

As chamadas ao PNCP usam `Http::fake()` com **respostas reais** gravadas em `tests/Fixtures/pncp`, e `Http::preventStrayRequests()` faz qualquer chamada externa esquecida quebrar o teste.

## Como rodar

Requisitos: PHP 8.3+, Composer, Node 22+ e Docker.

```bash
docker compose up -d                 # PostgreSQL 18 (porta 54329) e Mailpit (8025)
composer setup                       # dependências, .env, APP_KEY, migrations e build
php artisan db:seed                  # usuário demo@faro-de-editais.test / senha "password"
php artisan pncp:sync                # importa ontem e hoje do PNCP (~3 min por causa do pacing)
composer dev                         # servidor, fila, logs e Vite
php artisan schedule:work            # em outro terminal: sync a cada 30 min e resumos às 7h
```

- Para disparar os resumos na hora: `php artisan alerts:send-digests`.
- Para ver os e-mails no Mailpit (http://localhost:8025), use `MAIL_MAILER=smtp` no `.env`.
- Login com Google: crie um OAuth Client "Aplicativo da Web" no Google Cloud Console com o redirect `http://localhost:8000/auth/google/callback` e preencha `GOOGLE_CLIENT_ID` e `GOOGLE_CLIENT_SECRET`.

```bash
./vendor/bin/pest                    # testes (banco radar_licitacoes_test)
./vendor/bin/phpstan analyse
./vendor/bin/pint --test
npm run check && npm run types:check
```

## Deploy

Uma VM com Docker Compose: Caddy (HTTPS automático), php-fpm, worker da fila, scheduler e PostgreSQL. Cada push na `main` com testes verdes gera as imagens no GitHub Actions, publica no GHCR e atualiza a VM por SSH, rodando as migrations.

O passo a passo (preparar a VM, secrets, DNS, backup) está em [`docs/deploy.md`](docs/deploy.md).

## Próximos passos

- Resumo do edital por IA (job assíncrono).
- Acompanhar mudanças em licitações antigas (endpoint `/contratacoes/atualizacao` do PNCP).
- Cobrir municípios pequenos que só publicam em diário oficial (ex.: [Querido Diário](https://queridodiario.ok.org.br)) até a obrigatoriedade do PNCP em 2027.
