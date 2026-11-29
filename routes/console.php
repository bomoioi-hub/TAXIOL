<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('taxiol:dispatch')
    ->everyMinute()
    ->withoutOverlapping();
