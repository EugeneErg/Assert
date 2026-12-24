# Roadmap

The working plan. Done items move to the changelog of a release.

## Released

- **v0.9.0**: 36 rules. Formats of JSON Schema and common ones (`ip`, `hostname`, `uri`, `uriReference`, `date`, `dateTime`, `time`, `duration`, `jsonPointer`, `json`, `base64`, `ulid`, `macAddress`, `timezone`), checked against JSON-Schema-Test-Suite; strings (`alpha`, `alphanumeric`, `digits`, `lowercase`, `uppercase`, `blank`, `slug`, `hexColor`, `semver`, `startsWith`, `endsWith`, `contains`); numbers and arrays (`positive`, `negative`, `multipleOf`, `unique`); codes and check digits (`countryCode`, `currencyCode`, `languageCode`, `iban`, `luhn`, `isbn`). All compiled inline and narrowed by PHPStan.
- **eugene-erg/assert-open-api v0.2**: rules → OpenAPI schemas and back, rules printed as PHP code, a class of rules for a whole document.
- **v0.8.0**: a PHPStan extension: `assert()` and `validate()` narrow the value of `Assert::that($x)` and of facade predicates. The bridges allow 0.8 (assert-open-api v0.2.2, assert-icu-i18n-translator v0.1.2).
- **v0.7.0**: `Assert::compile()`: rules written as PHP code, ~20× faster on valid data. The bridges allow 0.7.
- **v0.6.1**: valid data checked ~30% faster: keys of arrays read directly, a type checked in one call, loops without generators.

- **v0.6.0**: names of fields in messages: `TemplateFormatter::withNames(['items.*.qty' => 'quantity'])`; violations carry the paths of their arguments (`Violation::$paths`).
- **v0.5.0**: messages as templates; `MessageFormatter`, `TemplateFormatter`, `DictionaryFormatter`. The bridge eugene-erg/assert-icu-i18n-translator v0.1.0 is out.
- **v0.4.0**: `keys()`; formats `email`, `uuid`, `url`, `dateFormat`.
- **v0.3.0**: benchmarks against Laravel validation and Respect\Validation, about 2× faster checks, a Comparison page on the site.
- **v0.2.0**: chains (`Assert::key()`, `Assert::that()`), `Rules\Sequence`, backslashes no longer doubled in messages.
- **v0.1.0**: the redesign: one facade, references, structured violations, `when`/`optional`.

## Next

- [x] Attributes on DTOs: one per rule, types and defaults of properties as rules, `Field` for another property, nested and self-holding classes; compiled in place.
- [x] The OpenAPI bridge: a class to a schema with `$ref` components, and back to a class (`DtoPrinter`).
- [x] For containers: `parameters()` tells what a class takes, `inspect()` checks data with a `Promise` for each object not made yet.
- [x] `#[FromData]` and `#[ToData]`: an object of one value, `"12.50 EUR"` for a `Money`, by a method of the class or one a property names.
- [x] `known()`: what the data cannot tell, asked once about all of them and only when the rest holds. Attributes for the databases of Laravel and Symfony live in the adapters.
- [x] The rule of a long list compiles itself in `each()`: 1000 lines about 6× faster. What calls code of the programmer never does.
- [x] A class checked often compiles itself, and `hydrate()` reads a class once: 1000 rows about 4× faster in a new process, 7× in a warm one. A file for opcache instead of `eval` was weighed and left out: it would save some 1.5 ms a process.
- [x] Attributes compiled faster: ~1.4× a chain written by hand, was ~2.7× (a key read once, reads nothing uses and labels nothing jumps to dropped, an array not copied when the class has no defaults). What is left is the check that each property exists, which a chain does not make.

## HTTP and the document of routes (assert-http, the adapters, assert-open-api)

Done: the document of routes from Symfony and Laravel (`assert:openapi`, `--check`, `--base` over an older document), the answer in the type of the action with `#[Status]`, 4xx as `Failure` exceptions from `@throws`, access from `#[IsGranted]` and `access_control`, from all middleware of a route in Laravel. Not done, on purpose: reading `FormRequest::rules()` and `JsonResource` of Laravel into the document (a reading with losses would let the document lie).

## Later, if asked

- PHPStan reports data written in the code that `hydrate()` would refuse: `['limit' => 'five']`.
- Collect violations in the compiled code too.

## Before 1.0

- [x] Renaming the facade: decided against (the namespaces differ; the clash is only in a file that imports both).
- [x] Review the public API: what is promised is in [api.md](api.md); helpers used only inside are `@internal`.
- [x] Backward compatibility is checked in CI against the last tag (roave/backward-compatibility-check); codes and placeholders, which it does not see, by `PromisedCodesTest`.
- [x] Violations take ~2 KB each, Symfony's ~0.8 KB. Measured: `paths` ~590 B, `arguments` ~470 B, `parameters` ~380 B, `message` ~130 B. `paths` no longer repeats `path` as `subject`; reaching Symfony needs messages built on demand, an API change not worth it.
- [x] The facade without what only the compiler uses (`isBuiltin()`, `callbackOf()`, now `Compilation\Builtins`); `matchesRegularExpression()` is `regex()`, as its attribute `#[Regex]`; `notEmpty()` on the facade too.
- [x] The last pass over names: `isInteger()` is `isInt()`, as `isBool()` and `isFloat()`; `isRegularExpression()` is `isRegex()`, as `regex()` (its code too). `instanceOf()` stays beside `isA()`: a type with the code `type`, read well in a chain. [api.md](api.md) lists the expressions, combinators and attributes it had left out.
- [x] `#[Keys(extra: false)]`: a key of no property is reported. Let by without it: a class also reads the answers of APIs, which add fields (Valinor refuses them by default).
- [x] PHPStan reports elements the PHPDoc names a class for and `#[Each]` does not: hydrated, they would silently stay arrays.
- [x] `hydrate()` fails only by a `ValidationException`, whatever the data: unions with classes, intersections, `true` and `false`, parameters no public property shows. A test feeds every fixture random data.

## Known limits

- PHPStan narrows only the value given to `Assert::that()` or a predicate of the facade, in the same statement as `assert()` or `validate()`: a rule kept in a variable and run later narrows nothing.
- Messages are English unless translated: by a dictionary, or by the ICU bridge.
