<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

/** Single shared PDO connection (Singleton). */
final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $db = config('db');
            $dsn = "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4";

            // MySQL may still be starting: retry a few times
            $attempts = 0;
            while (true) {
                try {
                    self::$pdo = new PDO($dsn, $db['user'], $db['pass'], [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]);
                    break;
                } catch (PDOException $e) {
                    if (++$attempts >= 5) {
                        throw $e;
                    }
                    sleep(1);
                }
            }
        }
        return self::$pdo;
    }
}
