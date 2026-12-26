<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('app:process-overdue-billings')->daily();