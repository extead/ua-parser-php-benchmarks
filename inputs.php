<?php

declare(strict_types=1);

$loader = require __DIR__ . '/vendor/autoload.php';
$loader->addPsr4('Extead\\UAParser\\', __DIR__ . '/../ua-parser-php/src/');
require __DIR__ . '/../ua-parser-php/tests/inputs.php';
require __DIR__ . '/weekly.php';
