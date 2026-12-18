<?php

declare(strict_types=1);

require __DIR__ . '/inputs.php';
require __DIR__ . '/drivers.php';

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
