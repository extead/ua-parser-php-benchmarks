<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Random\Engine\Mt19937;
use Random\Randomizer;

require __DIR__ . '/inputs.php';

function receive($pipe): int
{
    $line = fgets($pipe);
    if ($line === false || !ctype_digit(trim($line))) {
        throw new RuntimeException('Failed benchmark worker: ' . $line);
    }
    return (int) $line;
}

if (!is_file('useragents.json')) {
    throw new RuntimeException('Download the useragents.me snapshot first (see README.md).');
}
$data = json_decode(file_get_contents('useragents.json'), true, flags: JSON_THROW_ON_ERROR)['response'];
$sets = Extead\UAParser\Benchmarks\weeklyWorkloads('useragents.json');
$sets['mixed'] = Extead\UAParser\Tests\workloads()['mixed'];
$labels = [];
foreach ($data['common'] as $group) {
    foreach ($group['data'] as $entry) {
        if (preg_match('/^(.+?) (\d+)(?:\.|$)/', $entry['browser'] ?? '', $m)) {
            $labels[] = [$entry['useragent'], $m[1], $m[2]];
        }
    }
}
$report = [
    'period' => $data['period'],
    'snapshot_sha256' => hash_file('sha256', 'useragents.json'),
    'php' => PHP_VERSION, 'arch' => php_uname('m'),
    'pcre_jit' => ini_get('pcre.jit'), 'opcache_cli' => ini_get('opcache.enable_cli'),
    'versions' => [
        'ua-parser-php' => getenv('PARSER_REV'),
        'donatj' => InstalledVersions::getPrettyVersion('donatj/phpuseragentparser'),
        'uap-php' => InstalledVersions::getPrettyVersion('ua-parser/uap-php'),
        'Matomo' => InstalledVersions::getPrettyVersion('matomo/device-detector'),
    ],
    'counts' => array_map('count', $sets),
    'label_count' => count($labels),
];
$payload = json_encode($sets + ['labels' => $labels], JSON_THROW_ON_ERROR) . "\n";
$random = new Randomizer(new Mt19937(42));
foreach (['browser', 'full'] as $task) {
    $workers = [];
    foreach (array_keys($report['versions']) as $name) {
        if ($task === 'full' && $name === 'donatj') {
            continue;
        }
        $proc = proc_open([PHP_BINARY, '-d', 'opcache.enable_cli=1', '-d', 'display_errors=stderr',
            'worker.php', $task, $name], [['pipe', 'r'], ['pipe', 'w'], STDERR], $pipes);
        if (!$proc || fwrite($pipes[0], $payload) !== strlen($payload)) {
            throw new RuntimeException("Cannot initialize $name");
        }
        $report['agreement'][$task][$name] = receive($pipes[1]);
        $workers[$name] = [$proc, ...$pipes];
    }
    foreach ($sets as $group => $inputs) {
        echo "$task $group\n";
        for ($round = 0; $round <= 7; ++$round) {
            foreach ($random->shuffleArray(array_keys($workers)) as $name) {
                [, $in, $out] = $workers[$name];
                fwrite($in, "$group\n");
                $elapsed = receive($out);
                if ($round > 0) {
                    $report['batch_ns'][$task][$group][$name][] = $elapsed;
                }
            }
        }
    }
    foreach ($workers as [$proc, $in, $out]) {
        fclose($in);
        fclose($out);
        if (proc_close($proc) !== 0) {
            throw new RuntimeException('Worker failed');
        }
    }
}
file_put_contents('results.json', json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n");
require __DIR__ . '/render.php';
