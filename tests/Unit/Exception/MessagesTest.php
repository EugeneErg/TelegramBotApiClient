<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Exception;

use EugeneErg\TelegramBotApiClient\Application\Exception\InvalidInitDataException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\HydrationException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\SerializationException;
use JsonException;
use PHPUnit\Framework\TestCase;

/**
 * Messages that wrap a cause say what failed first and the cause after it, keeping the cause as previous.
 */
final class MessagesTest extends TestCase
{
    public function testWrappedCausesAreNamed(): void
    {
        $cause = new JsonException('Syntax error');

        $serialization = SerializationException::fromPrevious('Unable to encode parameters as JSON', $cause);
        $hydration = HydrationException::invalidJson($cause);

        self::assertSame('Unable to encode parameters as JSON: Syntax error', $serialization->getMessage());
        self::assertSame($cause, $serialization->getPrevious());
        self::assertSame('Invalid JSON: Syntax error', $hydration->getMessage());
        self::assertSame($cause, $hydration->getPrevious());
    }

    public function testMalformedInitDataSaysWhy(): void
    {
        self::assertSame('Malformed Mini App init data: no hash.', InvalidInitDataException::malformed('no hash.')->getMessage());
    }
}
