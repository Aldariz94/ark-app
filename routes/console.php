<?php

use Illuminate\Support\Facades\Schedule;

// Retención de la auditoría (se ejecuta con una tarea programada: `php artisan schedule:run` cada minuto).
Schedule::command('ark:auditoria-purgar')->dailyAt('03:30');
