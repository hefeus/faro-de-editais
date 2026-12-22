<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('pncp:sync')
    ->everyThirtyMinutes()
    ->withoutOverlapping(expiresAt: 60)
    ->onOneServer();
