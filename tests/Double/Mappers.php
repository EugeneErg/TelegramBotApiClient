<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Double;

use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Hydrator;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;

final class Mappers
{
    public static function messages(): Inbound\MessageMapper
    {
        $users = new Inbound\UserMapper();
        $normalizer = new Normalizer(Wire::schema());

        return new Inbound\MessageMapper(
            $users,
            new Inbound\TextMapper($users, $normalizer),
            new Inbound\FileMapper(),
            new Inbound\KeyboardMapper($normalizer),
            $normalizer,
        );
    }

    public static function updates(): Inbound\UpdateMapper
    {
        return new Inbound\UpdateMapper(new Inbound\UserMapper(), self::messages(), new Normalizer(Wire::schema()));
    }

    public static function sendMethods(): Outbound\SendMethodFactory
    {
        $users = new Outbound\UserMapper();

        return new Outbound\SendMethodFactory($users, new Outbound\TextMapper($users), new Outbound\FileMapper(), self::outKeyboards());
    }

    public static function outKeyboards(): Outbound\KeyboardMapper
    {
        return new Outbound\KeyboardMapper(new Hydrator(Wire::schema()));
    }
}
