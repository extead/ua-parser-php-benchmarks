# ua-parser-php benchmarks

Browser and full parser comparisons for PHP 8.2+ under AGPL-3.0-or-later.
Place this repository next to a checkout of `ua-parser-php` on branch `2.x`.
The Docker wrapper mounts that checkout read-only and tests its current
source and fixtures. Only the benchmark checkout needs Composer dependencies.

```sh
./bench install
./bench browser --compare
./bench full --compare
```

## Browser detection

Omit `--compare` to measure only this package. The script checks this package's
outputs against the ordered mapper, warms each parser, alternates execution
order and reports the median of seven passes. The modern workload varies versions
across eight synthetic layouts. The mixed workload deduplicates the five upstream
UA fixture sets. Neither represents a measured traffic distribution.

The comparison times each API returning its native result. Names, version
precision and extra fields differ. In particular, donatj also detects the
platform and Matomo's browser parser returns engine information. Startup and
rule loading are excluded. These measurements do not compare detection accuracy.

## Full parsing

Each measurement includes `setUA()` and one method call on a reused parser.
The script reports the median of seven warmed passes. The third workload
uses strings from the extension fixtures with the default parser. Only the
bot predicates enable their built-in bot rules.

### Weekly useragents.me workloads

Download one [API snapshot](https://useragents.me/api) for both benchmarks.
The JSON is ignored by Git. Keep a copy to reproduce a given week. Both
scripts print the period and SHA-256 of their input. Install the isolated
benchmark dependencies above before using `--compare`.

```sh
curl -L --fail https://useragents.me/api -o useragents.json
./bench full --weekly --compare
./bench browser --weekly --compare
```

Each common group contains 1,000 requests allocated by cumulative frequency
within that group, rounded to whole requests and shuffled with a fixed seed.
The API gives no relative traffic volumes across groups. The separate
`latest` workload repeats every available reference entry equally.

Compare `getResult` with the native full parsers. uap-php returns browser,
OS and device. Matomo also checks bots and can stop early for them. Its
previous UA is cleared before each call to force parsing of repeated inputs.
Our default `getResult` excludes optional bot rules. See `isBot` for the
separate cost of bot classification. The checks against our sequential
rules verify consistency only. They do not establish detection accuracy.
