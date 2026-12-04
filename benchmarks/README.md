# Benchmarks

`bench.php` validates the same order (an id, two limits and N lines) with three libraries, and with the Assert rule compiled, and prints the median time of one validation and the peak memory it took.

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

| Lines | eugene-erg/assert | assert, compiled | illuminate/validation | respect/validation |
|---:|---:|---:|---:|---:|
| 10 | 0.10 ms | 0.01 ms | 1.8 ms | 0.09 ms |
| 100 | 0.99 ms | 0.04 ms | 18 ms | 0.55 ms |
| 1 000 | 8.7 ms | 0.40 ms | 157 ms | 6.0 ms |
| 10 000 | 120 ms | 4.0 ms | 1 871 ms, 15.6 MB | 49 ms |

### Every line invalid (all errors collected)

| Lines | eugene-erg/assert | assert, compiled | illuminate/validation | respect/validation |
|---:|---:|---:|---:|---:|
| 10 | 0.19 ms | 0.19 ms | 3.2 ms | 1.0 ms |
| 100 | 1.9 ms | 1.8 ms | 22 ms | 9.9 ms, 4.4 MB |
| 1 000 | 15 ms, 2.0 MB | 15 ms, 2.0 MB | 219 ms, 2.6 MB | 121 ms, 44 MB |
| 10 000 | 260 ms, 20 MB | 185 ms, 20 MB | 2 407 ms, 27 MB | 1 059 ms, 441 MB |

## Reading them

- **Compiled** (`Assert::compile()`), Assert checks valid data about 20× faster than its own rules and about 12× faster than Respect\Validation. Invalid data take the same time as without compiling: the compiled code stops at the first failure, then the rule collects the violations.
- **Against Laravel**, Assert is about 15× faster on valid data without compiling and about 400× with it; on invalid data, about 13× faster, with less memory.
- **Against Respect\Validation**, plain Assert is about 2× slower on valid data: every rule resolves its operands, so that any of them can be a reference into the data. On invalid data Assert is about 6× faster and uses about 20× less memory, because Respect builds a tree of exception objects for its messages.

Numbers vary with the machine; run the script to compare on yours.
