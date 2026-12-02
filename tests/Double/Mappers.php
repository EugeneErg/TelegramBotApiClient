<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Double;

use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Mappers as Graph;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;

/**
 * The production mapper graph, shared by tests.
 */
final class Mappers
{
    private static ?Graph $graph = null;

    public static function graph(): Graph
    {
        return self::$graph ??= new Graph(Wire::schema());
    }

    public static function messages(): Inbound\MessageMapper
    {
        return self::graph()->messages();
    }

    public static function updates(): Inbound\UpdateMapper
    {
        return self::graph()->updates();
    }

    public static function polls(): Inbound\PollMapper
    {
        return self::graph()->polls();
    }

    public static function sendMethods(): Outbound\SendMethodFactory
    {
        return self::graph()->sendMethods();
    }

    public static function outKeyboards(): Outbound\KeyboardMapper
    {
        return self::graph()->outKeyboards();
    }
}
