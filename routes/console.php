<?php

use Illuminate\Support\Facades\Schedule;

// Catch any drift between items' running stock and their stock history.
Schedule::command('kada:stock-verify')->dailyAt('03:15');
