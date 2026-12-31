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

## v1.7.0 status badges

Run `vendor/bin/pest tests/Benchmarks/StatusTabs.php` separately. The test compares five per-status counts to the package’s single grouped query, checks identical badge values and writes samples to `build/status-tabs.json`. It times badge evaluation only, excluding tab construction and HTML rendering. Each sample uses a fresh tab set. The first five rounds warm up both variants, with SQL logging only in the first round. The next 40 alternate the order.

| Local data | Five queries, median | One query, median |
| --- | ---: | ---: |
| Isles MySQL project list, five populated statuses | 2.33 ms | 0.48 ms |
| SQLite in memory, 5,000 rows, indexed status and soft deletes | 1.01 ms | 1.72 ms |

The MySQL sample used the local application's existing ListProjects tabs and the new helper over the same Project query. The standalone test reproduces the SQLite fixture. Fewer round trips helped on MySQL, while grouping took longer in SQLite. Measure on your own database before assuming a latency improvement.
