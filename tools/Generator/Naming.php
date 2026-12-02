<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tools\Generator;

final class Naming
{
    public static function camel(string $snake): string
    {
        return lcfirst(self::pascal($snake));
    }

    public static function pascal(string $snake): string
    {
        return str_replace('_', '', ucwords($snake, '_'));
    }

    public static function constant(string $snake): string
    {
        return strtoupper($snake);
    }
}
