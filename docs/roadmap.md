# Roadmap

The working plan. Done items move to the changelog of a release.

## Released

- **v0.4.0**: `keys()`; formats `email`, `uuid`, `url`, `dateFormat`.
- **v0.3.0**: benchmarks against Laravel validation and Respect\Validation, about 2× faster checks, a Comparison page on the site.
- **v0.2.0**: chains (`Assert::key()`, `Assert::that()`), `Rules\Sequence`, backslashes no longer doubled in messages.
- **v0.1.0**: the redesign: one facade, references, structured violations, `when`/`optional`.

## v0.5.0 (in progress)

- [x] Violations carry an English template and its arguments (`Message`)
- [x] `Messages\MessageFormatter`, `TemplateFormatter` (puts alternatives together), `DictionaryFormatter`
- [ ] Docs site: messages in other languages
- [ ] Tag v0.5.0

## Then: eugene-erg/assert-icu-i18n-translator

A separate repository: a `TemplateFormatter` that translates templates with eugene-erg/icu-i18n-translator
(`translateMessage($template, $arguments, $locale, 'en', 'validation error message')`). Needs the empty repository on GitHub.

## Next

1. **Respect is ~2.5× faster on valid data.** Profile what is left: one `Operands` object and one `Context` per rule and element.
2. **Field names in messages**: "количество" instead of `items[1].qty`, given as a map from path to name.

## Ideas, not decided

- Export rules to JSON Schema / OpenAPI.
- A PHPStan extension that narrows types after `Assert::that($x)->isString()->assert()` on a literal subject.
- Rename the facade to avoid the clash with `Webmozart\Assert\Assert` (alias in docs for now).

## Known limits

- PHPStan does not narrow types after a rule runs: rules are objects, not assertion functions.
- Messages are English only until the message templates land.
