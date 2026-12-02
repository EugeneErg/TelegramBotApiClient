<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use EugeneErg\TelegramBotApiClient\Domain\Exception\ApiException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\BadRequestException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\ChatMigratedException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\ConflictException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\ForbiddenException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\NotFoundException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\ServerErrorException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TooManyRequestsException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\UnauthorizedException;
use EugeneErg\TelegramBotApiClient\Domain\Type\ResponseParameters;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ApiExceptionTest extends TestCase
{
    /**
     * @return iterable<array{int, class-string<ApiException>}>
     */
    public static function codes(): iterable
    {
        yield [400, BadRequestException::class];
        yield [401, UnauthorizedException::class];
        yield [403, ForbiddenException::class];
        yield [404, NotFoundException::class];
        yield [409, ConflictException::class];
        yield [429, TooManyRequestsException::class];
        yield [500, ServerErrorException::class];
        yield [502, ServerErrorException::class];
        yield [418, ApiException::class];
    }

    /**
     * @param class-string<ApiException> $expected
     */
    #[DataProvider('codes')]
    public function testMapsErrorCodeToException(int $code, string $expected): void
    {
        $exception = ApiException::fromResponse('sendMessage', $code, 'Error');

        self::assertSame($expected, $exception::class);
        self::assertSame($code, $exception->getErrorCode());
        self::assertSame('sendMessage', $exception->getMethod());
        self::assertSame('Error', $exception->getDescription());
        self::assertSame('Telegram method "sendMessage" failed (' . $code . '): Error', $exception->getMessage());
    }

    public function testRetryAfterTakesPrecedence(): void
    {
        $exception = ApiException::fromResponse('sendMessage', 400, 'Flood', new ResponseParameters(retryAfter: 17));

        self::assertInstanceOf(TooManyRequestsException::class, $exception);
        self::assertSame(17, $exception->getRetryAfter());
    }

    public function testRetryAfterDefaultsToOneSecond(): void
    {
        $exception = ApiException::fromResponse('sendMessage', 429, 'Flood');

        self::assertInstanceOf(TooManyRequestsException::class, $exception);
        self::assertSame(1, $exception->getRetryAfter());
    }

    public function testChatMigration(): void
    {
        $exception = ApiException::fromResponse('sendMessage', 400, 'Migrated', new ResponseParameters(migrateToChatId: -1001234567890));

        self::assertInstanceOf(ChatMigratedException::class, $exception);
        self::assertSame(-1001234567890, $exception->getMigrateToChatId());
    }
}
