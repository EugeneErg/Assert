# eugene-erg/assert

Composable, reusable validation rules for PHP 8.3+.

**Documentation:** https://eugeneerg.github.io/docs/assert/: guides, every rule with its message, recipes.

**Changes:** each version is described in its [release](https://github.com/EugeneErg/Assert/releases).

- **Chains for the common case.** `Assert::key('email')->isString()->regex('/@/')`, with `optional()`, `nullable()`, `length()` and `count()`.
- **One entry point for everything else.** `Assert::*` builds every rule. The first argument is the subject, and any argument can be a literal or a reference into the data.
- **References between fields.** Compare `min` with `max`, or an item with a limit two levels up.
- **Negation done once, correctly.** `not()` flips any rule, including `all`, `any`, `each` and `some` (by De Morgan's laws). Type preconditions are never negated: `not(lessThan(x, 5))` still rejects `null`.
- **Structured violations.** Every failure carries `code`, `path`, `message`, `parameters` and `negated`, so you can localize it or return it from an API.

```php
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\ValidationException;

$order = Assert::all(
    Assert::key('id')->isString()->length()->between(1, 36),
    Assert::key('minQty')->lessThanOrEqual(Assert::ref('maxQty')),
    Assert::key('items')->isArray()->each(Assert::all(
        Assert::key('sku')->exists(),
        Assert::key('qty')->between(Assert::parent(2, 'minQty'), Assert::parent(2, 'maxQty')),
    )),
    Assert::key('note')->optional()->nullable()->isString(),
);

try {
    $order->assert($data);
} catch (ValidationException $e) {
    // length of id must be greater than or equal to 1 and less than or equal to 36
    // items[1].sku must exist
    // items[1].qty must be greater than or equal to minQty and less than or equal to maxQty
    echo $e->getMessage();

    foreach ($e->violations as $violation) {
        $violation->code;       // "between"
        $violation->path;       // ["items", 1, "qty"]
        $violation->parameters; // ["value" => 9, "from" => 1, "to" => 5, ...]
    }
}
```

Each rule is an immutable object. Build it once and apply it to any number of values:

```php
$rule->assert($data);      // throws ValidationException
$rule->validate($data);    // bool
$rule->violations($data);  // list<Violation>
```

An exception of your own, made of the violations only when the rule fails; PHPStan then expects it in `@throws` instead of `ValidationException`:

```php
$rule->assert($data, 'Bad order');                                          // ValidationException with this message
$rule->assert($data, static fn(array $violations) => new OrderRejected($violations)); // OrderRejected
```

## Chains

`Assert::key(...$path)` starts a chain of rules about one key; `Assert::that($subject)` starts one about anything else. Every rule of `Assert` has a chain method without the subject argument, plus `notEmpty()`, `rule(Rule)` for any other rule, and `each(Rule)` / `some(Rule)` for elements.

- **In order.** The rules run in order, and the chain stops at the first that fails: a number is not also reported as "not matching the pattern".
- **`optional()`.** A missing key passes the whole chain.
- **`nullable()`.** A null value passes the whole chain.
- **`length()` / `byteLength()` / `count()` / `fileSize()` / `imageWidth()` / `imageHeight()`.** The next rules check the length (in characters or in bytes), the count, the size of a file in bytes or of an image in pixels instead of the value: `->isString()->length()->between(1, 100)`.

A chain is a rule: put it in `all()`, `each()`, `not()` or anywhere else.

## Operands

| Expression | Means |
|---|---|
| `5`, `'abc'`, `[1, 2]` … | a literal |
| `Assert::value()` | the value being checked (inside `each`/`some`: the current element) |
| `Assert::ref('a', 'b')` | `$value['a']['b']`; works with arrays, `ArrayAccess` and public properties |
| `Assert::parent(2, 'max')` | two levels up, then `['max']` |
| `Assert::length($x)` | number of characters in a string |
| `Assert::byteLength($x)` | number of bytes in a string, as `strlen()` counts them |
| `Assert::count($x)` | number of elements in an array or `Countable` |
| `Assert::imageWidth($x)`, `Assert::imageHeight($x)` | size of an image in pixels, by its content: a file as `fileSize()` takes, of a format `getimagesize()` reads (not SVG) |
| `Assert::fileSize($x)` | size of a file in bytes: an `SplFileInfo` (an uploaded file of Symfony or Laravel) or an uploaded file of PSR-7 |

A missing key resolves to `null`. Use `Assert::exists()` to require that the key is present.

Literals work too, so you can check values you already have:

```php
Assert::lessThan($from, $to)->assert();
```

## Rules

| Group | Rules |
|---|---|
| Chains | `key`, `that` |
| Logic | `all`, `any`, `not`, `each`, `some`, `eachKey` (`Assert::value()` is the key), `when`, `optional` |
| Presence | `exists`, `keys($x, required: [...], optional: [...], extra: false)` |
| Types | `type($x, 'int\|string')`, `isString`, `isInt`, `isFloat`, `isBool`, `isNull`, `isArray`, `isList` (keys 0, 1, 2 and on, as an array of JSON), `isObject`, `isIterable`, `isCallable`, `isNumeric`, `instanceOf` |
| Classes | `isA`, `isSubclassOf` (class names are accepted only with `allowString: true`) |
| Values | `equal` (strict by default), `in`, `empty`, `callback` |
| Comparison | `lessThan`, `lessThanOrEqual`, `greaterThan`, `greaterThanOrEqual`, `between` |
| Numbers | `positive`, `negative` (the same rules as `greaterThan($x, 0)`, `lessThan($x, 0)`), `multipleOf($x, $divisor)` |
| Strings | `regex`, `isRegex`, `startsWith`, `endsWith`, `contains`, `alpha($x, unicode: false)`, `alphanumeric($x, unicode: false)`, `digits`, `lowercase`, `uppercase`, `blank`, `encoding($x, 'UTF-8')`, `slug`, `hexColor`, `semver` |
| Arrays | `unique` (no two items `===`) |
| Files | `mimeType($x, ['image/*'])` (by the content, with ext-fileinfo), `extension($x, ['jpg', 'png'])` (of the name it was sent with: an uploaded file of PSR-7 tells it, one of a framework by `FileNames`, which eugene-erg/assert-symfony and eugene-erg/assert-laravel fill); the sizes are the operands `fileSize($x)`, `imageWidth($x)`, `imageHeight($x)` |
| Codes | `countryCode` (ISO 3166-1 alpha-2), `currencyCode` (ISO 4217), `languageCode` (ISO 639-1), `iban`, `bic`, `luhn`, `isbn($x, type: null\|10\|13)` |
| Formats | `email`, `uuid`, `url($x, schemes: ['http', 'https'])`, `dateFormat($x, 'Y-m-d')`, `ip($x, version: null\|4\|6)`, `cidr($x, version: null\|4\|6)`, `hostname`, `uri`, `uriReference`, `date`, `dateTime`, `time`, `duration`, `jsonPointer`, `json`, `base64`, `ulid`, `macAddress`, `timezone` |

The formats of JSON Schema (`ip`, `hostname`, `uri`, `uriReference`, `date`, `dateTime`, `time`, `duration`, `jsonPointer`, `uuid`, `email`) are tested against the official [JSON-Schema-Test-Suite](https://github.com/json-schema-org/JSON-Schema-Test-Suite) (draft 2020-12). Two known differences: `hostname` does not decode punycode labels (`xn--...`), and `email` follows PHP's `filter_var()`, which rejects quoted local parts, IP domains without brackets and one-label domains.

Comparison is strict about kinds. Numbers compare with numbers, strings with strings, and dates with dates. `"10"` is never compared with `9` silently: you get a violation with code `invalid` instead.

Type names follow `get_debug_type()`: `int`, `float`, `string`, `bool`, `array`, `list`, `null`, `object`, `iterable`, `callable`, `numeric`, `scalar`, `mixed`, or any class, interface or enum.

## Conditions

```php
// A missing key passes; a present one (even null) must be an int.
Assert::optional(Assert::ref('age'), Assert::isInt(Assert::ref('age')));

// Companies need a VAT number, everyone else must not have one.
Assert::when(
    Assert::equal(Assert::ref('type'), 'company'),
    Assert::isString(Assert::ref('vat')),
    Assert::isNull(Assert::ref('vat')),
);
```

The condition only chooses a branch: its own failures are not reported. Under `not()`, the chosen branch is negated. Without an `else` branch, a failed condition is reported instead, so `not(optional(...))` on a missing key gives "age must exist".

## Attributes

Rules can live on a class: one attribute per rule, named as the facade's method.

```php
use EugeneErg\Assert\Attributes as A;

final readonly class Order
{
    public function __construct(
        #[A\Length(1, 36)] public string $id,
        public int $minQty,
        #[A\GreaterThanOrEqual(new A\Field('minQty'))] public int $maxQty,
        #[A\Count(min: 1), A\Each(Line::class)] public array $lines,
        public Status $status,
        #[A\Email] public ?string $email = null,
    ) {}
}

Assert::attributes(Order::class)->assert($request->all()); // before the object is made
Assert::attributes(Order::class)->assert($order);          // or after
```

- The type of a property is a rule too: `string`, `int`, `float` (an int passes), `bool`, `array`; `?string` takes null; an enum takes its case or, if backed, its value; another class is checked by its own attributes, a class that holds itself included. A class of PHP other than a date (`SplFileInfo`, an uploaded file) or an interface comes as the object itself: anything else is a violation, not a `TypeError` of the constructor.
- A property without a default must be there: "id must exist". A key an array lacks takes the default of its property, as the object would.
- `new A\Field('minQty')` is another property of the same object; `#[A\Each(Line::class)]` checks each element by a class (an enum or a date too), `#[A\Each(new A\Email())]` by attributes.
- `A\Length`, `A\Count`, `A\ImageSize`, `A\NotBlank`, `A\NotEmpty`, `A\Type` (for elements, `#[A\Each(new A\Type('string'))]`, and for `#[A\Type('list')] public array $tags`: without it an object of JSON passes) add to the rules of the facade. An attribute of your own extends `A\Constraint`.
- A collection of [eugeneerg/collections](https://github.com/EugeneErg/collections) (`public Users $members`, where `Users extends ImmutableList<User>`) is checked by the types it declares: each element of an array, and each key of a map. The types are as strict as the collection's: `1` is not a float there. A key of a class is not checked: data holds only what a key is made from.
- A date (`DateTimeImmutable`, `DateTimeInterface`) comes as an object or a string of JSON Schema's `date-time` or `date`; with `#[Date]`, `#[DateTime]` or `#[DateFormat]` the attribute tells its format.
- An object is checked once, however many properties hold it and even if it holds itself, a child that knows its parent. One that fails is told at each place, by its own fields; what fails inside it is told once and then named: `b.a must be valid: it is the same object as a.a`. `Assert::extract()` refuses an object that holds itself with a `LogicException`: no array can be made of it.
- These are ordinary rules: they compile, and PHPStan narrows `assert($data)` to `array|Order`.
- A class checked often, as for each row of a long list, is compiled by itself: see [Compiling](#compiling).

Checked, then built: `Assert::hydrate()` makes the object of the data that passes the attributes. The constructor takes the keys by name; an array becomes the class of its property (of a union, the class whose attributes it passes), a value of a backed enum its case, a date string a date (in the format of `#[DateFormat]`), an array of a collection the collection, the elements of `#[Each(Line::class)]` lines. Nothing is set after the constructor: a public property it does not take is its own to fill, need not be told, and stays as the constructor made it when the data tell it, so `admin: true` in a request makes nobody an admin. A property left with no value, and data for a class with no constructor, are a `LogicException`: a mistake in the class. An array is checked by all the constructor takes, a private or a plain parameter too, and by the type of the parameter where the property has another. So data that do not fit are a `ValidationException`, not an error of PHP from the constructor.

```php
$order = Assert::hydrate(Order::class, $request->toArray());   // Order, or ValidationException
$order = Assert::hydrate(Order::class, $data, static fn(array $violations) => new OrderRejected($violations));
```

One value of the data may stand for an object: `"12.50 EUR"` for a `Money`. `#[FromData]` on a static method of the class says how it is made, `#[ToData]` how it is written back:

```php
final readonly class Money
{
    private function __construct(public int $cents, public string $currency) {}

    #[A\FromData(refuses: UnknownCurrency::class)]
    public static function parse(#[A\Regex('/^\d+\.\d\d [A-Z]{3}$/')] string $text): self { /* ... */ }

    #[A\ToData]
    public function text(): string { /* ... */ }
}

final readonly class Book
{
    public function __construct(
        public Money $price,                                                              // "12.50 EUR"
        #[A\FromData(Uuid::class, 'fromString'), A\ToData('toString')] public UuidInterface $id,  // a class that is not yours
        #[A\Each(Money::class)] public array $discounts = [],
    ) {}
}
```

- The type and the attributes of the parameter are the rules of the value. The method takes one value; what it takes besides has to have defaults.
- An array is for the constructor, when it is public, and any other value for the method. Where the constructor is private or the class abstract, the method takes arrays too: that is how one of several classes is chosen by what is in the data.
- On a property the attribute wins over that of the class, and the other attributes of the property are about the value in the data. For elements: `#[A\Each(new A\FromData(Uuid::class, 'fromString'))]`.
- An exception of the method is a mistake of the code and passes through, but for those `refuses` names: they are a violation, `price must be valid`. The method is then called twice, to check and to build, so it has to change nothing.
- `null` is never given to the method: where it may stand, it stays `null`.
- `extract()` of an object read by a method and with no `#[ToData]` is a `LogicException`, unless the method takes an array: the data could not be read back.

Keys that are not the names of the properties: `#[From('user_name')]` on a property, or `#[Keys(KeyCase::Snake)]` on the class (`Kebab`, `Pascal` too); the checks, their messages, `hydrate()` and `extract()` all use the key. An object that is made already is checked by the names of its properties, and a date in it needs no format. An enum with no values is written by the name of its case.

A key of no property is let by, so an API you read may add fields. For data your own clients send, `extra: false` reports it, and a typo in an optional key does not pass unseen:

```php
#[A\Keys(extra: false)]                                   // or #[A\Keys(A\KeyCase::Snake, extra: false)]
final readonly class CreateOrder
{
    public function __construct(public string $id, public ?string $priority = null) {}
}

Assert::hydrate(CreateOrder::class, ['id' => 'a', 'prioritty' => 'high']);   // prioritty must not exist
```

A class inside tells it for itself. An object given instead of an array is not checked for it.

And back: `Assert::extract($order)` gives the data `hydrate()` takes: the properties at their keys, objects inside as their data, a case as its value (or name), a date in the format of its attribute (RFC 3339 by default), a collection as an array, a file as it is.

```php
return new JsonResponse(Assert::extract($order));
```

## Violation codes

- **Rule name** (`lessThan`, `between`, `exists`, `type`, …): the rule did not hold. `negated` is `true` when it was checked through `not()`.
- **`invalid`:** an operand cannot be checked by the rule at all (wrong type, unknown class, broken pattern). Negation does not apply here.
- **`any`:** none of the alternatives held. The failed alternatives are listed in `alternatives`.
- **`some`:** an iterable had no elements to satisfy `some` (or `not(each)`).

## Messages in other languages

Every violation keeps its message as an English template and its arguments:

```php
$violation->message;    // "qty must be less than 5"
$violation->template;   // "{subject} must be less than {limit}"
$violation->arguments;  // ["subject" => "qty", "value" => "qty", "limit" => "5"]
```

A translation translates the template once, whatever the values. `DictionaryFormatter` takes translations written by hand:

```php
use EugeneErg\Assert\Messages\DictionaryFormatter;

$formatter = new DictionaryFormatter(['ru' => [
    '{subject} must be less than {limit}' => '{subject} должно быть меньше {limit}',
    '{left} or {right}' => '{left} или {right}',
]]);

$formatter->formatAll($rule->violations($data), 'ru');  // a template without a translation stays English
```

Paths such as `items[1].qty` can get names, written in English and translated like templates:

```php
$formatter = $formatter->withNames(['items.*.qty' => 'quantity', 'email' => 'e-mail']);
// with 'quantity' => 'количество' in the dictionary: "количество должно быть меньше 5"
```

A pattern means little to the person who typed the value. With eugene-erg/regular-expression installed (it is suggested, not required), a template of `regex()` may say `{example}`: the simplest string the pattern matches.

```php
$formatter = new DictionaryFormatter(['en' => ['{subject} must match {pattern}' => '{subject} must look like {example}']]);
// Assert::key('sku')->regex('/^[A-Z]{3}-\d{4}$/'): "sku must look like AAA-0000"
```

`{example}` is empty where there is none: the library not installed, the rule negated, a pattern nothing matches. The English template stays `match {pattern}`; an example is yours to choose, since "AAA-0000" passes a pattern of codes of currencies and is none.

For machine translation into any language, extend `Messages\TemplateFormatter` and translate the template in `translate()`; eugene-erg/assert-icu-i18n-translator does it with eugene-erg/icu-i18n-translator.

## PHPStan

With [phpstan/extension-installer](https://github.com/phpstan/extension-installer), PHPStan learns what a value is after a rule about it has passed; without it, add `vendor/eugene-erg/assert/extension.neon` to the `includes` of your config.

```php
Assert::that($id)->isString()->notEmpty()->assert();
// $id is non-falsy-string from here on

if (Assert::isInt($qty)->validate()) {
    // $qty is int here
}

Assert::that($page)->nullable()->isInt()->greaterThan(0)->assert();
// $page is int<1, max>|null
```

Types (`isString()`, `type('int|string')`, `instanceOf()`), strict `equal()` and `in()` with literals, `notEmpty()`, and comparisons of integers with literal integers narrow. Rules about data passed to `assert($data)` narrow nothing: they are about the data, not about a variable.

And it reports a list whose PHPDoc names a class that `#[Each]` does not (`assert.unnamedElements`). Assert reads attributes, not PHPDoc, so the elements would stay arrays where the code expects objects:

```php
/** @param list<Line> $lines */
public function __construct(public array $lines) {}   // add #[A\Each(Line::class)]
```

Only classes data are read as are looked at: given to `Assert::hydrate()` or `Assert::attributes()`, marked by an attribute of Assert, or held by one of these. Name readers and attributes of your own in the config:

```neon
parameters:
    assert:
        readers:
            - App\Http\Reader::read      # takes the class first, or named "class"
        marks:
            - App\Http\FromRequest
```

## Compiling

A rule used many times can be compiled: its check is written once as plain PHP code that reads the data directly.

```php
$order = Assert::compile($rules);   // once, like the rule

$order->validate($data);            // ~20× faster on valid data
$order->violations($data);          // the same violations as $rules
```

The code only answers whether the data pass; when they fail, the rule itself collects the violations, so messages never differ. Callbacks are called as they are; rule classes of your own still work: the code calls them as objects. Compiling takes longer than one check, so keep the compiled rule, as you keep the rule.

A long list needs no call: `each()` compiles the rule of its elements in the process after 40 checks, about what compiling costs, and a class with attributes is compiled the same way. So a request with a few rows compiles nothing, a list of 1000 rows is checked about 6× faster and becomes objects about 4× faster, and a long-living worker compiles the classes it uses. There is nothing to set up, no files to write and none to clear. A rule with a callback or a rule class of your own is never compiled by itself: your code is called once for each value.

The code is pruned as it is written: a check made already on the same path is not made again, and a length, a count or a proven int needs no number guard before a comparison.

For a hot path, the check as a plain function: no object is made for data that pass.

```php
$valid = Assert::compile($rule)->closure();
$valid($value) || throw new InvalidArgumentException('...');
```

## Watching the checks

An `Observer` is told of every check: a panel of a profiler, a log of what clients send wrong.

```php
final class Refused implements Observer
{
    public function __construct(private LoggerInterface $log) {}

    public function checked(Check $check): void   // rule, data, violations, milliseconds
    {
        if ($check->violations !== []) {
            $this->log->info('Refused', ['violations' => $check->violations, 'ms' => $check->milliseconds]);
        }
    }
}

$before = Assert::observe(new Refused($log));     // null stops it
```

It is told of `violations()`, `validate()`, `assert()` and `hydrate()`, whoever calls them, before an exception is thrown. A check made within another is a part of it, and the checks of the observer itself are not told. `Compiled::closure()` is not observed: it is the check with nothing around it. There is one observer, for the process; `observe()` gives the one before back, to be told too.

## Fibers and coroutines

A rule may wait, for a database say, while another check goes on in the same process: in Amp, Revolt or Swoole. What a check has come to know is kept in it, so neither changes the answer of the other, and a rule or a compiled one may be shared by all of them. Only an observer in coroutines of Swoole, which are no fibers of PHP, may not be told of a check begun while another waits.

## Before the objects are made

A container that puts services into the data asks two things of a class: what it takes, and whether what it is about to get fits, with nothing made yet.

```php
foreach (Assert::parameters(Service::class) as $parameter) {
    $parameter->key;        // where hydrate() reads it: #[From], #[Keys], or the name
    $parameter->classes;    // [Repo::class]: the classes and interfaces the type names
    $parameter->required;   // no default: the key must be there
}
```

`Assert::parameters()` gives a `Parameter` for each parameter of the constructor, with `name`, `key`, `classes`, `intersections` (`A&B`), `union`, `nullable` and `required`. It is read once, by what `hydrate()` itself builds with.

A `Promise` stands in the data for an object that is not made yet, and `Assert::inspect()` checks such data:

```php
$inspection = Assert::inspect(Service::class, ['repo' => new Promise(Repo::class), 'limit' => 500]);

$inspection->violations;   // what is wrong whatever the objects are: "limit must be less than or equal to 100"
$inspection->unchecked;    // what nobody checked: path and code of each rule
```

- **A promise fits** where an object of its class would: the class itself, a child, what implements the interface. Otherwise it is a violation as any: "repo must be of type array|Repo, Clock given".
- **Nothing is made**: neither the promised class nor a default like `= new Clock()`; no question of `known()` is asked. Callbacks and rule classes of your own do run where no promise is in their sight.
- **`unchecked`** lists each rule that needs what is inside a promised object, and each question of `known()`. A rule that fails or holds without them is not there.
- Any other check takes a promise for the object it is, and `hydrate()` refuses one with a `LogicException`: it is a mistake of the code, not of the data.

## What the data cannot tell

Whether a user exists or an email is taken, a database knows. `known()` takes a function that is given values and returns those it knows:

```php
$ids = static fn(array $ids): array => $pdo->...;   // SELECT id FROM users WHERE id IN (...)

Assert::known(Assert::ref('userId'), $ids, 'be a user');              // "userId must be a user"
Assert::not(Assert::known(Assert::ref('email'), $emails, 'be taken')); // "email must not be taken"
```

- **It is asked once** about all the values of the data: a list of 1000 lines is one query, not 1000.
- **It is asked last**, only when the rest of the data holds: what is no int never reaches the database, and a list longer than its `#[Count]` allows neither.
- What else tells a value goes `with` it: `Assert::known(Assert::ref('slug'), $find, 'be taken', with: ['tenant' => Assert::ref('tenantId')])` gives arrays of `value` and `tenant`, and takes some of them back.
- `5` and `"5"` are one value; two strings are the same letter by letter, whatever the collation of the database.

As an attribute, for classes and `Assert::hydrate()`; where it stands among the others does not matter:

```php
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class ExistingUser extends Constraint
{
    public function rule(Expression $subject): Rule
    {
        return Assert::known($subject, static fn(array $ids): array => User::whereKey($ids)->pluck('id')->all(), 'be a user');
    }
}
```

For a database, `Lookup\Search` does the comparing, over a `Lookup\Rows` of two queries; the adapters of [Laravel](https://github.com/EugeneErg/assert-laravel) and [Symfony](https://github.com/EugeneErg/assert-symfony) have `#[Exists]` and `#[Unique]` ready.

The answer is true when it is given. Of two requests at the same moment both may find an email free: keep the unique index too.

A question is asked at once, for each value, where the answer is needed right away: in the condition of `when()`, before other rules of a chain, inside a rule class of your own and in `Compiled::closure()`.

## Custom rules

Extend `EugeneErg\Assert\Rule` and implement `check(Context $context, bool $negated): list<Violation>`. For a simple predicate, `Assert::callback($subject, fn (mixed $v): bool => ..., 'be a prime number')` is usually enough.

## Development

```sh
composer check   # php-cs-fixer, PHPStan (level max + strict rules), PHPUnit, Infection
composer cs:fix
composer coverage
```

The codebase is kept at 100% line coverage and 100% mutation score (MSI).

## License

[MIT](LICENSE)
