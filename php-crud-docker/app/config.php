<?php
// All settings come from environment variables (set in docker-compose.yml / .env)
return [
    'name'     => getenv('APP_NAME') ?: 'Student Management System',
    'debug'    => filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN),
    'per_page' => 10,

    'db' => [
        'host' => getenv('DB_HOST') ?: 'db',
        'port' => getenv('DB_PORT') ?: '3306',
        'name' => getenv('DB_NAME') ?: 'sms_db',
        'user' => getenv('DB_USER') ?: 'sms_user',
        'pass' => getenv('DB_PASS') ?: 'sms_pass',
    ],

    'admin' => [
        'username' => getenv('ADMIN_USERNAME') ?: 'admin',
        'password' => getenv('ADMIN_PASSWORD') ?: 'Admin@123',
    ],
];
