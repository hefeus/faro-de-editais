<?php

namespace App\Integrations\Pncp;

use App\Integrations\Pncp\Data\Contratacao;
use App\Integrations\Pncp\Data\ContratacaoPage;
use App\Integrations\Pncp\Data\Documento;
use App\Integrations\Pncp\Data\Item;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Throwable;

class PncpClient
{
    private const int ITEMS_MAX_PAGES = 10;

    private const int BATCH_MAX_ATTEMPTS = 5;

    private const int INTERACTIVE_MAX_ATTEMPTS = 2;

    private const int RATE_LIMIT_BACKOFF_MS = 20_000;

    private bool $batch = false;

    private ?float $lastRequestAt = null;

    public static function maxItems(): int
    {
        return self::ITEMS_MAX_PAGES * config()->integer('pncp.page_size');
    }

    /**
     * Batch mode spaces out requests and waits out rate limits. Use it only outside the request cycle.
     */
    public function forBatch(): self
    {
        $client = clone $this;
        $client->batch = true;
        $client->lastRequestAt = null;

        return $client;
    }

    /**
     * @throws ConnectionException
     * @throws RequestException
     */
    public function publicacoes(CarbonInterface $from, CarbonInterface $to, int $modalidade, int $pagina): ContratacaoPage
    {
        $response = $this->request()->get('/api/consulta/v1/contratacoes/publicacao', [
            'dataInicial' => $from->format('Ymd'),
            'dataFinal' => $to->format('Ymd'),
            'codigoModalidadeContratacao' => $modalidade,
            'pagina' => $pagina,
            'tamanhoPagina' => config()->integer('pncp.page_size'),
        ]);

        if ($response->noContent()) {
            return ContratacaoPage::empty();
        }

        $contratacoes = [];
        $skipped = 0;

        foreach ((array) $response->json('data', []) as $payload) {
            try {
                $contratacoes[] = Contratacao::fromArray((array) $payload);
            } catch (InvalidPncpPayload $exception) {
                $skipped++;
                Log::warning('Skipped invalid PNCP contratação.', ['reason' => $exception->getMessage()]);
            }
        }

        return new ContratacaoPage($contratacoes, $skipped, (int) $response->json('totalPaginas', 0));
    }

    /**
     * @return list<Documento>
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function documentos(string $cnpj, int $ano, int $sequencial): array
    {
        $response = $this->request()->get("/api/pncp/v1/orgaos/{$cnpj}/compras/{$ano}/{$sequencial}/arquivos");

        if ($response->noContent()) {
            return [];
        }

        $documentos = [];

        foreach ((array) $response->json() as $payload) {
            $active = is_array($payload) && ($payload['statusAtivo'] ?? true) === true;
            $documento = $active ? Documento::fromArray($payload) : null;

            if ($documento !== null && $documento->url !== '') {
                $documentos[] = $documento;
            }
        }

        return $documentos;
    }

    /**
     * @return list<Item>
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function itens(string $cnpj, int $ano, int $sequencial): array
    {
        $pageSize = config()->integer('pncp.page_size');
        $itens = [];

        for ($pagina = 1; $pagina <= self::ITEMS_MAX_PAGES; $pagina++) {
            $response = $this->request()->get("/api/pncp/v1/orgaos/{$cnpj}/compras/{$ano}/{$sequencial}/itens", [
                'pagina' => $pagina,
                'tamanhoPagina' => $pageSize,
            ]);

            $page = $response->noContent() ? [] : (array) $response->json();

            foreach ($page as $payload) {
                $itens[] = Item::fromArray((array) $payload);
            }

            if (count($page) < $pageSize) {
                break;
            }
        }

        return $itens;
    }

    private function request(): PendingRequest
    {
        if ($this->batch) {
            $this->waitForRequestSlot();
        }

        return Http::baseUrl(config()->string('pncp.base_url'))
            ->acceptJson()
            ->withUserAgent(config()->string('pncp.user_agent'))
            ->connectTimeout(10)
            ->timeout(config()->integer('pncp.timeout'))
            ->retry(
                $this->batch ? self::BATCH_MAX_ATTEMPTS : self::INTERACTIVE_MAX_ATTEMPTS,
                fn (int $attempt, Throwable $exception): int => $this->backoffMilliseconds($attempt, $exception),
                fn (Throwable $exception): bool => $this->isTransient($exception),
            )
            ->throw();
    }

    private function waitForRequestSlot(): void
    {
        $interval = config()->integer('pncp.min_request_interval_ms');
        $now = hrtime(true) / 1_000_000;

        if ($this->lastRequestAt !== null) {
            $remaining = (int) ceil($interval - ($now - $this->lastRequestAt));

            if ($remaining > 0) {
                Sleep::for($remaining)->milliseconds();
            }
        }

        $this->lastRequestAt = hrtime(true) / 1_000_000;
    }

    private function backoffMilliseconds(int $attempt, Throwable $exception): int
    {
        $rateLimited = $exception instanceof RequestException && $exception->response->tooManyRequests();

        return $rateLimited
            ? self::RATE_LIMIT_BACKOFF_MS * $attempt
            : 500 * 2 ** ($attempt - 1);
    }

    private function isTransient(Throwable $exception): bool
    {
        if ($exception instanceof ConnectionException) {
            return true;
        }

        if (! $exception instanceof RequestException) {
            return false;
        }

        $response = $exception->response;

        return $response->serverError() || ($this->batch && $response->tooManyRequests());
    }
}
