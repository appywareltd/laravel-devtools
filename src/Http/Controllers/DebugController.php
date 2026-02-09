<?php

namespace Appywareltd\Devtools\Http\Controllers;

use Appywareltd\Devtools\Listeners\QueryListener;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class DebugController extends Controller
{
    // ==========================================
    // Database Management
    // ==========================================

    public function tables(): JsonResponse
    {
        try {
            $connection = DB::connection()->getDriverName();
            $tables = [];

            if ($connection === 'sqlite') {
                $result = DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name");
                $tables = array_map(fn($t) => $t->name, $result);
            } elseif ($connection === 'mysql') {
                $result = DB::select('SHOW TABLES');
                $key = 'Tables_in_' . DB::connection()->getDatabaseName();
                $tables = array_map(fn($t) => $t->$key, $result);
            } elseif ($connection === 'pgsql') {
                $result = DB::select("SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename");
                $tables = array_map(fn($t) => $t->tablename, $result);
            }

            return response()->json([
                'tables' => $tables,
                'connection' => $connection,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'tables' => [],
            ]);
        }
    }

    public function tableSchema(string $table): JsonResponse
    {
        try {
            $columns = DB::getSchemaBuilder()->getColumns($table);

            return response()->json([
                'table' => $table,
                'columns' => $columns,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function tableData(Request $request, string $table): JsonResponse
    {
        try {
            $page = (int) $request->get('page', 1);
            $perPage = min((int) $request->get('per_page', 50), 100);
            $orderBy = $request->get('order_by', 'id');
            $orderDir = $request->get('order_dir', 'desc') === 'asc' ? 'asc' : 'desc';

            if (!DB::getSchemaBuilder()->hasTable($table)) {
                return response()->json([
                    'error' => "Table '{$table}' not found",
                ], 404);
            }

            $columns = DB::getSchemaBuilder()->getColumnListing($table);
            if (!in_array($orderBy, $columns)) {
                $orderBy = $columns[0] ?? 'id';
            }

            $total = DB::table($table)->count();
            $data = DB::table($table)
                ->orderBy($orderBy, $orderDir)
                ->offset(($page - 1) * $perPage)
                ->limit($perPage)
                ->get();

            return response()->json([
                'table' => $table,
                'data' => $data,
                'columns' => $columns,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'last_page' => ceil($total / $perPage),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getRow(string $table, int $id): JsonResponse
    {
        try {
            if (!DB::getSchemaBuilder()->hasTable($table)) {
                return response()->json(['error' => "Table '{$table}' not found"], 404);
            }

            $row = DB::table($table)->where('id', $id)->first();

            if (!$row) {
                return response()->json(['error' => 'Row not found'], 404);
            }

            return response()->json([
                'table' => $table,
                'row' => $row,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function insertRow(Request $request, string $table): JsonResponse
    {
        try {
            if (!DB::getSchemaBuilder()->hasTable($table)) {
                return response()->json(['error' => "Table '{$table}' not found"], 404);
            }

            $data = $request->all();
            $columns = DB::getSchemaBuilder()->getColumnListing($table);

            if (in_array('created_at', $columns) && !isset($data['created_at'])) {
                $data['created_at'] = now();
            }
            if (in_array('updated_at', $columns) && !isset($data['updated_at'])) {
                $data['updated_at'] = now();
            }

            $id = DB::table($table)->insertGetId($data);
            $row = DB::table($table)->where('id', $id)->first();

            return response()->json([
                'success' => true,
                'id' => $id,
                'row' => $row,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function updateRow(Request $request, string $table, int $id): JsonResponse
    {
        try {
            if (!DB::getSchemaBuilder()->hasTable($table)) {
                return response()->json(['error' => "Table '{$table}' not found"], 404);
            }

            $data = $request->all();
            unset($data['id']);

            $columns = DB::getSchemaBuilder()->getColumnListing($table);
            if (in_array('updated_at', $columns)) {
                $data['updated_at'] = now();
            }

            $affected = DB::table($table)->where('id', $id)->update($data);

            if ($affected === 0) {
                $exists = DB::table($table)->where('id', $id)->exists();
                if (!$exists) {
                    return response()->json(['error' => 'Row not found'], 404);
                }
            }

            $row = DB::table($table)->where('id', $id)->first();

            return response()->json([
                'success' => true,
                'row' => $row,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function deleteRow(string $table, int $id): JsonResponse
    {
        try {
            if (!DB::getSchemaBuilder()->hasTable($table)) {
                return response()->json(['error' => "Table '{$table}' not found"], 404);
            }

            $deleted = DB::table($table)->where('id', $id)->delete();

            if ($deleted === 0) {
                return response()->json(['error' => 'Row not found'], 404);
            }

            return response()->json([
                'success' => true,
                'deleted' => $deleted,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function query(Request $request): JsonResponse
    {
        try {
            $sql = $request->get('sql', '');

            // Only allow SELECT queries for safety
            $normalized = strtoupper(trim($sql));
            if (!str_starts_with($normalized, 'SELECT')) {
                return response()->json(['error' => 'Only SELECT queries are allowed']);
            }

            // Block dangerous patterns
            $dangerous = ['INSERT', 'UPDATE', 'DELETE', 'DROP', 'ALTER', 'CREATE', 'TRUNCATE', 'EXEC'];
            foreach ($dangerous as $pattern) {
                if (stripos($sql, $pattern) !== false) {
                    return response()->json(['error' => "Query contains disallowed keyword: {$pattern}"]);
                }
            }

            $results = DB::select($sql);

            return response()->json([
                'success' => true,
                'results' => $results,
                'count' => count($results),
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // ==========================================
    // User Management (Login As)
    // ==========================================

    public function users(): JsonResponse
    {
        try {
            if (!DB::getSchemaBuilder()->hasTable('users')) {
                return response()->json(['error' => 'No users table found', 'users' => []]);
            }

            $users = DB::table('users')
                ->select('id', 'name', 'email', 'created_at')
                ->orderBy('id')
                ->limit(50)
                ->get();

            return response()->json(['users' => $users]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage(), 'users' => []]);
        }
    }

    public function loginAs(int $userId): JsonResponse
    {
        try {
            if (!DB::getSchemaBuilder()->hasTable('users')) {
                return response()->json(['error' => 'No users table found'], 404);
            }

            $user = DB::table('users')->where('id', $userId)->first();
            if (!$user) {
                return response()->json(['error' => 'User not found'], 404);
            }

            return response()->json([
                'email' => $user->email,
                'password' => 'password', // Default seed password
                'name' => $user->name ?? null,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // ==========================================
    // Logs
    // ==========================================

    public function logs(Request $request): JsonResponse
    {
        try {
            $logFile = storage_path('logs/laravel.log');
            $lines = min((int) $request->get('lines', 100), 500);

            if (!file_exists($logFile)) {
                return response()->json(['logs' => '', 'message' => 'No log file found']);
            }

            $file = new \SplFileObject($logFile, 'r');
            $file->seek(PHP_INT_MAX);
            $totalLines = $file->key();

            $startLine = max(0, $totalLines - $lines);
            $file->seek($startLine);

            $output = '';
            while (!$file->eof()) {
                $output .= $file->fgets();
            }

            return response()->json([
                'logs' => $output,
                'total_lines' => $totalLines,
                'showing_from' => $startLine,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function deploymentLog(): JsonResponse
    {
        try {
            $logFile = storage_path('logs/deployment.log');

            if (!file_exists($logFile)) {
                return response()->json(['logs' => '', 'message' => 'No deployment log found']);
            }

            $content = file_get_contents($logFile);

            $hasError = str_contains($content, 'ERROR:') ||
                        str_contains($content, 'SQLSTATE') ||
                        str_contains($content, 'Exception') ||
                        str_contains($content, 'failed');

            return response()->json([
                'logs' => $content,
                'has_error' => $hasError,
                'file_time' => filemtime($logFile),
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // ==========================================
    // Data Change Tracking
    // ==========================================

    public function dataChanges(): JsonResponse
    {
        $changes = QueryListener::getChanges();

        return response()->json([
            'changes' => $changes,
            'count' => count($changes),
        ]);
    }

    public function clearDataChanges(): JsonResponse
    {
        QueryListener::clearChanges();

        return response()->json(['cleared' => true]);
    }
}