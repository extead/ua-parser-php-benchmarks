<?php

declare(strict_types=1);

$data = json_decode(file_get_contents('results.json'), true, flags: JSON_THROW_ON_ERROR);
$values = [];
foreach ($data['batch_ns'] as $mode => $batches) {
    foreach ($batches as $set => $runs) {
        // The timing order is shuffled independently for each workload.
        foreach ($data['agreement'][$mode] as $library => $_) {
            $samples = $runs[$library] ?? [];
            if (count($samples) !== 7 || min($samples) <= 0) {
                throw new RuntimeException("Incomplete samples for $mode / $set / $library");
            }
            sort($samples);
            $us = $samples[3] / $data['counts'][$set] / 1000;
            $median[$mode][$set][$library] = $us;
            $values[] = $us;
        }
    }
}

$colors = ['extead' => '#006b68', 'donatj' => '#bd4800', 'uap-php' => '#3359c6', 'Matomo' => '#883fa3'];
$low = floor(log10(min($values)));
$high = ceil(log10(max($values)));
$x = static fn ($v) => round(160 + 748 * (log10($v) - $low) / ($high - $low), 2);
$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 960 830" font-family="Arial,sans-serif" fill="#182d40">
<title>Median microseconds per UA. Lower is faster. Logarithmic scale.</title>
<rect width="960" height="830" fill="#fff" rx="18"/>
<text x="28" y="40" font-size="24" font-weight="bold">Parse time per User-Agent</text>
<text x="930" y="39" text-anchor="end" font-size="16">µs · logarithmic scale · lower is faster</text>
';
$i = 0;
foreach ($colors as $name => $color) {
    $left = 34 + $i++ * 170;
    $svg .= "<g transform=\"translate($left 76)\"><circle r=\"6\" fill=\"$color\"/><text x=\"14\" y=\"5\" font-size=\"17\">$name</text></g>\n";
}
$period = $data['period'];
$md = "## Benchmark results\n\n";
$md .= "Weekly sample **{$period['start']} to {$period['end']}** · PHP {$data['php']} ({$data['arch']})";
$md .= " · PCRE JIT {$data['pcre_jit']} · CLI OPcache {$data['opcache_cli']}\n\n";
foreach ($data['versions'] as $name => $version) {
    $md .= "$name `$version`  ";
}
$md = rtrim($md) . "\n\n![Browser and full parse latency on six workloads, lower is faster](comparison.svg)\n\n";
$md .= "Median µs per UA across seven warmed batches. **Lower is faster.** [Raw batch times and snapshot hash](results.json)\n";
$top = 130;
foreach ($median as $mode => $sets) {
    $title = $mode === 'browser' ? 'Browser and major version' : 'Browser, major version, OS and model';
    $svg .= "<text x=\"28\" y=\"$top\" font-size=\"19\" font-weight=\"bold\">$title</text>\n";
    $md .= "\n### $title\n\n| Workload | " . implode(' | ', array_keys(reset($sets))) . " |\n";
    $md .= '|---|' . str_repeat('---:|', count(reset($sets))) . "\n";
    for ($tick = $low; $tick <= $high; ++$tick) {
        $v = 10 ** $tick;
        $px = $x($v);
        $svg .= "<g transform=\"translate($px $top)\"><path d=\"M0 38V302\" stroke=\"#c8d2db\"/><text y=\"29\" text-anchor=\"middle\" font-size=\"14\">$v</text></g>\n";
    }
    $y = $top + 60;
    foreach ($sets as $set => $results) {
        $label = ucfirst(str_replace('common.', '', $set));
        $md .= "| $label |";
        $svg .= "<g transform=\"translate(0 $y)\"><path d=\"M160 0H908\" stroke=\"#dde6ec\"/><text x=\"28\" y=\"5\" font-size=\"16\">$label</text>\n";
        $j = 0;
        foreach ($results as $name => $us) {
            $value = number_format($us, 3, '.', '');
            $md .= " $value |";
            $px = $x($us);
            $offset = ($j++ - (count($results) - 1) / 2) * 8;
            $svg .= "<circle cx=\"$px\" cy=\"$offset\" r=\"5.5\" fill=\"$colors[$name]\"><title>$name · $value µs</title></circle>\n";
        }
        $svg .= "</g>\n";
        $md .= "\n";
        $y += 44;
    }
    $top += 360;
}
$svg .= "</svg>\n";
$md .= "\n### Agreement with weekly browser labels\n\n";
$md .= "| Task | extead | donatj | uap-php | Matomo |\n|---|---:|---:|---:|---:|\n";
foreach ($data['agreement'] as $task => $counts) {
    $md .= '| ' . ucfirst($task) . ' |';
    foreach ($colors as $name => $_) {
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
