# Filament rendering benchmark

Local comparison of the v1.6.0 tag (1c0468a) and the v1.6.1 working tree with Filament 5.12.7, Laravel 13.49.0 and in-memory SQLite. These numbers measure isolated PHP rendering for 50 rows, excluding network, browser and full-page costs.

| Scenario | Median before | Median after | Less time | Work per 50 rows |
| --- | ---: | ---: | ---: | --- |
| Edit links | 34.30 ms | 18.22 ms | 46.9% | 150 → 50 authorization queries |
| Signed previews | 14.60 ms | 10.24 ms | 29.9% | 100 → 50 signatures and 150 → 50 condition evaluations |
| Description replacing a relationship | 15.73 ms | 13.77 ms | 12.5% | 3 → 2 SQL queries, including the base query |

The edit fixture performs an indexed existence query per policy check. It still checks each record once. Signed previews use Laravel temporary signed routes. Both action scenarios use preloaded records and omit icons. The column scenario includes fetching the records and their relationships. SQL counts come from a separate untimed pass. The two versions alternate order for four warmups and 20 timed samples each. Timing varies by machine and load.

## Reproduce

From a checkout with dependencies installed and the v1.6.0, v1.7.0, v1.8.0 and v1.8.1 tags available, run these commands from the repository root.

```sh
bash tests/Benchmarks/prepare.sh
vendor/bin/pest tests/Benchmarks/Rendering.php
```

The setup script copies the v1.6.0 rendering classes, v1.7.0 status tabs and v1.8.0 action classes to the ignored build directory under a separate namespace. Both variants share the installed dependencies and unchanged Blade template. The benchmark checks rendered output and writes raw per-sample data to `build/benchmark/results.json`. Take the median of each variant’s `ms` values. The benchmark runs separately from the normal test suite.

## v1.7.0 status badges

The original benchmark compared five per-status counts with the v1.7.0 grouped query.

| Local data | Five queries, median | One query, median |
| --- | ---: | ---: |
| Isles MySQL project list, five populated statuses | 2.33 ms | 0.48 ms |
| SQLite in memory, 5,000 rows, indexed status and soft deletes | 1.01 ms | 1.72 ms |

The MySQL sample used the local application's existing ListProjects tabs and the new helper over the same Project query. The standalone test reproduces the SQLite fixture. Fewer round trips helped on MySQL, while grouping took longer in SQLite. Measure on your own database before assuming a latency improvement.

## v1.7.1 status badge accuracy

Run `bash tests/Benchmarks/prepare.sh` followed by `vendor/bin/pest tests/Benchmarks/StatusTabs.php`. The SQLite test compares individual counts, the released v1.7.0 grouped query and the working tree’s conditional counts. It verifies matching values and query counts, then writes timings to `build/status-tabs.json`. Each round uses fresh tabs and times only badge evaluation. The first five rounds warm up the variants, with SQL logging only in the first round. The next 40 rotate execution order.

| Local data | v1.7.0 median | v1.7.1 median |
| --- | ---: | ---: |
| SQLite in memory, 5,000 rows, five statuses | 1.051 ms | 1.123 ms |
| Isles MySQL project query, five statuses | 0.455 ms | 0.469 ms |

Both versions issued one query. The separate MySQL measurement alternated the two package versions on the same scoped project query for 40 timed rounds after five warmups. These small local increases reflect the cost observed in this run. Conditional counts let the database compare each visible enum value using the tab filter’s equality rules. A separate case-insensitive SQLite regression test covers mixed-case data.

## v1.8.1 action icons

Run `bash tests/Benchmarks/prepare.sh` then `vendor/bin/pest tests/Benchmarks/ActionIcons.php`. Raw samples are in `build/benchmark/action-icons.json`. The fixture verifies the scoped Filament component manager for each variant and compares the released v1.8.0 modifier against the working tree with resolver caching disabled and enabled. All use the expanded preset. Each batch runs 100 operations. Three warmups precede 21 timed rounds with rotating execution order. SQL logging and output comparisons run separately. The rendered SVG buttons match byte for byte.

| Operation | v1.8.0 ms | Lazy ms | Cached ms | v1.8.0 peak bytes | Lazy peak bytes | Cached peak bytes |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| Resolve prebuilt Edit icon | 0.458 | 0.564 | 0.565 | 552 | 552 | 552 |
| Construct Edit action | 4.338 | 4.369 | 4.116 | 8344 | 7648 | 5368 |
| Construct and render Edit | 16.740 | 16.952 | 16.583 | 29600 | 29600 | 27320 |
| Construct and render Print | 14.688 | 15.477 | 14.699 | 27920 | 27544 | 26400 |
| Construct trigger and resolve footer icons | 8.079 | 9.127 | 8.562 | 11296 | 11520 | 8096 |
| Explicit icon with unused SQL fallback | 16.802 | 7.468 | 7.045 | 691544 | 651864 | 498720 |

All values are local medians. Peak memory measures incremental PHP allocation above a warmed process, excluding pre-existing caches. In the synthetic fallback scenario the grouped callback runs a SQLite `select 1`. The released version made 100 calls and queries. Both new variants made zero. No other scenario issued SQL. Lazy resolution accounts for most of that gain. Caching reduces construction and allocation costs. Live alias resolution adds about one microsecond per prebuilt Edit lookup in this run. Ordinary modal footers also took longer than v1.8.0. Small timing differences can vary by run.

## v1.9.0 table state, links and components

Run `bash tests/Benchmarks/prepare.sh` and then `vendor/bin/pest tests/Benchmarks/TableState.php`. The script loads the actual v1.8.1 column in a separate namespace. The widget baseline reproduces the Isles pattern of manually booting the selection trait on a fresh Filament page. Both use the same four-row fixture, visibility scope and ID restriction. The column resolves 200 relationships across 100 preloaded rows, with 100 edit links, 50 view fallbacks and 50 denied links. The fixture uses in-memory policies.

Local results with Laravel 13.49.0, Filament 5.12.7 and in-memory SQLite. Each number is the median of five run medians, each with three warmups and 21 timed samples. Paired cases alternate order. The test checks outputs on every pass, counts SQL separately and writes the latest samples to `build/benchmark/table-state.json`.

| Work | Baseline | v1.9.0 | SQL per sample |
| --- | ---: | ---: | ---: |
| Reconstruct widget and fetch selected IDs | 2.426 ms | 2.352 ms | 1 each |
| Resolve two links per row for 100 rows | 8.288 ms | 8.442 ms | 0 each |
| Replace a changed saved view | — | 0.764 ms | 2 |
| Restore a saved view on a mounted page | — | 0.433 ms | 1 |
| Resolve 100 external links and icons | — | 2.138 ms | 0 |
| Build 100 avatar fields and read visibility | — | 5.290 ms | 0 |
| Build 100 relationship filter fields without fetching options | — | 5.576 ms | 0 |
| Serialize 100 notifications with authorized links | — | 21.417 ms | 0 |
| Build 100 activity sections and resolve names and links | — | 23.256 ms | 0 |

Widget setup took 3.1% less time and avoided constructing toolbar actions. The shared link resolver took 1.9% more time, about 0.15 ms across 100 rows. Neither changed the query count. New operations have no released package baseline. These measurements exclude browser rendering, network and production database latency. Application policies, callbacks and lazy-loaded relations can add queries.
