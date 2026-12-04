<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Forum\ForumTopic;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Forum\TopicIconColor;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerFile;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageThreadId;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;

/**
 * Topics of forum supergroups. A null topic means the General topic.
 *
 * @throws TelegramExceptionInterface from every method
 *
 * @internal
 */
interface ForumGateway
{
    public function create(ChatReference $chat, string $name, ?TopicIconColor $color, ?CustomEmojiId $icon): ForumTopic;

    public function rename(ChatReference $chat, ?MessageThreadId $topic, string $name): void;

    public function setIcon(ChatReference $chat, MessageThreadId $topic, ?CustomEmojiId $icon): void;

    public function close(ChatReference $chat, ?MessageThreadId $topic): void;

    public function reopen(ChatReference $chat, ?MessageThreadId $topic): void;

    public function delete(ChatReference $chat, MessageThreadId $topic): void;

    public function unpinAll(ChatReference $chat, ?MessageThreadId $topic): void;

    public function hideGeneral(ChatReference $chat): void;

    public function unhideGeneral(ChatReference $chat): void;

    /**
     * @return list<StickerFile>
     */
    public function iconStickers(): array;
}
