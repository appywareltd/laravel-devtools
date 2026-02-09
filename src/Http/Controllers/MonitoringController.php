<?php

namespace Appywareltd\Devtools\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class MonitoringController extends Controller
{
    public function health(): JsonResponse
    {
        $checks = [
            'status' => 'ok',
            'timestamp' => now()->toIso8601String(),
            'checks' => [],
        ];

        // Database check
        try {
            DB::connection()->getPdo();
            $checks['checks']['database'] = [
                'status' => 'ok',
                'connection' => DB::connection()->getDriverName(),
            ];
        } catch (\Exception $e) {
            $checks['status'] = 'error';
            $checks['checks']['database'] = [
                'status' => 'error',
                'message' => $e->getMessage(),
            ];
        }

        // Storage check
        try {
            $testFile = storage_path('app/.health-check');
            file_put_contents($testFile, 'ok');
            unlink($testFile);
            $checks['checks']['storage'] = ['status' => 'ok'];
        } catch (\Exception $e) {
            $checks['status'] = 'error';
            $checks['checks']['storage'] = [
                'status' => 'error',
                'message' => $e->getMessage(),
            ];
        }

        // Cache check
        try {
            cache()->put('health-check', 'ok', 10);
            cache()->forget('health-check');
            $checks['checks']['cache'] = ['status' => 'ok'];
        } catch (\Exception $e) {
            $checks['status'] = 'warning';
            $checks['checks']['cache'] = [
                'status' => 'warning',
                'message' => $e->getMessage(),
            ];
        }

        $statusCode = $checks['status'] === 'ok' ? 200 : 503;

        return response()->json($checks, $statusCode);
    }

    public function metrics(): JsonResponse
    {
        return response()->json([
            'timestamp' => now()->toIso8601String(),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'memory' => [
                'usage' => memory_get_usage(true),
                'peak' => memory_get_peak_usage(true),
                'limit' => ini_get('memory_limit'),
            ],
            'opcache' => function_exists('opcache_get_status') ? opcache_get_status(false) : null,
        ]);
    }

    public function errors(Request $request): JsonResponse
    {
        try {
            $logFile = storage_path('logs/laravel.log');
            $lines = min((int) $request->get('lines', 50), 200);

            if (!file_exists($logFile)) {
                return response()->json(['errors' => [], 'message' => 'No log file found']);
            }

            $content = file_get_contents($logFile);

            // Extract error entries (simplified parsing)
            preg_match_all('/\[\d{4}-\d{2}-\d{2}[^\]]+\]\s+\w+\.(ERROR|CRITICAL|ALERT|EMERGENCY):[^\[]+/', $content, $matches);

            $errors = array_slice($matches[0] ?? [], -$lines);

            return response()->json([
                'errors' => array_reverse($errors),
                'count' => count($errors),
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}