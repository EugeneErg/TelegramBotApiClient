<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;

/**
 * @internal
 */
interface CallbackGateway
{
    /**
     * @param ?string $text notification shown to the user, 0-200 characters
     * @param bool $alert show the text as an alert instead of a notification at the top of the chat
     * @param ?Url $url URL to open, e.g. a game URL or t.me/your_bot?start=XXXX
     * @param ?Duration $cacheTime how long the answer may be cached on the client
     *
     * @throws TelegramExceptionInterface
     */
    public function answer(CallbackQueryId $query, ?string $text, bool $alert, ?Url $url, ?Duration $cacheTime): void;
}
