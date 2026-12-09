<?php
declare(strict_types=1);

/*
 | Application bootstrap: loads config, helpers, autoloader and starts the session.
 */
define('APP_ROOT', dirname(__DIR__));

$config = require APP_ROOT . '/app/config.php';

ini_set('display_errors', $config['debug'] ? '1' : '0');
error_reporting(E_ALL);
date_default_timezone_set('Africa/Kigali');

// PSR-4 style autoloader: App\Models\Student -> app/Models/Student.php
spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = APP_ROOT . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

require APP_ROOT . '/app/helpers.php';

// Store sessions in Redis so every web container behind the load balancer shares them
if (config('redis') && extension_loaded('redis')) {
    ini_set('session.save_handler', 'redis');
    ini_set('session.save_path', 'tcp://' . config('redis') . ':6379?prefix=sms_sess:');
}

session_name('sms_session');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
