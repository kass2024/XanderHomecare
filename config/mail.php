<?php

$account = env('MAIL_USERNAME', 'hello@xanderhomecare.com');

return [
    'default' => env('MAIL_MAILER', 'smtp'),

    'mailers' => [
        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME', 'smtps'),
            'url' => env('MAIL_URL'),
            'host' => env('MAIL_HOST', 'xanderhomecare.com'),
            'port' => (int) env('MAIL_PORT', 465),
            'username' => $account,
            'password' => env('MAIL_PASSWORD'),
            'timeout' => (int) env('MAIL_TIMEOUT', 15),
            'local_domain' => env('MAIL_EHLO_DOMAIN', 'xanderhomecare.com'),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],
    ],

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', $account),
        'name' => env('MAIL_FROM_NAME', 'Xander Home Care'),
    ],

    'incoming' => [
        'imap' => [
            'host' => env('IMAP_HOST', 'xanderhomecare.com'),
            'port' => (int) env('IMAP_PORT', 993),
            'encryption' => 'SSL/TLS',
        ],
        'pop3' => [
            'host' => env('POP3_HOST', 'xanderhomecare.com'),
            'port' => (int) env('POP3_PORT', 995),
            'encryption' => 'SSL/TLS',
        ],
    ],
];
