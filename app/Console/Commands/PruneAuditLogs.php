<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Support\Params;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class PruneAuditLogs extends Command
{
    protected $signature = 'audit:prune {--days= : Override retention in days}';

    protected $description = 'Delete audit_logs older than the configured retention (general.audit.retention_days)';

    public function handle(): int
    {
        if (! Schema::hasTable('audit_logs')) {
            $this->info('audit_logs table not found, nothing to prune.');

            return self::SUCCESS;
        }

        $days = $this->option('days') !== null ? (int) $this->option('days') : Params::int('general.audit.retention_days', 365);
        if ($days <= 0) {
            $this->info('Retention disabled (0 days), nothing to prune.');

            return self::SUCCESS;
        }

        $cutoff = now()->subDays($days);
        $deleted = 0;
        do {
            $count = AuditLog::where('created_at', '<', $cutoff)->limit(1000)->delete();
            $deleted += $count;
        } while ($count > 0);

        $this->info("Pruned {$deleted} audit log(s) older than {$days} day(s).");

        return self::SUCCESS;
    }
}
