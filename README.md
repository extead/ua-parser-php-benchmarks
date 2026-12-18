# ua-parser-php benchmarks

<!-- results:start -->

![1,534 distinct User-Agents · Time per record · Lower is faster](comparison.svg)

<details>
<summary>All six workloads, versions and label agreement</summary>

Weekly sample **2026-12-06 to 2026-12-13** · PHP 8.5.13 (aarch64) · PCRE JIT 1 · CLI OPcache 1

ua-parser-php `a996005`  donatj `v1.12.0`  uap-php `v3.10.0`  Matomo `6.5.2`  WhichBrowser `v2.3.1`  Foroco `v2.8`  Wolfcast `2.9.9`

Median ms per UA across seven warmed batches. **Lower is faster.** [Raw batch times and snapshot hash](results.json)

### Browser and major version

| Workload | ua-parser-php | donatj | uap-php | Matomo | WhichBrowser | Foroco | Wolfcast |
|---|---:|---:|---:|---:|---:|---:|---:|
| Desktop | **0.000497** | 0.004029 | 0.028943 | 0.214628 | 0.107492 | 0.006458 | 0.016163 |
| Mobile | **0.000576** | 0.004876 | 0.032447 | 0.308823 | 0.095026 | 0.007804 | 0.018431 |
| Tablet | **0.000550** | 0.004381 | 0.030155 | 0.272016 | 0.100581 | 0.007822 | 0.017044 |
| Bot | **0.000972** | 0.001401 | 0.025007 | 0.127955 | 0.070763 | 0.013752 | 0.023182 |
| Latest | **0.000916** | 0.004400 | 0.030403 | 0.270736 | 0.100848 | 0.005727 | 0.017332 |
| Mixed | **0.001973** | 0.005196 | 0.030107 | 0.306176 | 0.123672 | 0.011212 | 0.017494 |

### Browser, major version, OS and model

| Workload | ua-parser-php | uap-php | Matomo | WhichBrowser |
|---|---:|---:|---:|---:|
| Desktop | **0.002997** | 0.100623 | 0.548509 | 0.101711 |
| Mobile | **0.003486** | 0.092540 | 1.256453 | 0.094341 |
| Tablet | **0.004433** | 0.090257 | 0.744636 | 0.097339 |
| Bot | **0.003929** | 0.087043 | 0.159880 | 0.069620 |
| Latest | **0.004187** | 0.093500 | 1.929915 | 0.097729 |
| Mixed | **0.008583** | 0.095244 | 2.056945 | 0.122815 |

### Agreement with weekly browser labels

| Task | ua-parser-php | donatj | uap-php | Matomo | WhichBrowser | Foroco | Wolfcast |
|---|---:|---:|---:|---:|---:|---:|---:|
| Browser | 49/51 | 47/51 | 50/51 | 51/51 | 46/51 | 46/51 | 44/51 |
| Full | 49/51 | — | 50/51 | 51/51 | 46/51 | — | — |
<!-- results:end -->

Agreement counts each common entry with a browser and numeric major version
once, independent of its traffic weight. The check compares both fields after
[normalizing family aliases](worker.php). Missing predictions count as misses.
The API labels are a reference, not verified ground truth. OS and device
accuracy are unscored. The bot row measures parsing bot strings, not bot detection.

</details>

<details>
<summary>Run the benchmarks</summary>

Place this AGPL-3.0-or-later repository beside a PHP 8.2+ `ua-parser-php`
checkout on branch `2.x`. Docker mounts the parser read-only. Use a clean
checkout at the reported revision to reproduce the parser source.

```sh
./bench install
curl -L --fail https://useragents.me/api -o useragents.json
./bench report
```

The [weekly API](https://useragents.me/api) changes over time. Keep the ignored
JSON snapshot to reproduce the same inputs. Verify its SHA-256 in `results.json`.
Run `./bench render` to regenerate the SVG and README from existing results
without downloading inputs or repeating the measurements.

</details>

<details>
<summary>Methodology</summary>

- Each task uses one persistent PHP process per library. The parent runs one
  worker at a time in seeded shuffled order. Each worker gets identical batches,
  one warm-up per workload, then seven timed passes with a monotonic clock.
  The report divides the median batch duration by the request count. These
  numbers measure warmed throughput, excluding setup, I/O and interprocess calls.
- Native caches remain enabled for everyone, including hits on repeated strings.
  No external result cache is added. Compare the mixed set for distinct inputs.
- All seven [adapters](drivers.php) extract the browser family and major
  version. WhichBrowser constructs a fresh full result for each UA, even
  in the browser comparison. The other adapters use standalone functions
  or reuse a parser with a new input. Some APIs also detect platform or engine.
- Full parsing also requests the OS name and device model. donatj, Foroco
  and Wolfcast lack a model field, so they appear only in the browser chart.
  Matomo skips optional bot detection. Libraries differ in scope and coverage.
- The additional Composer packages are [WhichBrowser](https://packagist.org/packages/whichbrowser/parser),
  [Foroco](https://packagist.org/packages/foroco/php-browser-detection) and
  [Wolfcast](https://packagist.org/packages/wolfcast/browser-detection).
- Desktop, mobile, tablet and bot are separate samples of 1,000 requests each,
  allocated by cumulative frequency and shuffled with a fixed seed. The API
  gives no cross-group traffic shares. Latest repeats all available reference
  entries equally. Mixed deduplicates five upstream fixture sets.
- Measurements describe one machine and snapshot. CPU load and PHP settings
  can change the results. Both panels use the same logarithmic scale.
  Each step to the right means ten times more time per UA. Green marks the
  shortest time per workload. Ratios use unrounded measurements.

</details>

<details>
<summary>Diagnostic runs</summary>

```sh
./bench browser --compare
./bench full --compare
./bench browser --weekly --compare
./bench full --weekly --compare
```

These commands time local methods and the competing adapters in one process.
They check the local parser against sequential matching. Omit `--compare` for local methods only.

</details>
