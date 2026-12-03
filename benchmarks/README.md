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
| 10 | 0.19 ms | 2.95 ms | 0.11 ms |
| 100 | 1.77 ms | 22 ms | 0.71 ms |
| 1 000 | 17 ms | 219 ms | 6.5 ms |
| 10 000 | 170 ms | 2 341 ms, 15.6 MB | 72 ms |

### Every line invalid (all errors collected)

| Lines | eugene-erg/assert | illuminate/validation | respect/validation |
|---:|---:|---:|---:|
| 10 | 0.25 ms | 3.4 ms | 1.05 ms |
| 100 | 2.3 ms | 29 ms | 8.8 ms, 4.4 MB |
| 1 000 | 22 ms, 0.9 MB | 278 ms, 2.6 MB | 98 ms, 44 MB |
| 10 000 | 252 ms, 8.9 MB | 2 929 ms, 27 MB | 1 106 ms, 441 MB |

## Reading them

- **Against Laravel**, Assert is about 13× faster on valid data and 12× faster on invalid data, with far less memory. All three libraries grow linearly with the number of lines here.
- **Against Respect\Validation**, Assert is about 2.5× slower when the data is valid: every rule of Assert resolves its operands, so that any of them can be a reference into the data. When the data is invalid, Assert is about 4.5× faster and uses about 50× less memory, because Respect builds a tree of exception objects for its messages.

Numbers vary with the machine; run the script to compare on yours.
