<?php

declare(strict_types=1);

use Extead\UAParser\UAParser;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/inputs.php';

$parser = new UAParser('');
$methods = ['getResult', 'getBrowser', 'getEngine', 'getOS', 'getDevice', 'getCPU', 'isBot', 'isAICrawler', 'isAIAssistant'];
$drivers = [];
foreach ($methods as $method) {
    $drivers[$method] = static fn ($ua) => $parser->setUA($ua)->$method();
}
if (in_array('--compare', $argv, true)) {
    require __DIR__ . '/vendor/autoload.php';
    $uap = \UAParser\Parser::create();
    $matomo = new DeviceDetector\DeviceDetector();
    $drivers['uap-php'] = $uap->parse(...);
    $drivers['matomo'] = static function ($ua) use ($matomo) {
        // Matomo otherwise reuses the previous result on consecutive identical UAs.
        $matomo->setUserAgent('');
        $matomo->setUserAgent($ua);
        $matomo->parse();
    };
}
if (in_array('--weekly', $argv, true)) {
    require __DIR__ . '/weekly.php';
    $sets = Extead\UAParser\Benchmarks\weeklyWorkloads(__DIR__ . '/useragents.json');
} else {
    $sets = Extead\UAParser\Benchmarks\workloads();
    $extensions = json_decode(file_get_contents(__DIR__ . '/../tests/data/extension-test.json'), true, flags: JSON_THROW_ON_ERROR);
    $sets['extensions'] = array_column($extensions, 'ua');
}
$ordered = new UAParser('', array_fill_keys(array_keys(Extead\UAParser\Rules::DEFAULTS), []));
printf("PHP %s %s, PCRE JIT %s, CLI OPcache %s\n", PHP_VERSION, php_uname('m'), ini_get('pcre.jit'), ini_get('opcache.enable_cli'));
foreach ($sets as $name => $inputs) {
    foreach (array_unique($inputs) as $ua) {
        if ($parser->setUA($ua)->getResult() !== $ordered->setUA($ua)->getResult()) {
            throw new RuntimeException("Unexpected result for $ua");
        }
    }
    $size = count($inputs);
    $times = [];
    for ($round = 0; $round <= 7; ++$round) {
        foreach ($round % 2 ? $drivers : array_reverse($drivers) as $method => $parse) {
            $start = hrtime(true);
            foreach ($inputs as $ua) {
                $parse($ua);
            }
            if ($round > 0) {
                $times[$method][] = (hrtime(true) - $start) / $size;
            }
        }
    }
    echo "\n$name ($size inputs)\n";
    foreach (array_keys($drivers) as $method) {
        sort($times[$method]);
        $median = $times[$method][3];
        printf("%-16s %9.3f us/UA %10d UA/s\n", $method, $median / 1000, 1e9 / $median);
    }
}
