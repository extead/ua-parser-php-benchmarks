<?php

declare(strict_types=1);

function latencyChart(array $median, int $count): array
{
    $tasks = ['browser' => 'Browser detection', 'full' => 'Full parsing'];
    $values = array_merge(array_values($median['browser']['mixed']), array_values($median['full']['mixed']));
    $low = (int) floor(log10(min($values)));
    $high = max($low + 1, (int) ceil(log10(max($values))));
    $step = 560 / ($high - $low);
    $summary = number_format($count) . ' distinct User-Agents · Time per record · Lower is faster';
    $svg = <<<SVG
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 960 548" font-family="Arial,sans-serif" fill="#122942">
      <title>$summary</title>
      <rect width="960" height="548" fill="#fff" rx="16"/>
      <text x="30" y="37" font-size="19" fill="#465d73">$summary</text>
      <text x="930" y="37" font-size="17" fill="#465d73" text-anchor="end">Log scale</text>

    SVG;
    $top = 90;
    foreach ($tasks as $mode => $title) {
        $times = $median[$mode]['mixed'];
        asort($times, SORT_NUMERIC);
        $rank = array_values($times);
        $gap = number_format($rank[1] / $rank[0], 2);
        $lead = $rank[0] === $rank[1] ? 'Tie' : array_key_first($times) . " · {$gap}× faster than " . array_keys($times)[1];
        $svg .= <<<SVG
          <g transform="translate(0 $top)">
            <text x="30" font-size="25" font-weight="bold">$title</text>
            <text x="930" text-anchor="end" font-size="19" font-weight="bold" fill="#00745c">$lead</text>

        SVG;
        $end = 64 + (count($times) - 1) * 42 + 17;
        for ($i = $low; $i <= $high; ++$i) {
            $x = 210 + ($i - $low) * $step;
            $tick = number_format(10 ** $i, max(0, -$i), '.', '');
            $svg .= "<path d=\"M$x 43V$end\" stroke=\"#dce5ed\"/><text x=\"$x\" y=\"33\" text-anchor=\"middle\" fill=\"#60728a\" font-size=\"16\">{$tick} s</text>\n";
        }
        $y = 64;
        foreach ($times as $name => $seconds) {
            $width = round((log10($seconds) - $low) * $step, 3);
            $x = 210 + $width;
            $best = $seconds === $rank[0];
            $ink = $best ? '#00745c' : '#334963';
            $color = $best ? '#008269' : '#7990ab';
            $weight = $best ? 'bold' : 'normal';
            $value = number_format($seconds, 8, '.', '');
            $svg .= <<<SVG
              <g transform="translate(0 $y)" font-size="20" fill="$ink" font-weight="$weight">
                <text x="30" y="7">$name</text>
                <path d="M210 0H770" stroke="#eef2f6" stroke-width="5"/>
                <path d="M210 0H$x" stroke="$color" stroke-width="5"/>
                <circle cx="$x" r="8" fill="$color"/>
                <text x="930" y="7" text-anchor="end">$value</text>
              </g>

            SVG;
            $y += 42;
        }
        $svg .= "</g>\n";
        $top += 262;
    }
    return [$summary, $svg . "</svg>\n"];
}
