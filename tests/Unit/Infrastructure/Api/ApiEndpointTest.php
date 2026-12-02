<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Api;

use EugeneErg\TelegramBotApiClient\Domain\ValueObject\BotToken;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\ApiEndpoint;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ApiEndpointTest extends TestCase
{
    public function testDefaultUrls(): void
    {
        $endpoint = new ApiEndpoint(BotToken::fromString(Fixtures::TOKEN));

        self::assertSame('https://api.telegram.org/bot' . Fixtures::TOKEN . '/sendMessage', $endpoint->methodUrl('sendMessage'));
        self::assertSame(
            'https://api.telegram.org/file/bot' . Fixtures::TOKEN . '/photos/file%20name.jpg',
            $endpoint->fileUrl('photos/file name.jpg'),
        );
    }

    public function testTestEnvironmentAndCustomServer(): void
    {
        $endpoint = new ApiEndpoint(BotToken::fromString('1:abc'), 'http://localhost:8081/', true);

        self::assertSame('http://localhost:8081/bot1:abc/test/getMe', $endpoint->methodUrl('getMe'));
        self::assertSame('http://localhost:8081/file/bot1:abc/test/a/b.ogg', $endpoint->fileUrl('/a/b.ogg'));
    }

    /**
     * @return iterable<array{string}>
     */
    public static function invalidBaseUrls(): iterable
    {
        yield ['api.telegram.org'];
        yield ['ftp://api.telegram.org'];
        yield ['https://api.telegram.org?x=1'];
        yield ["https://api.telegram.org\n"];
        yield ['https://'];
    }

    #[DataProvider('invalidBaseUrls')]
    public function testRejectsInvalidBaseUrl(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ApiEndpoint(BotToken::fromString('1:abc'), $url);
    }
}
