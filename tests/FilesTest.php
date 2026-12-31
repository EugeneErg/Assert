<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Tests;

use EugeneErg\Assert\Attributes\Extraction;
use EugeneErg\Assert\Promises\Hidden;
use EugeneErg\Assert\Attributes\Inward;
use EugeneErg\Assert\Findings;
use EugeneErg\Assert\Session;
use EugeneErg\Assert\Attributes\Once;
use EugeneErg\Assert\Lookup\Run;
use EugeneErg\Assert\Compilation\Runtime;
use EugeneErg\Assert\Compilation\Hot;
use EugeneErg\Assert\Attributes\Blueprint;
use EugeneErg\Assert\Attributes\Target;
use Closure;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\FileNames;
use EugeneErg\Assert\Attributes as A;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Tests\Fixtures\Files\Avatar;
use EugeneErg\Assert\Tests\Fixtures\Files\Sent;
use EugeneErg\Assert\Tests\Fixtures\Files\Stream;
use EugeneErg\Assert\Tests\Fixtures\Files\Upload;
use EugeneErg\Assert\ValidationException;
use EugeneErg\Assert\Violation;
use LogicException;
use RuntimeException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Override;
use PHPUnit\Framework\TestCase;
use SplFileInfo;
use EugeneErg\Assert\Expressions\FileSize;
use EugeneErg\Assert\Expressions\ImageSide;
use EugeneErg\Assert\Files;
use EugeneErg\Assert\Attributes\ClassRules;
use EugeneErg\Assert\Attributes\TypeRules;
use EugeneErg\Assert\Attributes\Hydration;
use EugeneErg\Assert\Chain;
use EugeneErg\Assert\Compilation\Compiler;
use EugeneErg\Assert\Compilation\Pruning;
use EugeneErg\Assert\Compilation\Slot;
use EugeneErg\Assert\Compiled;
use EugeneErg\Assert\Context;
use EugeneErg\Assert\Expressions\InvalidOperand;
use EugeneErg\Assert\Expressions\Literal;
use EugeneErg\Assert\Expressions\Operand;
use EugeneErg\Assert\Expressions\Operands;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Format;
use EugeneErg\Assert\Guards;
use EugeneErg\Assert\Message;
use EugeneErg\Assert\Rules\AllOf;
use EugeneErg\Assert\Rules\Logic;
use EugeneErg\Assert\Rules\Nested;
use EugeneErg\Assert\Rules\Not;
use EugeneErg\Assert\Rules\Predicate;
use EugeneErg\Assert\Rules\Sequence;
use EugeneErg\Assert\Types;
use EugeneErg\Assert\Compilation\Builtins;
use EugeneErg\Assert\Lookup\Questions;
use EugeneErg\Assert\Promise;
use EugeneErg\Assert\Attributes\Walk;
use EugeneErg\Assert\Compilation\Calls;
use EugeneErg\Assert\Attributes\Reading;
use EugeneErg\Assert\Attributes\Writing;

/**
 * @internal
 */
#[CoversClass(Files::class)]
#[CoversClass(FileNames::class)]
#[CoversClass(FileSize::class)]
#[CoversClass(A\FileSize::class)]
#[CoversClass(ImageSide::class)]
#[CoversClass(A\ImageSize::class)]
#[CoversClass(A\MimeType::class)]
#[CoversClass(A\Extension::class)]
#[UsesClass(Reading::class)]
#[UsesClass(Writing::class)]
#[UsesClass(Calls::class)]
#[CoversMethod(Assert::class, 'fileSize')]
#[CoversMethod(Assert::class, 'imageWidth')]
#[CoversMethod(Assert::class, 'imageHeight')]
#[CoversMethod(Chain::class, 'imageWidth')]
#[CoversMethod(Chain::class, 'imageHeight')]
#[CoversMethod(Assert::class, 'mimeType')]
#[CoversMethod(Assert::class, 'extension')]
#[CoversMethod(Chain::class, 'fileSize')]
#[CoversMethod(Chain::class, 'mimeType')]
#[CoversMethod(Chain::class, 'extension')]
#[CoversMethod(Guards::class, 'file')]
#[UsesClass(Assert::class)]
#[UsesClass(Builtins::class)]
#[UsesClass(ClassRules::class)]
#[UsesClass(TypeRules::class)]
#[UsesClass(Hydration::class)]
#[UsesClass(Extraction::class)]
#[UsesClass(Chain::class)]
#[UsesClass(Compiler::class)]
#[UsesClass(Pruning::class)]
#[UsesClass(Slot::class)]
#[UsesClass(Compiled::class)]
#[UsesClass(Context::class)]
#[UsesClass(InvalidOperand::class)]
#[UsesClass(Literal::class)]
#[UsesClass(Operand::class)]
#[UsesClass(Operands::class)]
#[UsesClass(Ref::class)]
#[UsesClass(Format::class)]
#[UsesClass(Guards::class)]
#[UsesClass(Message::class)]
#[UsesClass(Rule::class)]
#[UsesClass(AllOf::class)]
#[UsesClass(Logic::class)]
#[UsesClass(Nested::class)]
#[UsesClass(Not::class)]
#[UsesClass(Predicate::class)]
#[UsesClass(Sequence::class)]
#[UsesClass(Types::class)]
#[UsesClass(Violation::class)]
#[UsesClass(Hot::class)]
#[UsesClass(Blueprint::class)]
#[UsesClass(Target::class)]
#[UsesClass(Runtime::class)]
#[UsesClass(Run::class)]
#[UsesClass(Questions::class)]
#[UsesClass(Promise::class)]
#[UsesClass(Walk::class)]
#[UsesClass(Once::class)]
#[UsesClass(Findings::class)]
#[UsesClass(Session::class)]
#[UsesClass(Inward::class)]
#[UsesClass(Hidden::class)]
final class FilesTest extends TestCase
{
    use CompiledAssertions;

    private const string PIXEL = __DIR__ . '/Fixtures/Files/pixel.png';

    private const string WIDE = __DIR__ . '/Fixtures/Files/wide.gif';

    private const string NOTE = __DIR__ . '/Fixtures/Files/note.TXT';

    #[Override]
    protected function setUp(): void
    {
        // as an adapter of a framework tells the name its files were sent with
        FileNames::add(static fn(SplFileInfo $file): ?string => $file instanceof Sent ? $file->original : null);
        FileNames::add(static fn(SplFileInfo $file): ?string => $file instanceof Sent ? 'second.txt' : null);
    }

    #[Override]
    protected function tearDown(): void
    {
        FileNames::reset();
    }

    /**
     * @param Closure(): Rule $rule
     * @param list<string>    $expected
     */
    #[DataProvider('provideSizes')]
    #[DataProvider('provideImages')]
    #[DataProvider('provideTypes')]
    #[DataProvider('provideExtensions')]
    public function testMessages(Closure $rule, mixed $data, array $expected): void
    {
        $rule = $rule();

        self::assertSame($expected, self::messages($rule, $data));
        self::assertSame($expected === [], $rule->validate($data));
        self::assertCompiledAgrees($rule, $data, $expected);
    }

    /**
     * @return iterable<string, array{Closure(): Rule, mixed, list<string>}>
     */
    public static function provideSizes(): iterable
    {
        $v = Assert::value();
        $pixel = new SplFileInfo(self::PIXEL);
        $size = (int) filesize(self::PIXEL);

        yield 'size: holds' => [static fn(): Rule => Assert::lessThanOrEqual(Assert::fileSize($v), $size), $pixel, []];

        yield 'size: too big' => [static fn(): Rule => Assert::lessThan(Assert::fileSize($v), $size), $pixel, ["size of value must be less than {$size}"]];

        yield 'size: not a file' => [static fn(): Rule => Assert::lessThan(Assert::fileSize($v), 10), 'a.png', ['value must be a file, string given']];

        yield 'size: no file there' => [static fn(): Rule => Assert::lessThan(Assert::fileSize($v), 10), new SplFileInfo(__DIR__ . '/none'), ['value must be a file of a known size']];

        yield 'size: an upload' => [static fn(): Rule => Assert::lessThan(Assert::fileSize($v), 5), new Upload(null, 5, 'a'), ['size of value must be less than 5']];

        yield 'size: an upload of no size' => [static fn(): Rule => Assert::lessThan(Assert::fileSize($v), 5), new Upload(null, null, 'a'), ['value must be a file of a known size']];

        yield 'size: in a chain' => [static fn(): Rule => Assert::key('f')->fileSize()->greaterThan(0), ['f' => $pixel], []];
    }

    /**
     * @return iterable<string, array{Closure(): Rule, mixed, list<string>}>
     */
    public static function provideImages(): iterable
    {
        $v = Assert::value();
        $wide = new SplFileInfo(self::WIDE);
        $gif = (string) file_get_contents(self::WIDE);
        $width = static fn(): Rule => Assert::equal(Assert::imageWidth($v), 3);

        yield 'width' => [$width, $wide, []];

        yield 'height' => [static fn(): Rule => Assert::equal(Assert::imageHeight($v), 2), $wide, []];

        yield 'width: fails' => [static fn(): Rule => Assert::lessThan(Assert::imageWidth($v), 3), $wide, ['width of value must be less than 3']];

        yield 'height: fails' => [static fn(): Rule => Assert::lessThan(Assert::imageHeight($v), 2), $wide, ['height of value must be less than 2']];

        yield 'width: of a text' => [$width, new SplFileInfo(self::NOTE), ['value must be an image']];

        yield 'width: no file there' => [$width, new SplFileInfo(__DIR__ . '/none'), ['value must be an image']];

        yield 'width: a folder' => [$width, new SplFileInfo(__DIR__), ['value must be an image']];

        yield 'width: not a file' => [$width, 'a.png', ['value must be a file, string given']];

        yield 'width: an upload' => [$width, new Upload(new Stream($gif), null, 'a.txt'), []];

        yield 'height: an upload' => [static fn(): Rule => Assert::equal(Assert::imageHeight($v), 2), new Upload(new Stream($gif), null, 'a.txt'), []];

        yield 'width: an upload of a text' => [$width, new Upload(new Stream('text'), null, 'a.png'), ['value must be an image']];

        yield 'width: an upload moved' => [$width, new Upload(null, null, 'a.png'), ['value must be an image']];

        yield 'width: in a chain' => [static fn(): Rule => Assert::key('f')->imageWidth()->lessThan(3), ['f' => $wide], ['width of f must be less than 3']];

        yield 'height: in a chain' => [static fn(): Rule => Assert::key('f')->imageHeight()->lessThan(2), ['f' => $wide], ['height of f must be less than 2']];

        yield 'image: no limit of the height' => [static fn(): Rule => (new A\ImageSize(minWidth: 4))->rule($v), $wide, ['width of value must be greater than or equal to 4']];

        yield 'image: no limit of the width' => [static fn(): Rule => (new A\ImageSize(minHeight: 3))->rule($v), $wide, ['height of value must be greater than or equal to 3']];

        yield 'image: the most' => [static fn(): Rule => (new A\ImageSize(maxWidth: 2, maxHeight: 1))->rule($v), $wide, ['width of value must be less than or equal to 2', 'height of value must be less than or equal to 1']];

        yield 'image: the least' => [static fn(): Rule => (new A\ImageSize(4, 5, 3, 5))->rule($v), $wide, ['width of value must be greater than or equal to 4 and less than or equal to 5', 'height of value must be greater than or equal to 3 and less than or equal to 5']];

        yield 'image: of no height' => [static fn(): Rule => (new A\ImageSize(minWidth: 3))->rule($v), new Upload(new Stream(substr_replace($gif, "\0", 8, 1)), null, 'a'), ['height of value must be greater than or equal to 1']];

        yield 'image: within' => [static fn(): Rule => (new A\ImageSize(3, 3, 2, 2))->rule($v), $wide, []];

        yield 'image: only the most, holds' => [static fn(): Rule => (new A\ImageSize(maxWidth: 3))->rule($v), $wide, []];

        yield 'image: only the most of the height, holds' => [static fn(): Rule => (new A\ImageSize(maxHeight: 2))->rule($v), $wide, []];

        yield 'image: of one pixel' => [static fn(): Rule => (new A\ImageSize(maxHeight: 1))->rule($v), new SplFileInfo(self::PIXEL), []];
    }

    /**
     * @return iterable<string, array{Closure(): Rule, mixed, list<string>}>
     */
    public static function provideTypes(): iterable
    {
        $v = Assert::value();
        $pixel = new SplFileInfo(self::PIXEL);
        $png = (string) file_get_contents(self::PIXEL);

        yield 'type: holds' => [static fn(): Rule => Assert::mimeType($v, ['image/png']), $pixel, []];

        yield 'type: any image' => [static fn(): Rule => Assert::mimeType($v, ['application/pdf', 'image/*']), $pixel, []];

        yield 'type: case does not matter' => [static fn(): Rule => Assert::mimeType($v, ['IMAGE/PNG']), $pixel, []];

        yield 'type: another' => [static fn(): Rule => Assert::mimeType($v, ['application/pdf', 'text/*']), $pixel, ['value must be a file of type application/pdf, text/*']];

        yield 'type: a star is a whole subtype' => [static fn(): Rule => Assert::mimeType($v, ['image*']), $pixel, ['value must be a file of type image*']];

        yield 'type: a star after a part of a type' => [static fn(): Rule => Assert::mimeType($v, ['imag/*']), $pixel, ['value must be a file of type imag/*']];

        yield 'type: by the content, not the name' => [static fn(): Rule => Assert::mimeType($v, ['text/plain']), new SplFileInfo(self::NOTE), []];

        yield 'type: no file there' => [static fn(): Rule => Assert::mimeType($v, ['image/png']), new SplFileInfo(__DIR__ . '/none'), ['value must be a file of type image/png']];

        yield 'type: a folder' => [static fn(): Rule => Assert::mimeType($v, ['directory']), new SplFileInfo(__DIR__), ['value must be a file of type directory']];

        yield 'type: not a file' => [static fn(): Rule => Assert::mimeType($v, ['image/png']), 5, ['value must be a file, int given']];

        yield 'type: an upload' => [static fn(): Rule => Assert::mimeType($v, ['image/png']), new Upload(new Stream($png), null, 'a.txt', 'text/plain'), []];

        yield 'type: an upload is read by its content' => [static fn(): Rule => Assert::mimeType($v, ['text/plain']), new Upload(new Stream($png), null, 'a.txt', 'text/plain'), ['value must be a file of type text/plain']];

        yield 'type: an upload moved' => [static fn(): Rule => Assert::mimeType($v, ['image/png']), new Upload(null, null, 'a.png'), ['value must be a file of type image/png']];

        yield 'type: an upload that cannot seek' => [static fn(): Rule => Assert::mimeType($v, ['image/png']), new Upload(new Stream($png, false), null, 'a.png'), ['value must be a file of type image/png']];

        yield 'type: in a chain' => [static fn(): Rule => Assert::key('f')->mimeType(['image/png']), ['f' => $pixel], []];
    }

    /**
     * @return iterable<string, array{Closure(): Rule, mixed, list<string>}>
     */
    public static function provideExtensions(): iterable
    {
        $v = Assert::value();
        $pixel = new SplFileInfo(self::PIXEL);

        yield 'extension: holds' => [static fn(): Rule => Assert::extension($v, ['jpg', 'png']), $pixel, []];

        yield 'extension: case does not matter' => [static fn(): Rule => Assert::extension($v, ['txt']), new SplFileInfo(self::NOTE), []];

        yield 'extension: in capitals' => [static fn(): Rule => Assert::extension($v, ['PNG']), $pixel, []];

        yield 'extension: another' => [static fn(): Rule => Assert::extension($v, ['jpg', 'gif']), $pixel, ['value must be a file with the extension jpg, gif']];

        yield 'extension: the name it was sent with' => [static fn(): Rule => Assert::extension($v, ['jpg']), new Sent(self::PIXEL, 'photo.JPG'), []];

        yield 'extension: not of the path' => [static fn(): Rule => Assert::extension($v, ['png']), new Sent(self::PIXEL, 'photo.jpg'), ['value must be a file with the extension png']];

        yield 'extension: a name the next reader tells' => [static fn(): Rule => Assert::extension($v, ['txt']), new Sent(self::PIXEL, null), []];

        yield 'extension: an upload' => [static fn(): Rule => Assert::extension($v, ['png']), new Upload(null, null, 'a.png'), []];

        yield 'extension: an upload with no name' => [static fn(): Rule => Assert::extension($v, ['png']), new Upload(null, null, null), ['value must be a file with the extension png']];

        yield 'extension: none' => [static fn(): Rule => Assert::extension($v, ['', 'readme']), new Upload(null, null, 'readme'), ['value must be a file with the extension , readme']];

        yield 'extension: not a file' => [static fn(): Rule => Assert::extension($v, ['png']), 'a.png', ['value must be a file, string given']];

        yield 'extension: in a chain' => [static fn(): Rule => Assert::key('f')->extension(['png']), ['f' => $pixel], []];
    }

    public function testAnImageOfNoLimits(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('ImageSize needs a limit of the width or of the height.');
        new A\ImageSize();
    }

    /**
     * @throws RuntimeException
     */
    public function testAnUploadedImageIsReadFromItsStart(): void
    {
        $stream = new Stream((string) file_get_contents(self::WIDE));
        $stream->seek(3);

        self::assertTrue(Assert::equal(Assert::imageWidth(Assert::value()), 3)->validate(new Upload($stream, null, 'a')));
        self::assertSame(0, $stream->tell());
    }

    /**
     * @throws RuntimeException
     */
    public function testAnUploadIsReadFromItsStart(): void
    {
        $stream = new Stream((string) file_get_contents(self::PIXEL));
        $stream->seek(3);

        self::assertTrue(Assert::mimeType(Assert::value(), ['image/png'])->validate(new Upload($stream, null, 'a')));
        self::assertSame(0, $stream->tell());
    }

    /**
     * @param list<string> $expected
     *
     * @throws ValidationException
     */
    #[DataProvider('provideAttributesCases')]
    public function testAttributes(mixed $image, array $expected): void
    {
        self::assertSame($expected, self::messages(Assert::attributes(Avatar::class), ['image' => $image]));
    }

    /**
     * @return iterable<string, array{mixed, list<string>}>
     */
    public static function provideAttributesCases(): iterable
    {
        yield 'an image' => [new SplFileInfo(self::PIXEL), []];

        // a chain stops at the first rule that fails
        yield 'a text' => [new SplFileInfo(self::NOTE), ['image must be a file of type image/*']];

        yield 'an image of another name' => [new Sent(self::PIXEL, 'a.gif'), ['image must be a file with the extension png, jpg']];

        yield 'not a file' => ['a.png', ['image must be of type SplFileInfo, string given']];
    }

    /**
     * @throws ValidationException
     */
    public function testHydrate(): void
    {
        $pixel = new SplFileInfo(self::PIXEL);

        self::assertSame($pixel, Assert::hydrate(Avatar::class, ['image' => $pixel])->image);
    }

    public function testNoReaderNoNameItWasSentWith(): void
    {
        FileNames::reset();

        self::assertSame([], Assert::extension(Assert::value(), ['png'])->violations(new Sent(self::PIXEL, 'photo.jpg')));
    }

    public function testExtractKeepsFiles(): void
    {
        $sent = new Sent(self::PIXEL, 'a.png');
        $upload = new Upload(null, 1, 'a.png');

        self::assertSame(['image' => $sent], Assert::extract(new Avatar($sent)));
        self::assertSame(['files' => [$upload], 'file' => $upload], Assert::extract(new class ($upload) {
            /** @var list<Upload> */
            public array $files;

            public function __construct(public Upload $file)
            {
                $this->files = [$file];
            }
        }));
    }

    /**
     * @param Closure(): A\FileSize $attribute
     * @param list<string>          $expected
     */
    #[DataProvider('provideSizeAttributeCases')]
    public function testSizeAttribute(Closure $attribute, array $expected): void
    {
        self::assertSame($expected, self::messages($attribute()->rule(Assert::value()), new SplFileInfo(self::PIXEL)));
    }

    /**
     * @return iterable<string, array{Closure(): A\FileSize, list<string>}>
     */
    public static function provideSizeAttributeCases(): iterable
    {
        $size = (int) filesize(self::PIXEL);

        yield 'min' => [static fn(): A\FileSize => new A\FileSize(min: $size + 1), ['size of value must be greater than or equal to ' . ($size + 1)]];

        yield 'min, holds' => [static fn(): A\FileSize => new A\FileSize(min: $size), []];

        yield 'max' => [static fn(): A\FileSize => new A\FileSize(max: $size - 1), ['size of value must be less than or equal to ' . ($size - 1)]];

        yield 'both' => [static fn(): A\FileSize => new A\FileSize(1, 2), ['size of value must be greater than or equal to 1 and less than or equal to 2']];
    }

    public function testSizeNeedsALimit(): void
    {
        $this->expectException(LogicException::class);

        new A\FileSize();
    }

    public function testListsOfAttributes(): void
    {
        self::assertSame(['image/png', 'image/gif'], (new A\MimeType('image/png', 'image/gif'))->types);
        self::assertSame(['png'], (new A\Extension('png'))->extensions);
        // named arguments still make a list
        self::assertSame(['image/png', 'image/gif'], (new A\MimeType('image/png', other: 'image/gif'))->types);
        self::assertSame(['png', 'gif'], (new A\Extension('png', other: 'gif'))->extensions);
    }

    public function testTheListsAreTheParametersOfTheViolation(): void
    {
        $pixel = new SplFileInfo(self::PIXEL);

        self::assertSame([['value' => $pixel, 'types' => ['text/*']]], array_column(Assert::mimeType(Assert::value(), ['text/*'])->violations($pixel), 'parameters'));
        self::assertSame([['value' => $pixel, 'extensions' => ['gif']]], array_column(Assert::extension(Assert::value(), ['gif'])->violations($pixel), 'parameters'));
    }

    /**
     * @return list<string>
     */
    private static function messages(Rule $rule, mixed $data): array
    {
        return array_map(static fn(Violation $violation): string => $violation->message, $rule->violations($data));
    }
}
