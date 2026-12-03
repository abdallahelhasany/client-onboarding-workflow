<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('onboarding:remind-overdue')->dailyAt('08:00');
