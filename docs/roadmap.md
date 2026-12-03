# Roadmap

The working plan. Done items move to the changelog of a release.

## v0.2.0: ergonomics (in progress)

- [x] Chains: `Assert::key('email')->isString()->...`, `Assert::that($x)`, with `optional()`, `nullable()`, `length()`, `count()`, `each()`, `some()`, `rule()`
- [x] `Rules\Sequence`: a chain stops at the first failed rule
- [x] Messages: backslashes in strings are no longer doubled (`"/^\s+$/"`)
- [ ] Update the docs site (assert-docs): chains in Getting started, Rules and Recipes
- [ ] Tag v0.2.0

## Next

1. **Benchmarks** against Laravel validation (wildcards on large arrays) and Respect\Validation, then a "Comparison" page on the site.
2. **Messages in other languages**: a message-template interface keyed by violation code, and a bridge to eugene-erg/icu-i18n-translator.
3. **Shape of data**: `keys(required: [...], optional: [...], extra: false)`.
4. **Formats**: email, uuid, url, date string (`dateFormat('Y-m-d')`).

## Ideas, not decided

- Export rules to JSON Schema / OpenAPI.
- A PHPStan extension that narrows types after `Assert::that($x)->isString()->assert()` on a literal subject.
- Rename the facade to avoid the clash with `Webmozart\Assert\Assert` (alias in docs for now).

## Known limits

- PHPStan does not narrow types after a rule runs: rules are objects, not assertion functions.
- Messages are English only until the message templates land.
