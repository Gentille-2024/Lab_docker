<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use PDO;

/** System status: which container answered, database, Redis, sessions and backups. */
final class SystemController
{
    public function __construct()
    {
        require_auth();
    }

    public function index(): void
    {
        $db = Database::connection();

        $database = [
            'version' => $db->query('SELECT VERSION()')->fetchColumn(),
            'size'    => (float)$db->query(
                'SELECT COALESCE(SUM(data_length + index_length), 0) FROM information_schema.tables WHERE table_schema = DATABASE()'
            )->fetchColumn(),
            'counts'  => [],
        ];
        foreach (['students', 'departments', 'courses', 'marks', 'users'] as $table) {
            $database['counts'][$table] = (int)$db->query("SELECT COUNT(*) FROM $table")->fetchColumn();
        }

        view('system/index', [
            'title'    => __('nav.system'),
            'request'  => [
                'container' => gethostname(),
                'ip'        => $_SERVER['SERVER_ADDR'] ?? '',
                'client'    => $_SERVER['REMOTE_ADDR'] ?? '',
                'via_proxy' => !empty($_SERVER['HTTP_X_FORWARDED_FOR']),
                'php'       => PHP_VERSION,
                'time'      => date('Y-m-d H:i:s'),
            ],
            'database' => $database,
            'redis'    => $this->redis(),
            'sessions' => ini_get('session.save_handler'),
            'backups'  => $this->backups(),
        ]);
    }

    private function redis(): array
    {
        $host = config('redis');
        if (!$host) {
            return ['status' => 'off'];
        }
        if (!extension_loaded('redis')) {
            return ['status' => 'error', 'error' => 'PHP Redis extension is not installed (rebuild the web image).'];
        }
        try {
            $r = new \Redis();
            $r->connect($host, 6379, 1.5);
            $info = $r->info();
            $sessions = 0;
            $it = null;
            do {
                $keys = $r->scan($it, 'sms_sess:*', 200);
                $sessions += is_array($keys) ? count($keys) : 0;
            } while ($it > 0);
            return [
                'status'   => 'ok',
                'host'     => $host,
                'version'  => $info['redis_version'] ?? '?',
                'uptime'   => (int)($info['uptime_in_seconds'] ?? 0),
                'memory'   => $info['used_memory_human'] ?? '?',
                'clients'  => (int)($info['connected_clients'] ?? 0),
                'sessions' => $sessions,
            ];
        } catch (\Throwable $e) {
            return ['status' => 'error', 'error' => $e->getMessage()];
        }
    }

    private function backups(): array
    {
        $files = glob(APP_ROOT . '/backups/*.sql.gz') ?: [];
        usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
        return array_map(fn($f) => [
            'name' => basename($f),
            'size' => filesize($f),
            'time' => filemtime($f),
        ], $files);
    }
}
