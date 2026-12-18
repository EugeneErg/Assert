# Public API

What 1.x promises not to break, and what it does not. Anything marked `@internal` may change in any release.

## For everyone who checks data

| Promised | Notes |
|---|---|
| `Assert`: every public static method, its parameters and their defaults | |
| `Chain`: every public method; the properties `root`, `subject`, `rules`, `optional`, `nullable` | read by the bridges |
| `Rule::validate()`, `Rule::violations()`, `Rule::assert()` | |
| `Compiled` (`Assert::compile()`), its property `rule` | the generated code itself is not promised: it changes as the compiler learns |
| `Violation`: properties, constants `ANY`, `SOME`, `INVALID` | the subject lies at `path`; `paths` holds the other arguments that name a value |
| `ValidationException` and its `violations` | |
| Codes of violations: the names of the facade's methods (`type` for `is*`), `exists`, `any`, `some`, `invalid` | translations and dictionaries key on them |
| Message templates in English, their placeholders (`{subject}`, `{expected}`, `{given}`...) | wording fixes are not breaking; a placeholder removed is |
| `Message`, `MessageFormatter`, `TemplateFormatter`, `DictionaryFormatter` | |
| `Attributes\*` but `ClassRules`: every attribute, its constructor and the rule it gives; `Field` | how types and defaults of properties become rules is promised as the README describes it |
| `extension.neon` and what it narrows | narrowing more in a minor release is not breaking |

## For those who write rules of their own

| Promised | Notes |
|---|---|
| `Rule::check(Context $context, bool $negated = false): list<Violation>` | the one method a rule implements |
| `Context`: `root()`, `child()`, `element()`, `resolve()`, `keys()`, `label()`, properties `value`, `path`, `parent`, `defined` | `ancestor()`, `labelOf()` and `with()` are `@internal` |
| `Predicate`: its constructor and public properties | a predicate of your own may reuse codes; the compiler treats it as unknown |
| `Expression::evaluate()`, `Operand`, `Operands` | `Operand::measured()` is `@internal` |
| `Ref`, `Literal`, `Length`, `Count`; the combinators `AllOf`, `AnyOf`, `Not`, `Each`, `When`, `Sequence`, `Keys`, `Nested` (with `rule()` and `defaults()`) and their public properties | read by the bridges |
| `Attributes\Constraint::rule()` | the one method an attribute of your own implements |

## Internal

`Compilation\*` (with `Builtins`), `PHPStan\*`, `Guards`, `Types`, `Format`, `Checks`, `Codes`, `Attributes\ClassRules`, `Rules\Logic`, `Expressions\InvalidOperand`: free to change.

## What a minor release may do

- Add methods to the facade and the chain, rules, placeholders, codes of new rules.
- Make the compiler compile more, and PHPStan narrow more.
- Change the wording of messages, not their placeholders.

Anything else (a method or parameter removed or renamed, a code changed, a default changed) waits for 2.0.
