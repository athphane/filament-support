# Filament rendering benchmark

Local comparison of the v1.6.0 tag (1c0468a) and the v1.6.1 working tree with Filament 5.12.7, Laravel 13.49.0 and in-memory SQLite. These numbers measure isolated PHP rendering for 50 rows, excluding network, browser and full-page costs.

| Scenario | Median before | Median after | Less time | Work per 50 rows |
| --- | ---: | ---: | ---: | --- |
| Edit links | 34.30 ms | 18.22 ms | 46.9% | 150 → 50 authorization queries |
| Signed previews | 14.60 ms | 10.24 ms | 29.9% | 100 → 50 signatures and 150 → 50 condition evaluations |
| Description replacing a relationship | 15.73 ms | 13.77 ms | 12.5% | 3 → 2 SQL queries, including the base query |

The edit fixture performs an indexed existence query per policy check. It still checks each record once. Signed previews use Laravel temporary signed routes. Both action scenarios use preloaded records and omit icons. The column scenario includes fetching the records and their relationships. SQL counts come from a separate untimed pass. The two versions alternate order for four warmups and 20 timed samples each. Timing varies by machine and load.

## Reproduce

From a checkout with dependencies installed and the v1.6.0 tag available, run these commands from the repository root.

```sh
bash tests/Benchmarks/prepare.sh
vendor/bin/pest tests/Benchmarks/Rendering.php
```

The setup script copies only the four relevant original PHP classes to the ignored build directory under a separate namespace. Both variants share the installed dependencies and unchanged Blade template. The benchmark checks rendered output and writes raw per-sample data to `build/benchmark/results.json`. Take the median of each variant’s `ms` values. The benchmark runs separately from the normal test suite.
