<?php

use Illuminate\Support\Facades\Schedule;

// Scoring harian: Recency bertambah setiap hari walau pelanggan tidak bertransaksi (notebook §9)
Schedule::command('setia:score-all')
    ->dailyAt(config('setia.schedule.score_all_at'))
    ->timezone(config('setia.schedule.timezone'))
    ->withoutOverlapping();

Schedule::command('setia:prune-logs')->weekly();
