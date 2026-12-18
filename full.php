<?php

declare(strict_types=1);

use Extead\UAParser\UAParser;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/inputs.php';

$parser = new UAParser('');
$methods = ['getResult', 'getBrowser', 'getEngine', 'getOS', 'getDevice', 'getCPU', 'isBot', 'isAICrawler', 'isAIAssistant'];
$sets = Extead\UAParser\Benchmarks\workloads();
$extensions = json_decode(file_get_contents(__DIR__ . '/../tests/data/extension-test.json'), true, flags: JSON_THROW_ON_ERROR);
$sets['extensions'] = array_column($extensions, 'ua');

printf("PHP %s %s, PCRE JIT %s, CLI OPcache %s\n", PHP_VERSION, php_uname('m'), ini_get('pcre.jit'), ini_get('opcache.enable_cli'));
foreach ($sets as $name => $inputs) {
    $size = count($inputs);
    $times = [];
    for ($round = 0; $round <= 7; ++$round) {
        foreach ($round % 2 ? $methods : array_reverse($methods) as $method) {
            $start = hrtime(true);
            foreach ($inputs as $ua) {
                $parser->setUA($ua)->$method();
            }
            if ($round > 0) {
                $times[$method][] = (hrtime(true) - $start) / $size;
            }
        }
    }
    echo "\n$name ($size inputs)\n";
    foreach ($methods as $method) {
        sort($times[$method]);
        $median = $times[$method][3];
        printf("%-16s %9.3f us/UA %10d UA/s\n", $method, $median / 1000, 1e9 / $median);
    }
}
