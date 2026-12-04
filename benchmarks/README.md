# Benchmarks

`bench.php` validates the same order (an id, two limits and N lines) with three libraries and prints the median time of one validation and the peak memory it took.

```bash
cd benchmarks
composer install
php -d memory_limit=4G bench.php           # the full run, a few minutes
php bench.php --quick                       # 10 and 1000 lines
```

## The rules

| | eugene-erg/assert | illuminate/validation | respect/validation |
|---|---|---|---|
| `id` | string, length 1..36 | `required\|string\|between:1,36` | `stringType()->length(1, 36)` |
| `maxQty` | int, ≥ `minQty` | `required\|integer\|gte:minQty` | `intType()->min(…)` |
| each line `sku` | string matching `/^[A-Z0-9-]+$/` | `lines.*.sku` with `regex` | `each(key('sku', …))` |
| each line `qty` | int, 1..`maxQty` | `lines.*.qty` with `lte:maxQty` | `between(1, …)` |

Respect\Validation cannot refer from one field to another, so its rule is built for each call with the limits read from the data. Each library is used the usual way: the Assert and Respect rules are built once, and Laravel makes a validator per call.

## Results

PHP 8.3.6 on x86_64, illuminate/validation 13.45, respect/validation 2.5 (3.x needs PHP 8.5). Time is the median of one validation.

### Valid order

| Lines | eugene-erg/assert | illuminate/validation | respect/validation |
|---:|---:|---:|---:|
| 10 | 0.10 ms | 1.7 ms | 0.08 ms |
| 100 | 0.93 ms | 16 ms | 0.50 ms |
| 1 000 | 8.9 ms | 155 ms | 4.6 ms |
| 10 000 | 93 ms | 1 624 ms, 15.6 MB | 47 ms |

### Every line invalid (all errors collected)

| Lines | eugene-erg/assert | illuminate/validation | respect/validation |
|---:|---:|---:|---:|
| 10 | 0.15 ms | 3.5 ms | 1.1 ms |
| 100 | 1.4 ms | 24 ms | 7.3 ms, 4.4 MB |
| 1 000 | 18 ms, 2.0 MB | 210 ms, 2.6 MB | 93 ms, 44 MB |
| 10 000 | 160 ms, 20 MB | 2 123 ms, 27 MB | 1 005 ms, 441 MB |

## Reading them

- **Against Laravel**, Assert is about 17× faster on valid data and 13× faster on invalid data, with less memory. All three libraries grow linearly with the number of lines here.
- **Against Respect\Validation**, Assert is about 2× slower when the data is valid: every rule of Assert resolves its operands, so that any of them can be a reference into the data. When the data is invalid, Assert is about 6× faster and uses about 20× less memory, because Respect builds a tree of exception objects for its messages.
- **Since v0.6.0** the valid case is about 30% faster: keys of arrays are read without a node of the data for each, a type is checked by one call, and lists and "all of" loop without generators.

Numbers vary with the machine; run the script to compare on yours.
