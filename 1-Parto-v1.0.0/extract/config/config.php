<?php

$defaults = [
    'app' => [
        'name'     => 'پرتو',
        'env'      => 'production',
        'debug'    => false,
        'url'      => '',
        'timezone' => 'Asia/Tehran',
        'key'      => '',
    ],
    'db' => [
        'host'    => 'localhost',
        'port'    => 3306,
        'name'    => 'parto',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    'session' => [
        'name'     => 'parto_sid',
        'lifetime' => 0,
    ],
    'cache' => [
        'path' => dirname(__DIR__) . '/storage/cache',
    ],
    'log' => [
        'path' => dirname(__DIR__) . '/storage/logs',
    ],
];

$localFile = __DIR__ . '/config.local.php';
$local = is_file($localFile) ? require $localFile : [];

return array_replace_recursive($defaults, is_array($local) ? $local : []);
