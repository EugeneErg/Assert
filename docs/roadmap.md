# Roadmap

The working plan. Done items move to the changelog of a release.

## Released

- **v0.2.0**: chains (`Assert::key()`, `Assert::that()`), `Rules\Sequence`, backslashes no longer doubled in messages.
- **v0.1.0**: the redesign: one facade, references, structured violations, `when`/`optional`.

## v0.3.0 (in progress)

- [x] Benchmarks against Laravel validation and Respect\Validation (`benchmarks/`)
- [x] Faster checks: labels are built only for messages, literals are evaluated once, guards that a literal already passes are dropped, no closures per element (about 2× faster)
- [ ] A "Comparison" page on the docs site
- [ ] Tag v0.3.0

## Next

1. **Respect is ~2.5× faster on valid data.** Profile what is left: one `Operands` object and one `Context` per rule and element.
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
