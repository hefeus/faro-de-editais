<?php

namespace App\Actions\Admin;

use App\Data\Admin\AdminMetrics;
use App\Data\Admin\AlertMetrics;
use App\Data\Admin\FailedJobSummary;
use App\Data\Admin\QueueMetrics;
use App\Data\Admin\SyncMetrics;
use App\Data\Admin\UserMetrics;
use App\Enums\SyncRunStatus;
use App\Mail\DailyAlertDigest;
use App\Models\Alert;
use App\Models\SyncRun;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final readonly class GetAdminMetrics
{
    public const int SIGNUP_CHART_DAYS = 30;

    public const int RECENT_FAILED_JOBS = 10;

    private const string TIMEZONE = 'America/Sao_Paulo';

    public function __invoke(): AdminMetrics
    {
        $now = CarbonImmutable::now();

        return new AdminMetrics(
            usuarios: $this->users($now),
            sync: $this->sync($now),
            alertas: $this->alerts($now),
            filas: $this->queues(),
        );
    }

    private function users(CarbonImmutable $now): UserMetrics
    {
        $counts = User::query()
            ->toBase()
            ->selectRaw('count(*) as total')
            ->selectRaw('count(*) filter (where created_at >= ?) as novos_7d', [$now->subDays(7)])
            ->selectRaw('count(email_verified_at) as verificados')
            ->selectRaw('count(suspended_at) as suspensos')
            ->selectRaw('count(*) filter (where last_seen_at >= ?) as ativos_7d', [$now->subDays(7)])
            ->selectRaw('count(*) filter (where last_seen_at >= ?) as ativos_30d', [$now->subDays(30)])
            ->first();

        return new UserMetrics(
            total: (int) $counts?->total,
            novos7d: (int) $counts?->novos_7d,
            verificados: (int) $counts?->verificados,
            suspensos: (int) $counts?->suspensos,
            ativos7d: (int) $counts?->ativos_7d,
            ativos30d: (int) $counts?->ativos_30d,
            cadastrosPorDia: $this->signupsPerDay($now),
        );
    }

    /**
     * @return list<array{data: string, total: int}>
     */
    private function signupsPerDay(CarbonImmutable $now): array
    {
        $today = $now->setTimezone(self::TIMEZONE)->startOfDay();
        $firstDay = $today->subDays(self::SIGNUP_CHART_DAYS - 1);

        $perDay = User::query()
            ->where('created_at', '>=', $firstDay)
            ->pluck('created_at')
            ->countBy(fn (CarbonImmutable $createdAt): string => $createdAt->setTimezone(self::TIMEZONE)->toDateString());

        return array_map(function (int $offset) use ($firstDay, $perDay): array {
            $day = $firstDay->addDays($offset)->toDateString();

            return ['data' => $day, 'total' => (int) $perDay->get($day, 0)];
        }, range(0, self::SIGNUP_CHART_DAYS - 1));
    }

    private function sync(CarbonImmutable $now): SyncMetrics
    {
        $last = SyncRun::query()->latest('started_at')->first();

        $averageSeconds = SyncRun::query()
            ->where('status', SyncRunStatus::Succeeded)
            ->where('started_at', '>=', $now->subDays(7))
            ->avg(DB::raw('extract(epoch from finished_at - started_at)'));

        return new SyncMetrics(
            ultimoStatus: $last?->status->value,
            ultimoInicio: $last?->started_at->toIso8601String(),
            ultimoErro: $last?->error,
            ultimoSucesso: SyncRun::lastSucceededAt()?->toIso8601String(),
            importadas24h: (int) SyncRun::query()->where('started_at', '>=', $now->subDay())->sum('fetched'),
            falhas7d: SyncRun::query()
                ->where('status', SyncRunStatus::Failed)
                ->where('started_at', '>=', $now->subDays(7))
                ->count(),
            duracaoMediaSegundos: $averageSeconds === null ? null : (int) round((float) $averageSeconds),
        );
    }

    private function alerts(CarbonImmutable $now): AlertMetrics
    {
        return new AlertMetrics(
            ativos: Alert::query()->where('ativo', true)->count(),
            digestsEnfileirados24h: Alert::query()->where('last_sent_at', '>=', $now->subDay())->count(),
            emailsComFalha24h: $this->failedJobs()
                ->where('failed_at', '>=', $now->subDay())
                ->where('payload', 'like', '%'.class_basename(DailyAlertDigest::class).'%')
                ->count(),
        );
    }

    private function queues(): QueueMetrics
    {
        return new QueueMetrics(
            pendentes: DB::table(config()->string('queue.connections.database.table'))->count(),
            falhos: $this->failedJobs()->count(),
            falhasRecentes: array_values($this->failedJobs()
                ->latest('failed_at')
                ->limit(self::RECENT_FAILED_JOBS)
                ->get(['uuid', 'queue', 'payload', 'exception', 'failed_at'])
                ->map(FailedJobSummary::fromRow(...))
                ->all()),
        );
    }

    private function failedJobs(): Builder
    {
        return DB::table(config()->string('queue.failed.table'));
    }
}
