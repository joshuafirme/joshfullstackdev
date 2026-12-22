<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('queue:prune-failed --hours=168')->daily()->withoutOverlapping();
Schedule::command('auth:clear-resets')->daily()->withoutOverlapping();
