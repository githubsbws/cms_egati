<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Illuminate\Console\Command;

class PruneAuditLog extends Command
{
    protected $signature = 'audit:prune {--days= : Keep this many days (default: config audit.retention_days)}';

    protected $description = 'Delete audit log lines older than the retention period';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?: config('audit.retention_days', 365));
        $deleted = AuditLog::query()->olderThanDays($days)->delete();

        $this->info("Deleted {$deleted} audit log lines older than {$days} days.");

        return self::SUCCESS;
    }
}
