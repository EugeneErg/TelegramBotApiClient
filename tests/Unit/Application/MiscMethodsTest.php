<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use Closure;
use EugeneErg\TelegramBotApiClient\Domain\Passport\DataFieldError;
use EugeneErg\TelegramBotApiClient\Domain\Passport\FilesError;
use EugeneErg\TelegramBotApiClient\Domain\Passport\FrontSideError;
use EugeneErg\TelegramBotApiClient\Domain\Passport\PassportElementType;
use EugeneErg\TelegramBotApiClient\Domain\Passport\ReverseSideError;
use EugeneErg\TelegramBotApiClient\Domain\Passport\UnspecifiedError;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MiscMethodsTest extends TestCase
{
    public function testShareThemeBackdropsAndPersonalChat(): void
    {
        $client = new FakeRawClient(static fn(MethodInterface $method): mixed => match (true) {
            $method instanceof M\GetChatShareThemeBackdrops => Wire::hydrate(['backdrops' => [[
                'id' => 3, 'name' => 'Ночь', 'colors' => ['center_color' => 0x112233, 'edge_color' => 0x000000, 'symbol_color' => 0xFFFFFF, 'text_color' => 0xEEEEEE],
            ]]], W\ChatShareThemeBackdrops::class),
            $method instanceof M\GetUserPersonalChatMessages => [Wire::hydrate(Fixtures::message(1, ['text' => 'пост']), W\Message::class)],
            default => true,
        });
        $bot = Gateways::bot($client);

        $backdrops = $bot->shareThemeBackdrops();
        self::assertSame('Ночь', $backdrops[0]->name);
        self::assertSame(0x112233, $backdrops[0]->colors->center);

        $messages = $bot->user(7)->personalChatMessages(5);
        self::assertSame('пост', (string) $messages[0]->text());
        self::assertEquals(new M\GetUserPersonalChatMessages(7, 5), $client->lastCall());

        $this->expectException(InvalidArgumentException::class);
        $bot->user(7)->personalChatMessages(21);
    }

    public function testPassportErrors(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);

        Gateways::bot($client)->user(7)->setPassportErrors([
            new DataFieldError(PassportElementType::Passport, 'expiry_date', 'aGFzaA==', 'Срок истёк'),
            new FrontSideError(PassportElementType::DriverLicense, 'ZmlsZQ==', 'Размыто'),
            new FilesError(PassportElementType::UtilityBill, ['YQ==', 'Yg=='], 'Нужен свежий счёт'),
            new UnspecifiedError(PassportElementType::Email, 'ZQ==', 'Проверьте почту'),
        ]);

        self::assertEquals(new M\SetPassportDataErrors(7, [
            new W\PassportElementErrorDataField('passport', 'expiry_date', 'aGFzaA==', 'Срок истёк'),
            new W\PassportElementErrorFrontSide('driver_license', 'ZmlsZQ==', 'Размыто'),
            new W\PassportElementErrorFiles('utility_bill', ['YQ==', 'Yg=='], 'Нужен свежий счёт'),
            new W\PassportElementErrorUnspecified('email', 'ZQ==', 'Проверьте почту'),
        ]), $client->lastCall());
    }

    /**
     * @return iterable<string, array{Closure(): mixed}>
     */
    public static function invalidPassportErrors(): iterable
    {
        yield 'reverse side of a passport' => [static fn(): ReverseSideError => new ReverseSideError(PassportElementType::Passport, 'h', 'm')];
        yield 'data field of a bill' => [static fn(): DataFieldError => new DataFieldError(PassportElementType::UtilityBill, 'f', 'h', 'm')];
        yield 'scans of an identity card' => [static fn(): FilesError => new FilesError(PassportElementType::IdentityCard, ['h'], 'm')];
        yield 'no scans' => [static fn(): FilesError => new FilesError(PassportElementType::UtilityBill, [], 'm')];
        yield 'no errors at all' => [static function (): bool {
            Gateways::bot(new FakeRawClient())->user(7)->setPassportErrors([]);

            return true;
        }];
    }

    /**
     * @param Closure(): mixed $create
     */
    #[DataProvider('invalidPassportErrors')]
    public function testPassportErrorsAreChecked(Closure $create): void
    {
        $this->expectException(InvalidArgumentException::class);
        $create();
    }
}
