<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Application\Exception\InvalidInitDataException;
use EugeneErg\TelegramBotApiClient\Application\WebApp\InitDataValidator;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\ValueObject\BotToken;
use EugeneErg\TelegramBotApiClient\Domain\WebApp\WebAppChatType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InitDataValidatorTest extends TestCase
{
    /**
     * Real data signed by Telegram, from the tests of github.com/Telegram-Mini-Apps/init-data-golang.
     */
    private const SIGNED = 'query_id=AAHdF6IQAAAAAN0XohDhrOrc&user=%7B%22id%22%3A279058397%2C%22first_name%22%3A%22Vladislav%22%2C%22last_name%22%3A%22Kibenko%22%2C%22username%22%3A%22vdkfrost%22%2C%22language_code%22%3A%22ru%22%2C%22is_premium%22%3Atrue%7D&auth_date=1662771648&hash=c501b71e775f74ce10e377dea85a7ea24ecd640b223ea86dfe453e0eaed2e2b2';
    private const SIGNED_TOKEN = '5768337691:AAH5YkoiEuPk8-FZa32hStHTqXiLPtAEhx8';
    private const THIRD_PARTY = 'user=%7B%22id%22%3A279058397%2C%22first_name%22%3A%22Vladislav%20%2B%20-%20%3F%20%5C%2F%22%2C%22last_name%22%3A%22Kibenko%22%2C%22username%22%3A%22vdkfrost%22%2C%22language_code%22%3A%22ru%22%2C%22is_premium%22%3Atrue%2C%22allows_write_to_pm%22%3Atrue%2C%22photo_url%22%3A%22https%3A%5C%2F%5C%2Ft.me%5C%2Fi%5C%2Fuserpic%5C%2F320%5C%2F4FPEE4tmP3ATHa57u6MqTDih13LTOiMoKoLDRG4PnSA.svg%22%7D&chat_instance=8134722200314281151&chat_type=private&auth_date=1733584787&hash=2174df5b000556d044f3f020384e879c8efcab55ddea2ced4eb752e93e7080d6&signature=zL-ucjNyREiHDE8aihFwpfR9aggP2xiAo3NSpfe-p7IbCisNlDKlo7Kb6G4D0Ao2mBrSgEk4maLSdv6MLIlADQ';
    private const THIRD_PARTY_BOT = 7342037359;

    public function testAcceptsDataSignedByTelegram(): void
    {
        $data = InitDataValidator::forBot(BotToken::fromString(self::SIGNED_TOKEN))->validate(self::SIGNED, null);

        self::assertSame(1662771648, $data->authDate->getTimestamp());
        self::assertSame('AAHdF6IQAAAAAN0XohDhrOrc', $data->queryId?->value);
        self::assertSame(279058397, $data->user?->id->value);
        self::assertSame('Vladislav', $data->user->firstName);
        self::assertSame('vdkfrost', $data->user->username?->value);
        self::assertTrue($data->user->isPremium);
        self::assertFalse($data->user->isBot);
    }

    public function testRejectsTamperedData(): void
    {
        $this->expectExceptionObject(InvalidInitDataException::signatureMismatch());
        InitDataValidator::forBot(BotToken::fromString(self::SIGNED_TOKEN))
            ->validate(str_replace('auth_date=1662771648', 'auth_date=1662771649', self::SIGNED), null);
    }

    public function testRejectsDataOfAnotherBot(): void
    {
        $this->expectExceptionObject(InvalidInitDataException::signatureMismatch());
        InitDataValidator::forBot(BotToken::fromString('5768337692:AAH5YkoiEuPk8-FZa32hStHTqXiLPtAEhx8'))->validate(self::SIGNED, null);
    }

    public function testRejectsOldData(): void
    {
        $validator = InitDataValidator::forBot(BotToken::fromString(self::SIGNED_TOKEN));
        $now = (new DateTimeImmutable())->setTimestamp(1662771648 + 3600);

        self::assertSame(1662771648, $validator->validate(self::SIGNED, Duration::minutes(60), $now)->authDate->getTimestamp());

        $this->expectExceptionObject(InvalidInitDataException::expired(3601, 3600));
        $validator->validate(self::SIGNED, Duration::minutes(60), $now->modify('+1 second'));
    }

    public function testAcceptsDataSignedByTelegramForThirdParties(): void
    {
        $data = InitDataValidator::forThirdParty(self::THIRD_PARTY_BOT)->validate(self::THIRD_PARTY, null);

        self::assertSame(279058397, $data->user?->id->value);
        self::assertSame('Vladislav + - ? /', $data->user->firstName);
        self::assertSame('https://t.me/i/userpic/320/4FPEE4tmP3ATHa57u6MqTDih13LTOiMoKoLDRG4PnSA.svg', $data->user->photoUrl?->value);
        self::assertSame(WebAppChatType::Private, $data->chatType);
        self::assertSame('8134722200314281151', $data->chatInstance);
    }

    public function testThirdPartyCheckIsBoundToTheBot(): void
    {
        $this->expectExceptionObject(InvalidInitDataException::signatureMismatch());
        InitDataValidator::forThirdParty(self::THIRD_PARTY_BOT + 1)->validate(self::THIRD_PARTY, null);
    }

    public function testThirdPartyCheckUsesTheEnvironmentKey(): void
    {
        $this->expectExceptionObject(InvalidInitDataException::signatureMismatch());
        InitDataValidator::forThirdParty(self::THIRD_PARTY_BOT, testEnvironment: true)->validate(self::THIRD_PARTY, null);
    }

    public function testReadsEveryField(): void
    {
        $token = BotToken::fromString('123:abc');
        $data = InitDataValidator::forBot($token)->validate(self::sign($token, [
            'auth_date' => '1700000000',
            'chat' => '{"id":-100,"type":"supergroup","title":"Team","username":"team_chat","photo_url":"https://t.me/p.jpg"}',
            'chat_type' => 'supergroup',
            'chat_join_request_query_id' => 'jr1',
            'receiver' => '{"id":7,"first_name":"Ann","is_bot":true}',
            'start_param' => 'ref 42',
            'can_send_after' => '10',
            'future_field' => 'kept',
        ]), null);

        self::assertSame(-100, $data->chat?->id->value);
        self::assertSame(WebAppChatType::Supergroup, $data->chat->type);
        self::assertSame('team_chat', $data->chat->username?->value);
        self::assertSame('jr1', $data->joinRequestQueryId?->value);
        self::assertTrue($data->receiver?->isBot);
        self::assertSame('ref 42', $data->startParam);
        self::assertSame(10, $data->canSendAfter?->seconds);
        self::assertSame('kept', $data->fields['future_field'] ?? null);
    }

    public function testUnknownChatTypeDoesNotRejectGenuineData(): void
    {
        $token = BotToken::fromString('123:abc');
        $data = InitDataValidator::forBot($token)->validate(self::sign($token, ['auth_date' => '1', 'chat_type' => 'hologram']), null);

        self::assertNull($data->chatType);
        self::assertSame('hologram', $data->fields['chat_type'] ?? null);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function malformed(): iterable
    {
        yield 'empty' => [''];
        yield 'no hash' => ['auth_date=1'];
        yield 'repeated field' => ['auth_date=1&auth_date=2&hash=00'];
    }

    #[DataProvider('malformed')]
    public function testRejectsMalformedData(string $initData): void
    {
        $this->expectException(InvalidInitDataException::class);
        InitDataValidator::forBot(BotToken::fromString('123:abc'))->validate($initData, null);
    }

    public function testRejectsSignedButBrokenFields(): void
    {
        $token = BotToken::fromString('123:abc');

        $this->expectException(InvalidInitDataException::class);
        InitDataValidator::forBot($token)->validate(self::sign($token, ['auth_date' => '1', 'user' => '{"id":"7"}']), null);
    }

    /**
     * @param array<string, string> $fields
     */
    private static function sign(BotToken $token, array $fields): string
    {
        ksort($fields);
        $check = implode("\n", array_map(static fn(string $key, string $value): string => $key . '=' . $value, array_keys($fields), $fields));
        $fields['hash'] = hash_hmac('sha256', $check, hash_hmac('sha256', $token->value(), 'WebAppData', true));

        return http_build_query($fields);
    }
}
