<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Applies database changes (app/migrations.php) automatically.
 * Each migration runs once; finished ones are recorded in the `migrations` table.
 * This upgrades an existing database without losing data.
 */
final class Migrator
{
    public static function run(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        $db = Database::connection();
        $db->exec('CREATE TABLE IF NOT EXISTS migrations (
            name   VARCHAR(100) PRIMARY KEY,
            ran_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB');

        $all = require APP_ROOT . '/app/migrations.php';
        $ran = $db->query('SELECT name FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
        if (!array_diff(array_keys($all), $ran)) {
            return; // nothing to do (normal case)
        }

        // Only one request may migrate at a time
        $db->query("SELECT GET_LOCK('sms_migrate', 30)")->fetchColumn();
        try {
            $ran = $db->query('SELECT name FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
            foreach ($all as $name => $statements) {
                if (in_array($name, $ran, true)) {
                    continue;
                }
                foreach ($statements as $sql) {
                    $db->exec($sql);
                }
                $db->prepare('INSERT INTO migrations (name) VALUES (?)')->execute([$name]);
            }
        } finally {
            $db->query("SELECT RELEASE_LOCK('sms_migrate')")->fetchColumn();
        }
    }
}
