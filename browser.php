<?php

declare(strict_types=1);

use DeviceDetector\Parser\Client\Browser;
use Extead\UAParser\UAParser;
use UAParser\UserAgentParser;

require __DIR__ . '/../vendor/autoload.php';

require __DIR__ . '/inputs.php';

$parser = new UAParser('');
$drivers = [
    'extead reuse' => static fn ($ua) => $parser->setUA($ua)->getBrowser(),
    'extead new' => static fn ($ua) => (new UAParser($ua))->getBrowser(),
];
if (is_callable([UAParser::class, 'parseBrowser'])) {
    $drivers['extead static'] = UAParser::parseBrowser(...);
}
if (in_array('--compare', $argv, true)) {
    require __DIR__ . '/vendor/autoload.php';
    $uap = UserAgentParser::create();
    $matomo = new Browser();
    Browser::setVersionTruncation(Browser::VERSION_TRUNCATION_NONE);
    $drivers['donatj'] = donatj\UserAgent\parse_user_agent(...);
    $drivers['uap-php'] = $uap->parseUserAgent(...);
    $drivers['matomo'] = static function ($ua) use ($matomo) {
        $matomo->setUserAgent($ua);
        return $matomo->parse();
    };
}
printf("PHP %s %s, PCRE JIT %s, CLI OPcache %s\n", PHP_VERSION, php_uname('m'), ini_get('pcre.jit'), ini_get('opcache.enable_cli'));
if (in_array('--weekly', $argv, true)) {
    require __DIR__ . '/weekly.php';
    $sets = Extead\UAParser\Benchmarks\weeklyWorkloads(__DIR__ . '/useragents.json');
} else {
    $sets = Extead\UAParser\Benchmarks\workloads();
}
foreach ($sets as $label => $inputs) {
    $reference = new UAParser('', ['browser' => []]);
    foreach ($inputs as $ua) {
        $expected = $reference->setUA($ua)->getBrowser();
        foreach ($drivers as $name => $parse) {
            if (str_starts_with($name, 'extead') && $parse($ua) !== $expected) {
                throw new RuntimeException("Unexpected detection by $name on $ua");
            }
        }
    }
    $times = [];
    $size = count($inputs);
    echo "\n$label ($size inputs)\n";
    for ($round = 0; $round <= 7; ++$round) {
        foreach ($round % 2 ? $drivers : array_reverse($drivers) as $name => $parse) {
            $start = hrtime(true);
            foreach ($inputs as $ua) {
                $parse($ua);
            }
            if ($round > 0) {
                $times[$name][] = (hrtime(true) - $start) / $size;
            }
        }
    }
    foreach (array_keys($drivers) as $name) {
        sort($times[$name]);
        $median = $times[$name][3];
        printf("%-16s %9.3f us/UA %10d UA/s\n", $name, $median / 1000, 1e9 / $median);
    }
}
