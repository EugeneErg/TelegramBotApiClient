<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\WebApp;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Application\Exception\InvalidInitDataException;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\JoinRequestQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\WebAppQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Domain\ValueObject\BotToken;
use EugeneErg\TelegramBotApiClient\Domain\WebApp\InitData;
use EugeneErg\TelegramBotApiClient\Domain\WebApp\WebAppChat;
use EugeneErg\TelegramBotApiClient\Domain\WebApp\WebAppChatType;
use EugeneErg\TelegramBotApiClient\Domain\WebApp\WebAppUser;
use InvalidArgumentException;
use JsonException;
use LogicException;

/**
 * Checks Mini App launch data (Telegram.WebApp.initData) before the server trusts it: anyone can send
 * a request pretending to come from a Mini App, only Telegram's signature proves it.
 *
 * @see https://core.telegram.org/bots/webapps#validating-data-received-via-the-mini-app
 */
final readonly class InitDataValidator
{
    private const PRODUCTION_KEY = 'e7bf03a2fa4602af4580703d88dda5bb59f32ed8b02a56c187fe7d34caed242d';
    private const TEST_KEY = '40055058a4ee38156a06562e52eece92a771bcd8346a8c4615cb7376eddf72ec';

    /**
     * @param ?non-empty-string $publicKey
     */
    private function __construct(
        private ?string $hmacKey,
        private ?int $botId,
        private ?string $publicKey,
    ) {}

    /**
     * Checks the data with the bot's token: the way for the bot's own server.
     */
    public static function forBot(BotToken $token): self
    {
        return new self(hash_hmac('sha256', $token->value(), 'WebAppData', true), null, null);
    }

    /**
     * Checks the data without the token, with Telegram's public key: for a third party that knows only the bot id.
     * Needs ext-sodium.
     */
    public static function forThirdParty(UserId|int $botId, bool $testEnvironment = false): self
    {
        return self::withPublicKey($botId, $testEnvironment ? self::TEST_KEY : self::PRODUCTION_KEY);
    }

    /**
     * @internal for tests: Telegram's private key is not available to sign test data
     */
    public static function withPublicKey(UserId|int $botId, string $publicKeyHex): self
    {
        if (!function_exists('sodium_crypto_sign_verify_detached')) {
            throw new LogicException('Checking Mini App data without the bot token needs the sodium extension.');
        }

        $key = hex2bin($publicKeyHex);

        if ($key === false || $key === '' || strlen($key) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            throw new InvalidArgumentException('An Ed25519 public key is 32 bytes in hex.');
        }

        return new self(null, $botId instanceof UserId ? $botId->value : $botId, $key);
    }

    /**
     * @param string $initData Telegram.WebApp.initData exactly as the Mini App sent it
     * @param ?Duration $maxAge how old the data may be; pass null only if replaying old data is harmless
     *
     * @throws InvalidInitDataException
     */
    public function validate(string $initData, ?Duration $maxAge, DateTimeImmutable $now = new DateTimeImmutable()): InitData
    {
        $fields = self::fields($initData);
        $this->checkSignature($fields);

        $authDate = self::authDate($fields);

        if ($maxAge !== null && $now->getTimestamp() - $authDate->getTimestamp() > $maxAge->seconds) {
            throw InvalidInitDataException::expired($now->getTimestamp() - $authDate->getTimestamp(), $maxAge->seconds);
        }

        try {
            return new InitData(
                $authDate,
                isset($fields['query_id']) ? new WebAppQueryId($fields['query_id']) : null,
                isset($fields['chat_join_request_query_id']) ? new JoinRequestQueryId($fields['chat_join_request_query_id']) : null,
                isset($fields['user']) ? self::user(self::json($fields['user'], 'user')) : null,
                isset($fields['receiver']) ? self::user(self::json($fields['receiver'], 'receiver')) : null,
                isset($fields['chat']) ? self::chat(self::json($fields['chat'], 'chat')) : null,
                isset($fields['chat_type']) ? self::chatType($fields['chat_type']) : null,
                $fields['chat_instance'] ?? null,
                $fields['start_param'] ?? null,
                isset($fields['can_send_after']) ? Duration::seconds(self::integer($fields['can_send_after'], 'can_send_after')) : null,
                $fields,
            );
        } catch (InvalidArgumentException $exception) {
            throw InvalidInitDataException::malformed($exception->getMessage());
        }
    }

    /**
     * @return array<string, string>
     */
    private static function fields(string $initData): array
    {
        $fields = [];

        foreach (explode('&', $initData) as $pair) {
            if ($pair === '') {
                continue;
            }

            [$key, $value] = array_pad(explode('=', $pair, 2), 2, '');
            $key = urldecode($key);

            if (array_key_exists($key, $fields)) {
                throw InvalidInitDataException::malformed(sprintf('field "%s" is repeated.', $key));
            }

            $fields[$key] = urldecode($value);
        }

        return $fields;
    }

    /**
     * @param array<string, string> $fields
     */
    private function checkSignature(array $fields): void
    {
        if ($this->hmacKey !== null) {
            $hash = $fields['hash'] ?? throw InvalidInitDataException::malformed('no hash.');
            unset($fields['hash']);
            $expected = hash_hmac('sha256', self::dataCheckString($fields), $this->hmacKey);

            if (!hash_equals($expected, strtolower($hash))) {
                throw InvalidInitDataException::signatureMismatch();
            }

            return;
        }

        $signature = self::base64Url($fields['signature'] ?? throw InvalidInitDataException::malformed('no signature.'));
        unset($fields['hash'], $fields['signature']);
        $message = $this->botId . ":WebAppData\n" . self::dataCheckString($fields);

        if (
            $signature === null
            || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES
            || $this->publicKey === null
            || !sodium_crypto_sign_verify_detached($signature, $message, $this->publicKey)
        ) {
            throw InvalidInitDataException::signatureMismatch();
        }
    }

    /**
     * @param array<string, string> $fields
     */
    private static function dataCheckString(array $fields): string
    {
        ksort($fields, SORT_STRING);
        $lines = [];

        foreach ($fields as $key => $value) {
            $lines[] = $key . '=' . $value;
        }

        return implode("\n", $lines);
    }

    private static function base64Url(string $value): ?string
    {
        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }

    /**
     * @param array<string, string> $fields
     */
    private static function authDate(array $fields): DateTimeImmutable
    {
        $timestamp = self::integer($fields['auth_date'] ?? throw InvalidInitDataException::malformed('no auth_date.'), 'auth_date');

        return (new DateTimeImmutable())->setTimestamp($timestamp);
    }

    private static function integer(string $value, string $field): int
    {
        if (preg_match('/^\d+$/D', $value) !== 1) {
            throw InvalidInitDataException::malformed(sprintf('%s is not a number.', $field));
        }

        return (int) $value;
    }

    /**
     * @return array<string, mixed>
     */
    private static function json(string $value, string $field): array
    {
        try {
            $decoded = json_decode($value, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw InvalidInitDataException::malformed(sprintf('%s is not JSON.', $field));
        }

        if (!is_array($decoded) || array_is_list($decoded)) {
            throw InvalidInitDataException::malformed(sprintf('%s is not an object.', $field));
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    /**
     * @param array<string, mixed> $user
     */
    private static function user(array $user): WebAppUser
    {
        $id = $user['id'] ?? null;
        $firstName = $user['first_name'] ?? null;

        if (!is_int($id) || !is_string($firstName)) {
            throw InvalidInitDataException::malformed('a user has no id or first name.');
        }

        return new WebAppUser(
            new UserId($id),
            $firstName,
            self::optionalString($user, 'last_name'),
            ($username = self::optionalString($user, 'username')) === null ? null : new ChatUsername($username),
            self::optionalString($user, 'language_code'),
            ($user['is_bot'] ?? false) === true,
            ($user['is_premium'] ?? false) === true,
            ($user['added_to_attachment_menu'] ?? false) === true,
            ($user['allows_write_to_pm'] ?? false) === true,
            ($photo = self::optionalString($user, 'photo_url')) === null ? null : new Url($photo),
        );
    }

    /**
     * @param array<string, mixed> $chat
     */
    private static function chat(array $chat): WebAppChat
    {
        $id = $chat['id'] ?? null;
        $type = $chat['type'] ?? null;
        $title = $chat['title'] ?? null;

        if (!is_int($id) || !is_string($type) || !is_string($title)) {
            throw InvalidInitDataException::malformed('a chat has no id, type or title.');
        }

        return new WebAppChat(
            new ChatId($id),
            self::chatType($type),
            $title,
            ($username = self::optionalString($chat, 'username')) === null ? null : new ChatUsername($username),
            ($photo = self::optionalString($chat, 'photo_url')) === null ? null : new Url($photo),
        );
    }

    /**
     * A kind Telegram adds later must not make genuine data invalid: it stays in InitData::$fields.
     */
    private static function chatType(string $type): ?WebAppChatType
    {
        return WebAppChatType::tryFrom($type);
    }

    /**
     * @param array<string, mixed> $object
     */
    private static function optionalString(array $object, string $key): ?string
    {
        $value = $object[$key] ?? null;

        if ($value !== null && !is_string($value)) {
            throw InvalidInitDataException::malformed(sprintf('%s is not a string.', $key));
        }

        return $value;
    }
}
