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
- [ ] The OpenAPI bridge: a class to a schema with `$ref` components, and back to a class.
- [ ] Attributes compiled faster: now ~3× a chain written by hand (each property checks that it exists, arrays take defaults).

## HTTP and the document of routes (assert-http, the adapters, assert-open-api)

- [ ] The document of routes: the adapters read the routes of Symfony and Laravel into the descriptions the bridge makes operations of (`{id?}` as two paths, security from `#[IsGranted]`, middleware and configuration), a command writes the document.
- [ ] Cleanup before it: the rule "this Reply is declared" in one place, `Responds::accepts($data, $status)` in assert-http, used by both adapters and the bridge; the `Reply` of Laravel only writes, its check a class of its own with its dependencies injected; `AssertServiceProvider::config()` no longer public.
- [ ] The answer in the type of the action: `public function show(ShowOrder $query): OrderView` answers 200 with it, PHP keeps it so (no check in debug); `#[Status(201)]` on the method for a class of data shared, on the class for a class of an answer only (`#[Status(202)] final class Queued`); `void` with `#[Status(204)]`; `Reply` and `#[Responds]` stay for a status chosen at run time. The adapters take the object a controller returns (Symfony `kernel.view`, Laravel by its `ControllerDispatcher` and `CallableDispatcher`).
- [ ] 4xx as exceptions: an interface `Failure` (a static `status()`, `problem()`) and an abstract exception; the document takes them from `@throws` of the action (complete under the checked exceptions of PHPStan), the adapters write any `Failure` as a Problem and leave other exceptions alone.
- [ ] `assert:openapi --base legacy.json`: the document of the routes over a document of the old ones (Scramble's, or one by hand), for an application that moves route by route.
- Not done, on purpose: reading `FormRequest::rules()` and `JsonResource` of Laravel into the document. It is the field of Scramble, and a reading with losses (rules that depend on the request, resources that need a model) would let the document lie, which is what this library is against. The way in for an old application is to live beside it route by route and `--base`.

## Later, if asked

- Write the compiled code to a file for opcache instead of `eval`; collect violations in the compiled code too.

## Before 1.0

- [x] Renaming the facade: decided against (the namespaces differ; the clash is only in a file that imports both).
- [x] Review the public API: what is promised is in [api.md](api.md); helpers used only inside are `@internal`.
- Check backward compatibility in CI against the last tag (roave/backward-compatibility-check), from 1.0 on: decided, set up with the 1.0 tag.
- [ ] Violations take ~2 KB each, Symfony's ~0.8 KB. Measured: `paths` ~590 B, `arguments` ~470 B, `parameters` ~380 B, `message` ~130 B. Only `paths` repeating `path` is to be dropped (−380 B for rules without references); reaching Symfony needs messages built on demand, an API change not worth it.

## Known limits

- PHPStan narrows only the value given to `Assert::that()` or a predicate of the facade, in the same statement as `assert()` or `validate()`: a rule kept in a variable and run later narrows nothing.
- Messages are English unless translated: by a dictionary, or by the ICU bridge.
