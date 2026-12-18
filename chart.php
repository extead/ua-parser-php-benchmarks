<?php

declare(strict_types=1);

function latencyChart(array $median): array
{
    $values = [];
    foreach ($median as $sets) {
        foreach ($sets as $times) {
            array_push($values, ...array_values($times));
        }
    }
    $low = (int) floor(log10(min($values)));
    $high = max($low + 1, (int) ceil(log10(max($values))));
    $step = 232 / ($high - $low);
    $wins = [];
    $total = 0;
    $panels = '';
    foreach ($median as $mode => $sets) {
        $browser = $mode === 'browser';
        $left = $browser ? 30 : 560;
        $title = $browser ? 'Browser + major version' : 'Full parse';
        $panels .= <<<SVG
        <g transform="translate($left 155)">
          <text font-size="23" font-weight="bold">$title</text>
          <text y="27" font-size="16" fill="#52657a">µs / UA</text>

        SVG;
        for ($i = $low; $i <= $high; ++$i) {
            $x = 141 + ($i - $low) * $step;
            $tick = 10 ** $i;
            $panels .= "<text x=\"$x\" y=\"27\" font-size=\"15\" fill=\"#52657a\" text-anchor=\"middle\">$tick</text>\n";
        }
        $y = 48;
        foreach ($sets as $set => $times) {
            asort($times, SORT_NUMERIC);
            $leader = array_key_first($times);
            $ordered = array_values($times);
            $ratio = $ordered[1] / $ordered[0];
            ++$total;
            if ($ratio > 1) {
                $wins[$leader] = ($wins[$leader] ?? 0) + 1;
            }
            $gap = $ratio <= 1 ? 'Tie' : number_format($ratio, 2) . '× vs #2';
            $label = ucfirst(str_replace('common.', '', $set));
            $panels .= <<<SVG
              <g transform="translate(0 $y)">
                <path d="M0 0H490" stroke="#d4dfe7"/>
                <text y="27" font-size="19" font-weight="bold">$label</text>
                <text x="490" y="27" text-anchor="end" font-size="17" font-weight="bold" fill="#006c57">$gap</text>

            SVG;
            $bottom = 53 + 24 * (count($times) - 1) + 4;
            for ($i = $low; $i <= $high; ++$i) {
                $x = 141 + ($i - $low) * $step;
                $panels .= "<path d=\"M$x 37V$bottom\" stroke=\"#d6dfe8\"/>\n";
            }
            $row = 53;
            foreach ($times as $name => $us) {
                $x = round(141 + (log10($us) - $low) * $step, 3);
                $value = number_format($us, 3, '.', '');
                $first = $us === $ordered[0];
                $ink = $first ? '#006c57' : '#43556a';
                $bar = $first ? '#008469' : '#738ba6';
                $weight = $first ? 'bold' : 'normal';
                $panels .= <<<SVG
                    <g transform="translate(0 $row)" font-size="17" fill="$ink" font-weight="$weight">
                      <text>$name</text>
                      <path d="M141 -6H373" stroke="#d6dfe8" stroke-dasharray="2 3"/>
                      <circle cx="$x" cy="-6" r="6.5" fill="$bar"/>
                      <text x="490" text-anchor="end">$value</text>
                    </g>

                SVG;
                $row += 24;
            }
            $panels .= "  </g>\n";
            $y += 150;
        }
        $panels .= "</g>\n";
    }
    arsort($wins);
    $summary = 'Parse time by workload';
    if ($wins && count(array_keys($wins, max($wins))) === 1) {
        $summary = array_key_first($wins) . ' leads in ' . max($wins) . " of $total comparisons";
    }
    $svg = <<<SVG
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1080 1120" font-family="Arial, sans-serif" fill="#142a41">
      <title>$summary</title>
      <desc>Microseconds per User-Agent on a shared logarithmic scale. Lower is faster. The multiplier compares first and second place.</desc>
      <rect width="1080" height="1120" fill="#fff"/>
      <rect width="1080" height="111" fill="#10283e"/>
      <text x="30" y="49" fill="#fff" font-size="33" font-weight="bold">$summary</text>
      <text x="30" y="84" fill="#d6e5f1" font-size="19">µs per User-Agent · Log scale · Faster to the left · Multipliers compare first and second place</text>
      <path d="M540 137V1090" stroke="#d4dfe7"/>
      $panels
    </svg>

    SVG;
    return [$summary, $svg];
}
