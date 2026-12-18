# ua-parser-php benchmarks

<!-- results:start -->

![1,534 distinct User-Agents · seconds per record · Lower is faster](comparison.svg)

<details>
<summary>All six workloads, versions and label agreement</summary>

Weekly sample **2026-12-06 to 2026-12-13** · PHP 8.5.13 (aarch64) · PCRE JIT 1 · CLI OPcache 1

ua-parser-php `0f56099`  donatj `v1.12.0`  uap-php `v3.10.0`  Matomo `6.5.2`

Median seconds per UA across seven warmed batches. **Lower is faster.** [Raw batch times and snapshot hash](results.json)

### Browser and major version

| Workload | ua-parser-php | donatj | uap-php | Matomo |
|---|---:|---:|---:|---:|
| Desktop | **0.000000510** | 0.000004166 | 0.000030346 | 0.000229953 |
| Mobile | **0.000000608** | 0.000005006 | 0.000032829 | 0.000330607 |
| Tablet | **0.000000545** | 0.000004592 | 0.000030507 | 0.000288162 |
| Bot | **0.000001030** | 0.000001415 | 0.000026025 | 0.000138445 |
| Latest | **0.000000906** | 0.000004439 | 0.000030156 | 0.000289219 |
| Mixed | **0.000002026** | 0.000005139 | 0.000030500 | 0.000317970 |

### Browser, major version, OS and model

| Workload | ua-parser-php | uap-php | Matomo |
|---|---:|---:|---:|
| Desktop | **0.000003032** | 0.000103308 | 0.000575067 |
| Mobile | **0.000003531** | 0.000098998 | 0.001389975 |
| Tablet | **0.000004714** | 0.000096676 | 0.000818174 |
| Bot | **0.000004013** | 0.000092015 | 0.000184855 |
| Latest | **0.000004348** | 0.000101671 | 0.002122168 |
| Mixed | **0.000008585** | 0.000101252 | 0.002226087 |

### Agreement with weekly browser labels

| Task | ua-parser-php | donatj | uap-php | Matomo |
|---|---:|---:|---:|---:|
| Browser | 49/51 | 47/51 | 50/51 | 51/51 |
| Full | 49/51 | — | 50/51 | 51/51 |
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
- Browser drivers extract family and major version via the browser API.
  donatj also parses platform and Matomo includes engine information.
  Full drivers also extract OS name and device model. donatj lacks a device
  model and is omitted. Matomo skips optional bot detection. Native parsers
  differ in scope, naming and coverage even with the same requested fields.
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

These commands time native APIs in one process and check the local parser
against sequential matching. Omit `--compare` for local methods only.

</details>
