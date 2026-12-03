# Roadmap

The working plan. Done items move to the changelog of a release.

## Released

- **v0.3.0**: benchmarks against Laravel validation and Respect\Validation, about 2× faster checks, a Comparison page on the site.
- **v0.2.0**: chains (`Assert::key()`, `Assert::that()`), `Rules\Sequence`, backslashes no longer doubled in messages.
- **v0.1.0**: the redesign: one facade, references, structured violations, `when`/`optional`.

## v0.4.0 (in progress)

- [x] `keys(required, optional, extra)`: missing keys as "must exist", extra keys as "must not exist", each with its path
- [x] Formats: `email`, `uuid`, `url`, `dateFormat`
- [ ] Docs site: the new rules
- [ ] Tag v0.4.0

## Next

1. **Respect is ~2.5× faster on valid data.** Profile what is left: one `Operands` object and one `Context` per rule and element.
2. **Messages in other languages**: a message-template interface keyed by violation code, and a bridge to eugene-erg/icu-i18n-translator.

## Ideas, not decided

- Export rules to JSON Schema / OpenAPI.
- A PHPStan extension that narrows types after `Assert::that($x)->isString()->assert()` on a literal subject.
- Rename the facade to avoid the clash with `Webmozart\Assert\Assert` (alias in docs for now).

## Known limits

- PHPStan does not narrow types after a rule runs: rules are objects, not assertion functions.
- Messages are English only until the message templates land.
