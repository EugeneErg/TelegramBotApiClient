<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application;

use EugeneErg\TelegramBotApiClient\Application\Port\ManagedBotGateway;
use EugeneErg\TelegramBotApiClient\Domain\Bot\Managed\ManagedBotAccess;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Domain\ValueObject\BotToken;
use InvalidArgumentException;

/**
 * A bot created by a user to be managed by this bot: $bot->managedBot($created->bot).
 *
 *     $managed = Telegram::create($bot->managedBot($created->bot)->token());
 */
final readonly class ManagedBotActions
{
    /**
     * @internal created by Bot::managedBot()
     */
    public function __construct(public UserId $bot, private ManagedBotGateway $gateway) {}

    /**
     * @throws TelegramExceptionInterface
     */
    public function token(): BotToken
    {
        return $this->gateway->token($this->bot);
    }

    /**
     * Revokes the current token and returns a new one.
     *
     * @throws TelegramExceptionInterface
     */
    public function replaceToken(): BotToken
    {
        return $this->gateway->replaceToken($this->bot);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function access(): ManagedBotAccess
    {
        return $this->gateway->access($this->bot);
    }

    /**
     * Only the owner and the given users (up to 10) can use the bot.
     *
     * @param array<mixed> $users User, UserId or int each
     *
     * @throws TelegramExceptionInterface
     */
    public function restrictAccess(array $users = []): void
    {
        Elements::check($users, 'Users with access', User::class, UserId::class, 'int');

        if (count($users) > 10) {
            throw new InvalidArgumentException('Access can be given to at most 10 users besides the owner.');
        }

        /** @var list<User|UserId|int> $users */
        $this->gateway->setAccess($this->bot, true, array_map(static fn(User|UserId|int $user): UserId => match (true) {
            $user instanceof User => $user->id,
            is_int($user) => new UserId($user),
            default => $user,
        }, array_values($users)));
    }

    /**
     * Everyone can use the bot.
     *
     * @throws TelegramExceptionInterface
     */
    public function openAccess(): void
    {
        $this->gateway->setAccess($this->bot, false, []);
    }
}
