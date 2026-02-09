<?php

namespace Appywareltd\Devtools\Listeners;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Cache;

class QueryListener
{
    protected static bool $listening = false;

    public function handle(QueryExecuted $event): void
    {
        // Reentrancy guard - prevent infinite loops
        if (static::$listening) {
            return;
        }

        $sql = strtoupper(trim($event->sql));

        // Only track modifying queries
        if (!preg_match('/^(INSERT|UPDATE|DELETE)\s/', $sql)) {
            return;
        }

        // Extract table name
        $table = $this->extractTableName($event->sql);

        // Skip excluded tables (with hardcoded fallback if config not loaded)
        $excludeTables = config('devtools.exclude_tables') ?: [
            'sessions',
            'cache',
            'cache_locks',
            'jobs',
            'failed_jobs',
            'personal_access_tokens',
            'migrations',
        ];

        // Check exact match or prefix match for cache tables
        if (in_array($table, $excludeTables) || str_starts_with($table ?? '', 'cache')) {
            return;
        }

        static::$listening = true;

        try {
            $changes = Cache::get('devtools_data_changes', []);

            $changes[] = [
                'id' => substr(md5(uniqid('', true)), 0, 8),
                'timestamp' => now()->format('Y-m-d H:i:s.v'),
                'type' => explode(' ', trim($event->sql))[0],
                'table' => $table,
                'query' => $event->sql,
                'bindings' => $event->bindings,
                'time_ms' => round($event->time, 2),
            ];

            // Keep last 100 changes
            if (count($changes) > 100) {
                $changes = array_slice($changes, -100);
            }

            Cache::put('devtools_data_changes', $changes, now()->addHours(1));
        } finally {
            static::$listening = false;
        }
    }

    protected function extractTableName(string $sql): ?string
    {
        if (preg_match('/^INSERT\s+INTO\s+[`"]?(\w+)/i', $sql, $m)) {
            return $m[1];
        }
        if (preg_match('/^UPDATE\s+[`"]?(\w+)/i', $sql, $m)) {
            return $m[1];
        }
        if (preg_match('/^DELETE\s+FROM\s+[`"]?(\w+)/i', $sql, $m)) {
            return $m[1];
        }
        return null;
    }

    public static function getChanges(): array
    {
        return Cache::get('devtools_data_changes', []);
    }

    public static function clearChanges(): void
    {
        Cache::forget('devtools_data_changes');
    }
}