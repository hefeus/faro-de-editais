<?php

use App\Actions\Admin\GetAdminMetrics;
use App\Data\Admin\AdminMetrics;
use App\Enums\SyncRunStatus;
use App\Models\Alert;
use App\Models\SyncRun;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->travelTo(now()->setTime(15, 0));
});

function metrics(): AdminMetrics
{
    return app(GetAdminMetrics::class)();
}

function failJob(string $displayName, string $failedAt): void
{
    DB::table('failed_jobs')->insert([
        'uuid' => (string) Str::uuid(),
        'connection' => 'database',
        'queue' => 'default',
        'payload' => json_encode(['displayName' => $displayName]),
        'exception' => "RuntimeException: SMTP down\n#0 stack",
        'failed_at' => $failedAt,
    ]);
}

it('counts users by state and activity', function () {
    User::factory()->create(['created_at' => now()->subDays(20), 'last_seen_at' => now()->subDays(10)]);
    User::factory()->unverified()->create(['last_seen_at' => now()->subDay()]);
    User::factory()->suspended()->create(['created_at' => now()->subDays(40)]);

    $usuarios = metrics()->usuarios;

    expect($usuarios->total)->toBe(3)
        ->and($usuarios->novos7d)->toBe(1)
        ->and($usuarios->verificados)->toBe(2)
        ->and($usuarios->suspensos)->toBe(1)
        ->and($usuarios->ativos7d)->toBe(1)
        ->and($usuarios->ativos30d)->toBe(2);
});

it('groups signups per day in Brasília time, with empty days', function () {
    User::factory()->create(['created_at' => now()->setTime(2, 0)]);
    User::factory()->count(2)->create(['created_at' => now()->subDay()]);

    $dias = metrics()->usuarios->cadastrosPorDia;
    $ultimos = array_slice($dias, -2);

    expect($dias)->toHaveCount(GetAdminMetrics::SIGNUP_CHART_DAYS)
        ->and($ultimos[1])->toBe(['data' => now()->toDateString(), 'total' => 0])
        ->and($ultimos[0])->toBe(['data' => now()->subDay()->toDateString(), 'total' => 3]);
});

it('summarizes the PNCP sync', function () {
    SyncRun::create([
        'status' => SyncRunStatus::Succeeded,
        'window_start' => now()->toDateString(),
        'window_end' => now()->toDateString(),
        'fetched' => 100,
        'started_at' => now()->subHours(2),
        'finished_at' => now()->subHours(2)->addSeconds(90),
    ]);
    SyncRun::create([
        'status' => SyncRunStatus::Failed,
        'window_start' => now()->toDateString(),
        'window_end' => now()->toDateString(),
        'fetched' => 5,
        'error' => 'HTTP 429',
        'started_at' => now()->subHour(),
        'finished_at' => now()->subHour()->addSeconds(10),
    ]);

    $sync = metrics()->sync;

    expect($sync->ultimoStatus)->toBe('failed')
        ->and($sync->ultimoErro)->toBe('HTTP 429')
        ->and($sync->ultimoSucesso)->toBe(now()->subHours(2)->addSeconds(90)->toIso8601String())
        ->and($sync->importadas24h)->toBe(105)
        ->and($sync->falhas7d)->toBe(1)
        ->and($sync->duracaoMediaSegundos)->toBe(90);
});

it('handles an empty sync history', function () {
    $sync = metrics()->sync;

    expect($sync->ultimoStatus)->toBeNull()
        ->and($sync->duracaoMediaSegundos)->toBeNull()
        ->and($sync->importadas24h)->toBe(0);
});

it('counts queued digests and failed digest e-mails', function () {
    Alert::factory()->create(['last_sent_at' => now()->subHours(3)]);
    Alert::factory()->create(['last_sent_at' => now()->subDays(2)]);
    Alert::factory()->create(['ativo' => false]);
    failJob('App\\Mail\\DailyAlertDigest', now()->subHour()->toDateTimeString());
    failJob('App\\Mail\\DailyAlertDigest', now()->subDays(2)->toDateTimeString());
    failJob('App\\Jobs\\OutroJob', now()->subHour()->toDateTimeString());

    $metrics = metrics();

    expect($metrics->alertas->ativos)->toBe(2)
        ->and($metrics->alertas->digestsEnfileirados24h)->toBe(1)
        ->and($metrics->alertas->emailsComFalha24h)->toBe(1)
        ->and($metrics->filas->falhos)->toBe(3)
        ->and($metrics->filas->falhasRecentes)->toHaveCount(3)
        ->and($metrics->filas->falhasRecentes[0]->erro)->toBe('RuntimeException: SMTP down');
});
