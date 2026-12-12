<?php

declare(strict_types=1);

namespace EugeneErg\Assert\Attributes;

/**
 * How the keys of the data are written, for #[Keys]: from a property $userId, "user_id", "user-id" or "UserId".
 */
enum KeyCase
{
    case Snake;
    case Kebab;
    case Pascal;

    /**
     * The key of a property name: words split where a capital starts one, "HTTPServer" is "http_server".
     */
    public function of(string $name): string
    {
        if ($this === self::Pascal) {
            return ucfirst($name);
        }

        $separator = $this === self::Snake ? '_' : '-';

        return strtolower((string) preg_replace('/(?<=[a-z0-9])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])/', $separator, $name));
    }
}
