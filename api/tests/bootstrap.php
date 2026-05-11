<?php

declare(strict_types=1);

$apiRoot = dirname(__DIR__);

if (! is_file($apiRoot.'/.env') && is_file($apiRoot.'/.env.example')) {
    copy($apiRoot.'/.env.example', $apiRoot.'/.env');
}

require $apiRoot.'/vendor/autoload.php';
