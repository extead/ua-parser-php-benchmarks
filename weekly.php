<?php

declare(strict_types=1);

namespace Extead\UAParser\Benchmarks;

use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;

function weeklyWorkloads(string $file): array
{
    $raw = file_get_contents($file);
    $response = json_decode($raw, true, flags: JSON_THROW_ON_ERROR)['response'];
    $period = $response['period'];
    fprintf(STDERR, "useragents.me %s to %s, SHA256 %s\n", $period['start'], $period['end'], hash('sha256', $raw));
    $random = new Randomizer(new Mt19937(42));
    $sets = [];
    foreach (['desktop', 'mobile', 'tablet', 'bot'] as $group) {
        $rows = $response['common'][$group]['data'] ?? [];
        $total = 0;
        foreach ($rows as $row) {
            if (!is_string($row['useragent'] ?? null) || !is_numeric($row['frequency'] ?? null) || $row['frequency'] < 0) {
                throw new RuntimeException("Invalid entry in $group");
            }
            $total += $row['frequency'];
        }
        if ($total <= 0) {
            throw new RuntimeException("Missing frequencies for $group");
        }
        // Round cumulative quotas to preserve the sample size despite rounded percentages.
        $sum = 0;
        $inputs = [];
        foreach ($rows as $row) {
            $sum += $row['frequency'];
            $end = (int) round(1000 * $sum / $total);
            while (count($inputs) < $end) {
                $inputs[] = $row['useragent'];
            }
        }
        $sets["common.$group"] = $random->shuffleArray($inputs);
    }
    $latest = [];
    foreach ($response['latest'] as $platform) {
        array_push($latest, ...array_column($platform['data'], 'useragent'));
    }
    if ($latest) {
        $copies = (int) ceil(1000 / count($latest));
        $sets['latest'] = $random->shuffleArray(array_merge(...array_fill(0, $copies, $latest)));
    }
    return $sets;
}
