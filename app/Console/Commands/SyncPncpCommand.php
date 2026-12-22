<?php

namespace App\Console\Commands;

use App\Actions\Pncp\SyncPncpPublications;
use App\Enums\SyncRunStatus;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('pncp:sync {--from= : Data inicial (Y-m-d), no fuso de Brasília} {--to= : Data final (Y-m-d), no fuso de Brasília}')]
#[Description('Importa do PNCP as contratações publicadas na janela informada')]
class SyncPncpCommand extends Command
{
    public function handle(SyncPncpPublications $sync): int
    {
        $timezone = config()->string('pncp.timezone');
        $today = CarbonImmutable::now($timezone)->startOfDay();

        $from = $this->dateOption('from', $timezone)
            ?? $today->subDays(config()->integer('pncp.sync_lookback_days'));
        $to = $this->dateOption('to', $timezone) ?? $today;

        $run = $sync($from, $to);

        $this->line(sprintf(
            'Janela %s a %s: %d importadas, %d ignoradas.',
            $from->toDateString(),
            $to->toDateString(),
            $run->fetched,
            $run->skipped,
        ));

        if ($run->status === SyncRunStatus::Failed) {
            $this->error("Falha no sync: {$run->error}");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function dateOption(string $name, string $timezone): ?CarbonImmutable
    {
        $value = $this->option($name);

        return is_string($value) && $value !== ''
            ? CarbonImmutable::createFromFormat('!Y-m-d', $value, $timezone) ?: null
            : null;
    }
}
