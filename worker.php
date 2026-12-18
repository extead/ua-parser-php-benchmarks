<?php

declare(strict_types=1);

use DeviceDetector\DeviceDetector;
use DeviceDetector\Parser\Client\Browser;
use Extead\UAParser\UAParser as Parser;
use UAParser\UserAgentParser;

require __DIR__ . '/inputs.php';

function driver(string $task, string $name): Closure
{
    if ($task === 'browser') {
        switch ($name) {
            case 'ua-parser-php':
                return static function ($ua) {
                    $b = Parser::parseBrowser($ua);
                    return [$b['name'], $b['major']];
                };
            case 'donatj':
                return static function ($ua) {
                    $b = donatj\UserAgent\parse_user_agent($ua);
                    return [$b['browser'], explode('.', $b['version'] ?? '', 2)[0]];
                };
            case 'uap-php':
                $parser = UserAgentParser::create();
                return static function ($ua) use ($parser) {
                    $b = $parser->parseUserAgent($ua);
                    return [$b->family, $b->major];
                };
            case 'Matomo':
                $parser = new Browser();
                return static function ($ua) use ($parser) {
                    $parser->setUserAgent($ua);
                    $b = $parser->parse();
                    return [$b['name'] ?? null, explode('.', $b['version'] ?? '', 2)[0]];
                };
        }
    } elseif ($task === 'full') {
        switch ($name) {
            case 'ua-parser-php':
                $parser = new Parser('');
                return static function ($ua) use ($parser) {
                    $r = $parser->setUA($ua)->getResult();
                    return [$r['browser']['name'], $r['browser']['major'], $r['os']['name'], $r['device']['model']];
                };
            case 'uap-php':
                $parser = UAParser\Parser::create();
                return static function ($ua) use ($parser) {
                    $r = $parser->parse($ua);
                    return [$r->ua->family, $r->ua->major, $r->os->family, $r->device->model];
                };
            case 'Matomo':
                $parser = new DeviceDetector();
                $parser->skipBotDetection();
                return static function ($ua) use ($parser) {
                    $parser->setUserAgent($ua);
                    $parser->parse();
                    $client = $parser->getClient();
                    return [$client['name'] ?? null, explode('.', $client['version'] ?? '', 2)[0],
                        $parser->getOs('name'), $parser->getModel()];
                };
        }
    }
    throw new InvalidArgumentException("$task / $name");
}

function family(string $value): string
{
    $name = strtolower(trim($value));
    return match ($name) {
        'mobile safari', 'safari mobile', 'mobile safari ui/wkwebview' => 'safari',
        'chrome mobile ios', 'chrome mobile', 'mobile chrome', 'crios' => 'chrome',
        'mobile firefox', 'firefox mobile', 'firefox ios', 'fxios' => 'firefox',
        'microsoft edge', 'edge mobile' => 'edge',
        'mobile silk', 'amazon silk' => 'silk',
        'kindle browser' => 'kindle',
        'chrome webview', 'chrome mobile webview', 'android webview' => 'webview',
        default => $name,
    };
}

$parse = driver($argv[1], $argv[2]);
// The parent sends the exact same batches to every isolated worker once.
$sets = json_decode(fgets(STDIN), true, flags: JSON_THROW_ON_ERROR);
$labels = $sets['labels'];
unset($sets['labels']);
$agree = 0;
foreach ($labels as [$ua, $browser, $major]) {
    [$name, $version] = $parse($ua);
    $agree += family($name ?? '') === family($browser) && (string) $version === $major;
}
echo $agree, "\n";
while (($command = fgets(STDIN)) !== false) {
    $inputs = $sets[trim($command)];
    $start = hrtime(true);
    foreach ($inputs as $ua) {
        $parse($ua);
    }
    echo hrtime(true) - $start, "\n";
}
