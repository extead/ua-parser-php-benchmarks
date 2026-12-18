<?php

declare(strict_types=1);

$data = json_decode(file_get_contents('results.json'), true, flags: JSON_THROW_ON_ERROR);
require_once __DIR__ . '/chart.php';
foreach ($data['batch_ns'] as $mode => $batches) {
    foreach ($batches as $set => $runs) {
        // The timing order is shuffled independently for each workload.
        foreach ($data['agreement'][$mode] as $library => $_) {
            $samples = $runs[$library] ?? [];
            if (count($samples) !== 7 || min($samples) <= 0) {
                throw new RuntimeException("Incomplete samples for $mode / $set / $library");
            }
            sort($samples);
            $ms = $samples[3] / $data['counts'][$set] / 1_000_000;
            $median[$mode][$set][$library] = $ms;
        }
    }
}

[$summary, $svg] = latencyChart($median, $data['counts']['mixed']);
$period = $data['period'];
$md = "\n![$summary](comparison.svg)\n\n";
$md .= "<details>\n<summary>All six workloads, versions and label agreement</summary>\n\n";
$md .= "Weekly sample **{$period['start']} to {$period['end']}** · PHP {$data['php']} ({$data['arch']})";
$md .= " · PCRE JIT {$data['pcre_jit']} · CLI OPcache {$data['opcache_cli']}\n\n";
foreach ($data['versions'] as $name => $version) {
    $md .= "$name `$version`  ";
}
$md = rtrim($md) . "\n\n";
$md .= "Median ms per UA across seven warmed batches. **Lower is faster.** [Raw batch times and snapshot hash](results.json)\n";

foreach ($median as $mode => $sets) {
    $title = $mode === 'browser' ? 'Browser and major version' : 'Browser, major version, OS and model';
    $md .= "\n### $title\n\n| Workload | " . implode(' | ', array_keys(reset($sets))) . " |\n";
    $md .= '|---|' . str_repeat('---:|', count(reset($sets))) . "\n";
    foreach ($sets as $set => $results) {
        $label = ucfirst(str_replace('common.', '', $set));
        $md .= "| $label |";
        foreach ($results as $ms) {
            $value = number_format($ms, 6, '.', '');
            $md .= $ms === min($results) ? " **$value** |" : " $value |";
        }
        $md .= "\n";
    }
}
$md .= "\n### Agreement with weekly browser labels\n\n";
$md .= '| Task | ' . implode(' | ', array_keys($data['versions'])) . " |\n";
$md .= '|---|' . str_repeat('---:|', count($data['versions'])) . "\n";
foreach ($data['agreement'] as $task => $counts) {
    $md .= '| ' . ucfirst($task) . ' |';
    foreach ($data['versions'] as $name => $_) {
        $md .= isset($counts[$name]) ? " $counts[$name]/{$data['label_count']} |" : ' — |';
    }
    $md .= "\n";
}
$before = '<!-- results:start -->';
$after = '<!-- results:end -->';
$readme = file_get_contents('README.md');
if (substr_count($readme, $before) !== 1 || substr_count($readme, $after) !== 1) {
    throw new RuntimeException('README results markers missing or duplicated');
}
$readme = explode($before, $readme)[0] . "$before\n$md$after" . explode($after, $readme)[1];
file_put_contents('comparison.svg', $svg);
file_put_contents('README.md', $readme);
