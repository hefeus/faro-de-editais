<?php

namespace App\Actions\Alerts;

use App\Mail\DailyAlertDigest;
use App\Models\Alert;
use App\Models\Licitacao;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

final readonly class SendDailyAlertDigests
{
    public const int LOOKBACK_DAYS = 7;

    public const int MAX_ITEMS_IN_EMAIL = 30;

    /**
     * @return int The number of digests queued.
     */
    public function __invoke(): int
    {
        $queued = 0;

        Alert::query()
            ->where('ativo', true)
            ->whereHas('user', fn (Builder $query) => $query
                ->whereNotNull('email_verified_at')
                ->whereNull('suspended_at'))
            ->with('user')
            ->chunkById(100, function (Collection $alerts) use (&$queued): void {
                foreach ($alerts as $alert) {
                    $queued += $this->sendDigest($alert) ? 1 : 0;
                }
            });

        return $queued;
    }

    private function sendDigest(Alert $alert): bool
    {
        $now = CarbonImmutable::now();
        $novas = $this->undeliveredMatches($alert, $now);

        if ($novas->isEmpty()) {
            return false;
        }

        DB::transaction(function () use ($alert, $novas, $now): void {
            DB::table('alert_deliveries')->insertOrIgnore($novas->map(fn (Licitacao $licitacao): array => [
                'alert_id' => $alert->id,
                'licitacao_id' => $licitacao->id,
                'sent_at' => $now,
            ])->all());

            $alert->forceFill(['last_sent_at' => $now])->save();
        });

        Mail::to($alert->user)->queue(new DailyAlertDigest(
            alert: $alert,
            licitacoes: $novas->take(self::MAX_ITEMS_IN_EMAIL)->values(),
            total: $novas->count(),
        ));

        return true;
    }

    /**
     * New means synced after the alert existed (with one day of slack) and never sent to this alert.
     * created_at is the local sync time, so late PNCP publications and failed syncs are still caught.
     *
     * @return Collection<int, Licitacao>
     */
    private function undeliveredMatches(Alert $alert, CarbonImmutable $now): Collection
    {
        $desde = $alert->created_at->subDay()->max($now->subDays(self::LOOKBACK_DAYS));

        return Licitacao::query()
            ->matching($alert->filters())
            ->where('created_at', '>=', $desde)
            ->whereNotExists(fn (QueryBuilder $query) => $query
                ->selectRaw('1')
                ->from('alert_deliveries')
                ->whereColumn('alert_deliveries.licitacao_id', 'licitacoes.id')
                ->where('alert_deliveries.alert_id', $alert->id))
            ->orderByDesc('publicada_em')
            ->get();
    }
}
