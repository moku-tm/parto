<?php

if (PHP_VERSION_ID < 80000) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    exit('پرتو به PHP نسخهٔ ۸ یا بالاتر نیاز دارد.');
}

define('BASE_PATH', __DIR__);

require BASE_PATH . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register(BASE_PATH);

require BASE_PATH . '/app/Helpers/functions.php';

(new \App\Core\App(BASE_PATH))->run();
