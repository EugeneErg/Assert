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
| 10 | 0.10 ms | 0.01 ms | 1.7 ms | 0.26 ms | 0.08 ms |
| 100 | 0.87 ms | 0.04 ms | 15 ms | 1.9 ms | 0.49 ms |
| 1 000 | 8.7 ms | 0.39 ms | 152 ms, 1.5 MB | 19 ms | 4.5 ms |
| 10 000 | 86 ms | 4.0 ms | 1 612 ms, 15.6 MB | 190 ms | 46 ms |

### Every line invalid (all errors collected)

| Lines | eugene-erg/assert | assert, compiled | illuminate/validation | symfony/validator | respect/validation |
|---:|---:|---:|---:|---:|---:|
| 10 | 0.19 ms | 0.16 ms | 2.3 ms | 0.29 ms | 0.71 ms, 0.5 MB |
| 100 | 1.4 ms, 0.2 MB | 1.3 ms, 0.2 MB | 20 ms, 0.4 MB | 2.3 ms, 0.1 MB | 6.6 ms, 4.5 MB |
| 1 000 | 14 ms, 2.0 MB | 15 ms, 2.0 MB | 205 ms, 3.3 MB | 22 ms, 0.8 MB | 82 ms, 44 MB |
| 10 000 | 159 ms, 20 MB | 160 ms, 20 MB | 2 139 ms, 32 MB | 219 ms, 7.8 MB | 905 ms, 441 MB |

Memory is the peak of the first validation of the data, after the classes are loaded: a library may keep something from it and spend less the next time.

## Reading them

- **Compiled** (`Assert::compile()`), Assert checks valid data about 12× faster than Respect\Validation, about 50× faster than Symfony Validator and about 400× faster than Laravel. Invalid data take the same time as without compiling: the compiled code stops at the first failure, then the rule collects the violations.
- **Against Symfony Validator**, plain Assert is about 2× faster on valid data and about 1.5× faster on invalid data. Symfony keeps its violations in about 2.5× less memory: a violation of Assert carries its template, arguments and paths for translation and field names.
- **Against Laravel**, plain Assert is about 18× faster on valid data and 13× faster on invalid data, with less memory.
- **Against Respect\Validation**, plain Assert is about 2× slower on valid data: every rule resolves its operands, so that any of them can be a reference into the data. On invalid data Assert is about 6× faster and uses about 20× less memory, because Respect builds a tree of exception objects for its messages.
- Symfony Validator and Respect\Validation have no references between fields of an array: their rules are built per call with the limits read from the data, as one would write it.

Numbers vary with the machine; run the script to compare on yours.

## Making objects

`hydrate.php` needs no other library. It makes an object with N lines in a new process each time, as a request does: `php benchmarks/hydrate.php`. The class of a line is compiled after `Hot::CHECKS` checks; the script shows where that pays off.
