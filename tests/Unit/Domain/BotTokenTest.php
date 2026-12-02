<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use EugeneErg\TelegramBotApiClient\Domain\ValueObject\BotToken;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BotTokenTest extends TestCase
{
    public function testParsesBotId(): void
    {
        $token = BotToken::fromString(Fixtures::TOKEN);

        self::assertSame(123456, $token->botId());
        self::assertSame(Fixtures::TOKEN, $token->value());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidTokens(): iterable
    {
        yield 'empty' => [''];
        yield 'no colon' => ['123456AAH'];
        yield 'no id' => [':AAH'];
        yield 'no secret' => ['123456:'];
        yield 'slash' => ['123456:abc/def'];
        yield 'whitespace' => ["123456:abc\n"];
    }

    #[DataProvider('invalidTokens')]
    public function testRejectsMalformedToken(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);

        BotToken::fromString($value);
    }

    public function testRedactsTokenInText(): void
    {
        $token = BotToken::fromString(Fixtures::TOKEN);

        self::assertSame(
            'Failed https://api.telegram.org/bot123456:***/getMe',
            $token->redact('Failed https://api.telegram.org/bot' . Fixtures::TOKEN . '/getMe'),
        );
    }

    public function testDoesNotExposeSecretInDump(): void
    {
        $dump = print_r(BotToken::fromString(Fixtures::TOKEN), true);

        self::assertStringNotContainsString('AAHdq', $dump);
    }

    public function testEquality(): void
    {
        self::assertTrue(BotToken::fromString(Fixtures::TOKEN)->equals(BotToken::fromString(Fixtures::TOKEN)));
        self::assertFalse(BotToken::fromString(Fixtures::TOKEN)->equals(BotToken::fromString('1:other')));
    }
}
