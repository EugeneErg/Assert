# Roadmap

The working plan. Done items move to the changelog of a release.

## Released

- **v0.6.0**: names of fields in messages: `TemplateFormatter::withNames(['items.*.qty' => 'quantity'])`; violations carry the paths of their arguments (`Violation::$paths`).
- **v0.5.0**: messages as templates; `MessageFormatter`, `TemplateFormatter`, `DictionaryFormatter`. The bridge eugene-erg/assert-icu-i18n-translator v0.1.0 is out.
- **v0.4.0**: `keys()`; formats `email`, `uuid`, `url`, `dateFormat`.
- **v0.3.0**: benchmarks against Laravel validation and Respect\Validation, about 2× faster checks, a Comparison page on the site.
- **v0.2.0**: chains (`Assert::key()`, `Assert::that()`), `Rules\Sequence`, backslashes no longer doubled in messages.
- **v0.1.0**: the redesign: one facade, references, structured violations, `when`/`optional`.

## In progress: eugene-erg/assert-open-api

Code and documentation from one source, both ways.

- [x] Rules → OpenAPI schema (`SchemaExporter`), with what the schema cannot say listed, not lost
- [x] Repository, CI, v0.1.0 on Packagist; Integrations page on the docs site
- [x] OpenAPI schema → rules (`SchemaImporter`), built as chains
- [x] Rules → PHP code (`RulePrinter`): "open the docs, get the asserts"
- [x] A whole document as a class of rules (`ClassPrinter`): a method, not a command, so it runs from any script or console
- [x] Tag v0.2.0

## Next

1. **Respect is ~2× faster on valid data** (was 2.5×; v0.6.1 made the valid case ~30% faster). Tried and dropped: caching nodes of the data (slower: an object per node), reading the key of a chain once (no gain: the lookup costs what it saves). What is left is spread thin: an `Operand` (~0.2 µs), an `Operands` (~0.1 µs) and a few calls per rule. A real step would be compiling a rule into one closure; not planned until someone needs it.

## Ideas, not decided

- A PHPStan extension that narrows types after `Assert::that($x)->isString()->assert()` on a literal subject.
- Rename the facade to avoid the clash with `Webmozart\Assert\Assert` (alias in docs for now).

## Known limits

- PHPStan does not narrow types after a rule runs: rules are objects, not assertion functions.
- Messages are English unless translated: by a dictionary, or by the ICU bridge.
