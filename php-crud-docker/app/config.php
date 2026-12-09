<?php
// All settings come from environment variables (set in docker-compose.yml / .env)
return [
    'name'     => getenv('APP_NAME') ?: 'Student Management System',
    'debug'    => filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN),
    'per_page' => 10,

    // Shown on ID cards and result slips (set INSTITUTION_NAME in .env)
    'institution' => getenv('INSTITUTION_NAME') ?: 'Student Management System',

    // Secret used to sign the QR verification links (set APP_KEY in .env)
    'key' => getenv('APP_KEY') ?: hash('sha256', 'sms:' . (getenv('DB_PASS') ?: 'sms_pass')),

    // Shared sessions for all web containers (empty = files inside each container)
    'redis' => getenv('REDIS_HOST') ?: '',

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
