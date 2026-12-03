<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use EugeneErg\TelegramBotApiClient\Application\Port\WidgetGateway;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetId;
use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetQueryId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\UserMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;

/**
 * @internal
 */
final readonly class WidgetAdapter implements WidgetGateway
{
    public function __construct(private RawClientInterface $client, private UserMapper $users) {}

    public function answer(WidgetQueryId $query, ?string $data): void
    {
        $this->client->call(new M\AnswerWidgetQuery($query->value, $data));
    }

    public function editData(ChatMessage|InlineMessageId $message, ?string $publicData, ?string $chatData): void
    {
        $this->client->call(new M\EditMessageWidgetData(...[
            ...($message instanceof ChatMessage
                ? ['chatId' => $this->users->chat($message->chat), 'messageId' => $message->messageId->value]
                : ['inlineMessageId' => $message->value]),
            'publicData' => $publicData,
            'chatData' => $chatData,
        ]));
    }

    public function editSharedData(WidgetId $widget, string $publicData, ?Duration $cacheTime): void
    {
        $this->client->call(new M\EditSharedWidgetData($widget->value, $publicData, $cacheTime?->seconds));
    }
}
