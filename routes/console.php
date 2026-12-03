<?php

use Illuminate\Support\Facades\Schedule;

// Delete audit log lines older than the retention period (config/audit.php)
Schedule::command('audit:prune')->daily();
