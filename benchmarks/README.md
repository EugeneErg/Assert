# Benchmarks

`bench.php` validates the same order (an id, two limits and N lines) with four libraries, and with the Assert rule compiled, and prints the median time of one validation and the peak memory it took.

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

| Lines | eugene-erg/assert | assert, compiled | illuminate/validation | symfony/validator | respect/validation |
|---:|---:|---:|---:|---:|---:|
| 10 | 0.04 ms | 0.01 ms | 3.6 ms | 0.38 ms | 0.12 ms |
| 100 | 0.22 ms | 0.05 ms | 23 ms | 2.9 ms | 0.92 ms |
| 1 000 | 2.4 ms | 0.75 ms | 234 ms, 1.5 MB | 28 ms | 7.1 ms |
| 10 000 | 21 ms | 5.1 ms | 3 617 ms, 15.6 MB | 418 ms | 113 ms |

### Every line invalid (all errors collected)

| Lines | eugene-erg/assert | assert, compiled | illuminate/validation | symfony/validator | respect/validation |
|---:|---:|---:|---:|---:|---:|
| 10 | 0.40 ms | 0.40 ms | 3.4 ms | 0.41 ms | 1.0 ms, 0.5 MB |
| 100 | 2.1 ms, 0.2 MB | 2.1 ms, 0.2 MB | 31 ms, 0.4 MB | 4.9 ms, 0.1 MB | 9.1 ms, 4.5 MB |
| 1 000 | 21 ms, 2.0 MB | 23 ms, 2.0 MB | 301 ms, 3.3 MB | 43 ms, 0.8 MB | 156 ms, 44 MB |
| 10 000 | 317 ms, 20 MB | 301 ms, 20 MB | 3 337 ms, 32 MB | 440 ms, 7.8 MB | 1 596 ms, 441 MB |

Memory is the peak of the first validation of the data, after the classes are loaded: a library may keep something from it and spend less the next time.

## Reading them

- **Plain Assert** compiles the rule of a long list by itself after 40 elements, so on valid data it is about 3× faster than Respect\Validation, 12× faster than Symfony Validator and 100× faster than Laravel. A rule with a callback is not compiled by itself.
- **Compiled** (`Assert::compile()`) it is another 3 to 4× faster: nothing is counted, and no node is made for an element. Invalid data take the same time: the code stops at the first failure, then the rule collects the violations.
- **On invalid data**, Assert is about 1.4 to 2× faster than Symfony Validator, 10× faster than Laravel and 5× faster than Respect\Validation, which builds a tree of exception objects and takes about 20× more memory. Symfony keeps its violations in about 2.5× less memory: a violation of Assert carries its template, arguments and paths for translation and field names.
- Symfony Validator and Respect\Validation have no references between fields of an array: their rules are built per call with the limits read from the data, as one would write it.

Numbers vary with the machine; run the script to compare on yours.

## Making objects

`mapping.php` makes the same object with N lines with `Assert::hydrate()` and with Valinor 2.8 (with its cache, warmed up), in a warm process.

| Lines | valid, Assert | valid, Valinor | invalid, Assert | invalid, Valinor |
|---:|---:|---:|---:|---:|
| 1 | 0.03 ms | 0.16 ms | 0.10 ms | 0.19 ms |
| 10 | 0.05 ms | 0.49 ms | 0.52 ms | 0.57 ms |
| 100 | 0.52 ms | 3.1 ms | 3.4 ms | 2.7 ms |
| 1 000 | 3.3 ms | 20 ms | 30 ms | 32 ms |
| 10 000 | 39 ms | 222 ms | 309 ms | 640 ms |

`hydrate.php` needs no other library. It makes an object with N lines in a new process each time, as a request does: `php benchmarks/hydrate.php`. The class of a line is compiled after `Hot::CHECKS` checks; the script shows where that pays off.
