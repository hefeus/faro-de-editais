<?php

namespace App\Console\Commands;

use App\Actions\Alerts\SendDailyAlertDigests;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('alerts:send-digests')]
#[Description('Envia o resumo diário de cada alerta com licitações novas')]
class SendAlertDigestsCommand extends Command
{
    public function handle(SendDailyAlertDigests $send): int
    {
        $queued = $send();

        $this->line("{$queued} resumos enfileirados.");

        return self::SUCCESS;
    }
}
