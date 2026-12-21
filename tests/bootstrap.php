<?php

error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

$pestAutoload = __DIR__ . '/vendor/autoload.php';

if (is_file($pestAutoload)) {
    require $pestAutoload;
}

require __DIR__ . '/../../../../modules/system/tests/bootstrap/app.php';

if (is_file($pestAutoload)) {
    $loader = require $pestAutoload;
    $loader->unregister();
    $loader->register(true);
}

if (! class_exists('TestCase', false)) {
    class_alias(\System\Tests\Bootstrap\TestCase::class, 'TestCase');
}
