<?php

declare(strict_types=1);

namespace EugeneErg\Assert;

use Closure;
use SplFileInfo;

/**
 * The name a file was sent with, where the file keeps it apart from its path: an uploaded file of a framework is
 * stored under a temporary name. Assert knows no framework; an adapter adds how its files tell the name:
 *
 *     FileNames::add(fn (SplFileInfo $file): ?string => $file instanceof UploadedFile ? $file->getClientOriginalName() : null);
 *
 * Without one that tells, a file is named by its path. An uploaded file of PSR-7 tells its name itself.
 */
final class FileNames
{
    /** @var list<Closure(SplFileInfo): ?string> */
    private static array $readers = [];

    /**
     * @param Closure(SplFileInfo): ?string $reader the name the file was sent with; null for a file it does not know
     */
    public static function add(Closure $reader): void
    {
        self::$readers[] = $reader;
    }

    /**
     * The name the first reader that knows the file tells; null when none does.
     *
     * @internal
     */
    public static function of(SplFileInfo $file): ?string
    {
        foreach (self::$readers as $reader) {
            $name = $reader($file);

            if ($name !== null) {
                return $name;
            }
        }

        return null;
    }

    /**
     * Forget the readers added: for tests.
     */
    public static function reset(): void
    {
        self::$readers = [];
    }
}
