<?php
// Copy this file to config.php and fill in your values

return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'database' => 'email_queue_db',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
    ],

    'smtp' => [
        // Use Mailtrap for testing (free account at mailtrap.io)
        'host' => 'sandbox.smtp.mailtrap.io',
        'port' => 2525,
        'username' => 'your_mailtrap_username',
        'password' => 'your_mailtrap_password',
        'encryption' => 'tls',
        'from_email' => 'no-reply@cdli.network',
        'from_name' => 'CDLI Platform',
    ],

    'worker' => [
        'poll_interval' => 5,    // seconds between queue checks
        'batch_size' => 10,      // emails to process per cycle
    ],
];
