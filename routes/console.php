<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('pncp:sync')
    ->everyThirtyMinutes()
    ->withoutOverlapping(expiresAt: 60)
    ->onOneServer();

Schedule::command('alerts:send-digests')
    ->dailyAt('07:00')
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping()
    ->onOneServer();
