<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use DateInterval;
use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackData;
use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\RemoteFile;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\InputFieldPlaceholder;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateId;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSecret;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValueObjectTest extends TestCase
{
    public function testUsernameAcceptsLeadingAt(): void
    {
        $username = new ChatUsername('@Telegram_Bot');

        self::assertSame('Telegram_Bot', $username->value);
        self::assertSame('@Telegram_Bot', $username->withAt());
        self::assertTrue($username->equals(new ChatUsername('telegram_bot')));
    }

    /**
     * @return iterable<array{string}>
     */
    public static function invalidUsernames(): iterable
    {
        yield ['abc'];
        yield ['1abcde'];
        yield ['with space'];
        yield ['@' . str_repeat('a', 33)];
        yield ["name\n"];
    }

    #[DataProvider('invalidUsernames')]
    public function testRejectsInvalidUsername(string $username): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ChatUsername($username);
    }

    public function testIdentifiersCompareByKindAndValue(): void
    {
        self::assertTrue((new FileId('a'))->equals(new FileId('a')));
        self::assertFalse((new FileId('a'))->equals(new CallbackQueryId('a')));
        self::assertTrue((new MessageId(5))->equals(new MessageId(5)));
        self::assertFalse((new MessageId(5))->equals(new UpdateId(5)));
        self::assertTrue((new ChatId(-100))->equals(new ChatId(-100)));
    }

    public function testStringIdentifierMustNotBeEmpty(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new FileId('');
    }

    public function testDuration(): void
    {
        self::assertSame(90, Duration::fromInterval(new DateInterval('PT1M30S'))->seconds);
        self::assertSame(86400, Duration::fromInterval(new DateInterval('P1D'))->seconds);
        self::assertSame(120, Duration::minutes(2)->seconds);
        self::assertSame(45, Duration::seconds(45)->toInterval()->s);
        self::assertTrue(Duration::seconds(60)->equals(Duration::minutes(1)));
    }

    public function testDurationRejectsVariableLengthIntervals(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Duration::fromInterval(new DateInterval('P1M'));
    }

    public function testDurationRejectsNegativeValues(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Duration::seconds(-1);
    }

    public function testUrl(): void
    {
        self::assertTrue((new Url('https://t.me/x'))->isHttps());
        self::assertFalse((new Url('tg://user?id=1'))->isHttps());
    }

    /**
     * @return iterable<array{string}>
     */
    public static function invalidUrls(): iterable
    {
        yield ['ftp://example.com'];
        yield ['example.com'];
        yield ['javascript:alert(1)'];
        yield ['https://exa mple.com'];
    }

    #[DataProvider('invalidUrls')]
    public function testRejectsInvalidUrl(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Url($url);
    }

    public function testRemoteFileNeedsHttp(): void
    {
        $this->expectException(InvalidArgumentException::class);

        RemoteFile::fromString('tg://resolve?domain=x');
    }

    public function testGeoPointRange(): void
    {
        self::assertSame(55.75, (new GeoPoint(55.75, 37.62))->latitude);

        $this->expectException(InvalidArgumentException::class);
        new GeoPoint(91, 0);
    }

    public function testCallbackDataIsLimitedInBytes(): void
    {
        self::assertSame(64, strlen((new CallbackData(str_repeat('a', 64)))->value));

        $this->expectException(InvalidArgumentException::class);
        new CallbackData(str_repeat('ж', 33));
    }

    public function testPlaceholderIsLimitedInCharacters(): void
    {
        self::assertSame(64, mb_strlen((new InputFieldPlaceholder(str_repeat('ж', 64)))->value));

        $this->expectException(InvalidArgumentException::class);
        new InputFieldPlaceholder('');
    }

    public function testWebhookSecret(): void
    {
        $secret = WebhookSecret::generate();

        self::assertTrue($secret->matches($secret->value));
        self::assertFalse($secret->matches(null));
        self::assertFalse($secret->matches('other'));

        $this->expectException(InvalidArgumentException::class);
        new WebhookSecret('with space');
    }
}
