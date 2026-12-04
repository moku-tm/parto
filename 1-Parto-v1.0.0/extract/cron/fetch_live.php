<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register(BASE_PATH);
require BASE_PATH . '/app/Helpers/functions.php';

\App\Core\App::boot(BASE_PATH);

if (!\App\Core\Config::hasLocal()) {
    fwrite(STDERR, "config/config.local.php is missing\n");
    exit(1);
}

$lock = fopen(BASE_PATH . '/storage/fetch_live.lock', 'c');
if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
    echo "Another fetch is running.\n";
    exit(0);
}

$started = microtime(true);
$results = [];
foreach ([new \App\Services\Sources\OpenMeteoWeather(), new \App\Services\Sources\OpenMeteoAir(), new \App\Services\Sources\IgmcGrid()] as $source) {
    $fresh = \App\Services\Feed::refresh($source);
    $results[$source->name()] = !$fresh->missing && !$fresh->stale;
}
$message = 'fetch_live: ' . implode(', ', array_map(fn ($name, $ok) => $name . ' ' . ($ok ? 'ok' : 'failed'), array_keys($results), $results))
    . sprintf(' in %.1fs', microtime(true) - $started);
\App\Core\Logger::info($message);
echo $message . PHP_EOL;

flock($lock, LOCK_UN);
fclose($lock);
exit(in_array(true, $results, true) ? 0 : 1);
