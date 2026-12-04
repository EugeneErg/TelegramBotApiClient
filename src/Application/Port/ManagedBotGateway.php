<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Bot\BotToken;
use EugeneErg\TelegramBotApiClient\Domain\Bot\Managed\ManagedBotAccess;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;

/**
 * @internal
 */
interface ManagedBotGateway
{
    /**
     * @throws TelegramExceptionInterface
     */
    public function token(UserId $bot): BotToken;

    /**
     * @throws TelegramExceptionInterface
     */
    public function replaceToken(UserId $bot): BotToken;

    /**
     * @throws TelegramExceptionInterface
     */
    public function access(UserId $bot): ManagedBotAccess;

    /**
     * @param list<UserId> $users
     *
     * @throws TelegramExceptionInterface
     */
    public function setAccess(UserId $bot, bool $restricted, array $users): void;
}
