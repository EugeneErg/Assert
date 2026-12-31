# Public API

CI keeps it: signatures are compared with the latest tag, codes and placeholders with `tests/Fixtures/promised-codes.txt`. Breaking it takes a pull request that says `Release: **major**`.

What 1.x promises not to break, and what it does not. Anything marked `@internal` may change in any release.

## For everyone who checks data

| Promised | Notes |
|---|---|
| `Assert`: every public static method, its parameters and their defaults | |
| `Chain`: every public method; the properties `root`, `subject`, `rules`, `optional`, `nullable` | read by the bridges |
| `Rule::validate()`, `Rule::violations()`, `Rule::assert()` | |
| `Compiled` (`Assert::compile()`), `closure()`, its property `rule` | the generated code itself is not promised: it changes as the compiler learns |
| `Violation`: its constructor, `of()`, `anyOf()`, properties, constants `ANY`, `SOME`, `INVALID` | the subject lies at `path`; `paths` holds the other arguments that name a value |
| `ValidationException` and its `violations` | |
| `Assert::observe()`, `Observer`, and the public properties of `Check` | a minor release may add a property to `Check`: it is made by the library. `Watch` is `@internal` |
| `Parameter` (`Assert::parameters()`), `Inspection` and `Unchecked` (`Assert::inspect()`): their public properties, `Unchecked::label()`; `Promise`: its constructor and `class` | made by the library: a minor release may add a property. More rules may become checked, and leave `unchecked`; `Promise::isIn()` is `@internal` |
| Codes of violations: the names of the facade's methods (`known` for `known()`, `type` for `is*` and `instanceOf()`, those of the comparisons for `positive()` and `negative()`), `exists`, `any`, `some`, `invalid` | translations and dictionaries key on them |
| Message templates in English, their placeholders (`{subject}`, `{expected}`, `{given}`...) | wording fixes are not breaking; a placeholder removed is |
| `Message`, `MessageFormatter`, `TemplateFormatter`, `DictionaryFormatter` | |
| `Attributes\*` but `ClassRules`, `TypeRules`, `Hydration`, `Extraction`, `Blueprint`, `Target`, `Reading`, `Writing`, `Walk`, `Once`, `Inward` and `Parameters`: every attribute, its constructor and the rule it gives; `Field`, `Keys`, `KeyCase`, `From`, `FromData` (with `takes()`, for those who make the data), `ToData` | how types and defaults of properties become rules, and how `hydrate()` and `extract()` map keys, is promised as the README describes it |
| `FileNames::add()`, `FileNames::reset()` | how an adapter tells the name a file was sent with; `of()` is `@internal` |
| `extension.neon` and what it narrows | narrowing more in a minor release is not breaking |

## For those who write rules of their own

| Promised | Notes |
|---|---|
| `Rule::check(Context $context, bool $negated = false): list<Violation>` | the one method a rule implements |
| `Context`: `root()`, `child()`, `element()`, `resolve()`, `keys()`, `label()`, properties `value`, `path`, `parent`, `defined` | `ancestor()`, `labelOf()` and `with()` are `@internal` |
| `Predicate`: its constructor and public properties | a predicate of your own may reuse codes; the compiler treats it as unknown |
| `Expression::evaluate()`, `Operand`, `Operands` | `Operand::measured()` is `@internal` |
| `Ref`, `Literal`, `Length`, `ByteLength`, `Count`, `FileSize`, `ImageSide`; the combinators `AllOf`, `AnyOf`, `Not`, `Each`, `EachKey`, `When`, `Sequence`, `Keys`, `Known`, `Nested` (with `rule()` and `defaults()`) and their public properties | read by the bridges |
| `Attributes\Constraint::rule()` | the one method an attribute of your own implements |
| `Lookup\Rows` and its methods; `Lookup\Search`: its constructor and `rule()` | what an attribute that asks a database is made of |

## Internal

`Compilation\*` (with `Builtins`), `Promises\*`, `Lookup\*` but `Rows` and `Search`, `PHPStan\*`, `Guards`, `Types`, `Format`, `Checks`, `Codes`, `Files`, `Attributes\ClassRules`, `Attributes\TypeRules`, `Attributes\Hydration`, `Attributes\Extraction`, `Attributes\Blueprint`, `Attributes\Target`, `Attributes\Reading`, `Attributes\Writing`, `Attributes\Walk`, `Attributes\Once`, `Attributes\Inward`, `Attributes\Parameters`, `Session`, `Findings`, `Watch`, `Rules\Logic`, `Expressions\InvalidOperand`: free to change.

## What a minor release may do

- Add methods to the facade and the chain, rules, placeholders, codes of new rules.
- Make the compiler compile more, and PHPStan narrow more.
- Change the wording of messages, not their placeholders.

Anything else (a method or parameter removed or renamed, a code changed, a default changed) waits for 2.0.
