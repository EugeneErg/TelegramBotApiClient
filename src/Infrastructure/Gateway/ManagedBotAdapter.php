<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use EugeneErg\TelegramBotApiClient\Application\Port\ManagedBotGateway;
use EugeneErg\TelegramBotApiClient\Domain\Bot\Managed\ManagedBotAccess;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Domain\ValueObject\BotToken;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound\UserMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;
use InvalidArgumentException;

/**
 * @internal
 */
final readonly class ManagedBotAdapter implements ManagedBotGateway
{
    public function __construct(private RawClientInterface $client, private UserMapper $users) {}

    public function token(UserId $bot): BotToken
    {
        return self::parse($this->client->call(new M\GetManagedBotToken($bot->value)));
    }

    public function replaceToken(UserId $bot): BotToken
    {
        return self::parse($this->client->call(new M\ReplaceManagedBotToken($bot->value)));
    }

    public function access(UserId $bot): ManagedBotAccess
    {
        $settings = $this->client->call(new M\GetManagedBotAccessSettings($bot->value));

        return new ManagedBotAccess($settings->isAccessRestricted, array_map($this->users->user(...), $settings->addedUsers ?? []));
    }

    public function setAccess(UserId $bot, bool $restricted, array $users): void
    {
        $this->client->call(new M\SetManagedBotAccessSettings(
            $bot->value,
            $restricted,
            $restricted ? array_map(static fn(UserId $user): int => $user->value, $users) : null,
        ));
    }

    private static function parse(string $token): BotToken
    {
        try {
            return BotToken::fromString($token);
        } catch (InvalidArgumentException $exception) {
            throw MappingException::because('Telegram returned an invalid bot token.', $exception);
        }
    }
}
