<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

use finfo;
use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;
use SplFileInfo;

/**
 * What the rules of files read of a file: an SplFileInfo (an uploaded file of Symfony or Laravel is one) or an
 * uploaded file of PSR-7, which needs no package installed to be told apart.
 *
 * @internal
 */
final class Files
{
    /** The bytes the type of a file of PSR-7 is told by: its stream is read no further. */
    private const int HEAD = 8192;

    public static function is(mixed $value): bool
    {
        // instanceof of an interface that is not installed is false, not an error
        return $value instanceof SplFileInfo || $value instanceof UploadedFileInterface;
    }

    /**
     * The size in bytes; null when the file cannot tell it.
     */
    public static function size(SplFileInfo|UploadedFileInterface $file): ?int
    {
        try {
            $size = $file->getSize();
        } catch (RuntimeException) {
            return null;
        }

        return $size === false ? null : $size;
    }

    /**
     * The name the file was sent with (an uploaded file of PSR-7 tells it, one of a framework by the reader its
     * adapter added to FileNames), or the name of the file.
     */
    public static function name(SplFileInfo|UploadedFileInterface $file): string
    {
        return match (true) {
            $file instanceof UploadedFileInterface => $file->getClientFilename() ?? '',
            default => FileNames::of($file) ?? $file->getFilename(),
        };
    }

    /**
     * The media type by the content of the file, not by what the client said; null when it cannot be read.
     */
    public static function type(SplFileInfo|UploadedFileInterface $file): ?string
    {
        $info = new finfo(FILEINFO_MIME_TYPE);

        if ($file instanceof SplFileInfo) {
            $type = $file->isFile() && $file->isReadable() ? $info->file($file->getPathname()) : false;

            return $type === false ? null : $type;
        }

        try {
            $stream = $file->getStream();
            $stream->rewind();
            $head = $stream->read(self::HEAD);
            $stream->rewind();
        } catch (RuntimeException) {
            return null;
        }

        $type = $info->buffer($head);

        return $type === false ? null : $type;
    }

    /**
     * The width and the height of an image in pixels; null of a file that is none PHP can read, or cannot be read.
     *
     * @return null|array{int, int}
     */
    public static function image(SplFileInfo|UploadedFileInterface $file): ?array
    {
        if ($file instanceof SplFileInfo) {
            // PHP tells by a warning too that there is no file, or none it can read
            $size = @getimagesize($file->getPathname());

            return $size === false ? null : [$size[0], $size[1]];
        }

        try {
            $stream = $file->getStream();
            $stream->rewind();
            $content = $stream->getContents();
            $stream->rewind();
        } catch (RuntimeException) {
            return null;
        }

        $size = @getimagesizefromstring($content);

        return $size === false ? null : [$size[0], $size[1]];
    }

    /**
     * Whether a media type is one of the list: "image/*" takes every image; case does not matter.
     *
     * @param list<string> $types
     */
    public static function typeIn(string $type, array $types): bool
    {
        // the type of finfo is in small letters already
        foreach ($types as $expected) {
            $expected = strtolower($expected);

            // "image/*" takes what starts with "image/"
            if ($expected === $type || (str_ends_with($expected, '/*') && str_starts_with($type, substr($expected, 0, -1)))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the name ends with one of the extensions (without the dot); case does not matter.
     *
     * @param list<string> $extensions
     */
    public static function extensionIn(string $name, array $extensions): bool
    {
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        return $extension !== '' && \in_array($extension, array_map(strtolower(...), $extensions), true);
    }
}
