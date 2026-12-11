<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ShareTheme\ShareThemeBackdrop;
use EugeneErg\TelegramBotApiClient\Domain\User\BotProfile;
use EugeneErg\TelegramBotApiClient\Exception\TelegramExceptionInterface;

/**
 * @internal
 */
interface BotGateway
{
    /**
     * @throws TelegramExceptionInterface
     */
    public function me(): BotProfile;

    /**
     * @throws TelegramExceptionInterface
     */
    public function logOut(): void;

    /**
     * @throws TelegramExceptionInterface
     */
    public function close(): void;

    /**
     * @throws TelegramExceptionInterface
     *
     * @return list<ShareThemeBackdrop>
     */
    public function shareThemeBackdrops(): array;
}
