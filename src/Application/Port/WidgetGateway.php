<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetId;
use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetQueryId;

/**
 * @internal
 */
interface WidgetGateway
{
    /**
     * @throws TelegramExceptionInterface
     */
    public function answer(WidgetQueryId $query, ?string $data): void;

    /**
     * @param ?string $publicData null keeps it, '' removes it
     * @param ?string $chatData null keeps it, '' removes it
     *
     * @throws TelegramExceptionInterface
     */
    public function editData(ChatMessage|InlineMessageId $message, ?string $publicData, ?string $chatData): void;

    /**
     * @throws TelegramExceptionInterface
     */
    public function editSharedData(WidgetId $widget, string $publicData, ?Duration $cacheTime): void;
}
