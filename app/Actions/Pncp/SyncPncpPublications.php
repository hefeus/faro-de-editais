<?php

namespace App\Actions\Pncp;

use App\Enums\SyncRunStatus;
use App\Integrations\Pncp\Data\Contratacao;
use App\Integrations\Pncp\PncpClient;
use App\Models\Licitacao;
use App\Models\SyncRun;
use Carbon\CarbonImmutable;
use Throwable;

final class SyncPncpPublications
{
    private const array IMMUTABLE_COLUMNS = ['numero_controle_pncp'];

    private readonly PncpClient $pncp;

    public function __construct(PncpClient $pncp)
    {
        $this->pncp = $pncp->forBatch();
    }

    public function __invoke(CarbonImmutable $from, CarbonImmutable $to): SyncRun
    {
        $run = SyncRun::create([
            'status' => SyncRunStatus::Running,
            'window_start' => $from,
            'window_end' => $to,
            'started_at' => now(),
        ]);

        try {
            foreach (config()->array('pncp.modalidades') as $modalidade) {
                $this->syncModalidade($run, $from, $to, (int) $modalidade);
            }
        } catch (Throwable $exception) {
            report($exception);

            $run->update([
                'status' => SyncRunStatus::Failed,
                'error' => $exception->getMessage(),
                'finished_at' => now(),
            ]);

            return $run;
        }

        $run->update([
            'status' => SyncRunStatus::Succeeded,
            'finished_at' => now(),
        ]);

        return $run;
    }

    private function syncModalidade(SyncRun $run, CarbonImmutable $from, CarbonImmutable $to, int $modalidade): void
    {
        $pagina = 1;

        do {
            $page = $this->pncp->publicacoes($from, $to, $modalidade, $pagina);

            $this->upsert($page->contratacoes);

            $run->fetched += count($page->contratacoes);
            $run->skipped += $page->skipped;
            $run->save();

            $pagina++;
        } while ($pagina <= $page->totalPaginas);
    }

    /**
     * @param  list<Contratacao>  $contratacoes
     */
    private function upsert(array $contratacoes): void
    {
        if ($contratacoes === []) {
            return;
        }

        // PostgreSQL rejects an upsert that touches the same key twice in one statement.
        $rows = collect($contratacoes)
            ->keyBy(fn (Contratacao $contratacao): string => $contratacao->numeroControlePncp)
            ->map(fn (Contratacao $contratacao): array => $contratacao->toDatabaseRow())
            ->values()
            ->all();

        $updateColumns = array_values(array_diff(array_keys($rows[0]), self::IMMUTABLE_COLUMNS));

        Licitacao::query()->upsert($rows, ['numero_controle_pncp'], $updateColumns);
    }
}
