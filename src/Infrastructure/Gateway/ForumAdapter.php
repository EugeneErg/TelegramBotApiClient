<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use EugeneErg\TelegramBotApiClient\Application\Port\ForumGateway;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Forum\ForumTopic;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Forum\TopicIconColor;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageThreadId;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound\FileMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\UserMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;

/**
 * @internal
 */
final readonly class ForumAdapter implements ForumGateway
{
    public function __construct(
        private RawClientInterface $client,
        private UserMapper $users,
        private FileMapper $files,
    ) {}

    public function create(ChatReference $chat, string $name, ?TopicIconColor $color, ?CustomEmojiId $icon): ForumTopic
    {
        $topic = $this->client->call(new M\CreateForumTopic($this->users->chat($chat), $name, $color?->value, $icon?->value));

        return new ForumTopic(
            new MessageThreadId($topic->messageThreadId),
            $topic->name,
            TopicIconColor::tryFrom($topic->iconColor),
            $topic->iconCustomEmojiId === null || $topic->iconCustomEmojiId === '' ? null : new CustomEmojiId($topic->iconCustomEmojiId),
            $topic->isNameImplicit ?? false,
        );
    }

    public function rename(ChatReference $chat, ?MessageThreadId $topic, string $name): void
    {
        $this->client->call($topic === null
            ? new M\EditGeneralForumTopic($this->users->chat($chat), $name)
            : new M\EditForumTopic($this->users->chat($chat), $topic->value, name: $name));
    }

    public function setIcon(ChatReference $chat, MessageThreadId $topic, ?CustomEmojiId $icon): void
    {
        // An empty string removes the icon.
        $this->client->call(new M\EditForumTopic($this->users->chat($chat), $topic->value, iconCustomEmojiId: $icon->value ?? ''));
    }

    public function close(ChatReference $chat, ?MessageThreadId $topic): void
    {
        $this->client->call($topic === null
            ? new M\CloseGeneralForumTopic($this->users->chat($chat))
            : new M\CloseForumTopic($this->users->chat($chat), $topic->value));
    }

    public function reopen(ChatReference $chat, ?MessageThreadId $topic): void
    {
        $this->client->call($topic === null
            ? new M\ReopenGeneralForumTopic($this->users->chat($chat))
            : new M\ReopenForumTopic($this->users->chat($chat), $topic->value));
    }

    public function delete(ChatReference $chat, MessageThreadId $topic): void
    {
        $this->client->call(new M\DeleteForumTopic($this->users->chat($chat), $topic->value));
    }

    public function unpinAll(ChatReference $chat, ?MessageThreadId $topic): void
    {
        $this->client->call($topic === null
            ? new M\UnpinAllGeneralForumTopicMessages($this->users->chat($chat))
            : new M\UnpinAllForumTopicMessages($this->users->chat($chat), $topic->value));
    }

    public function hideGeneral(ChatReference $chat): void
    {
        $this->client->call(new M\HideGeneralForumTopic($this->users->chat($chat)));
    }

    public function unhideGeneral(ChatReference $chat): void
    {
        $this->client->call(new M\UnhideGeneralForumTopic($this->users->chat($chat)));
    }

    public function iconStickers(): array
    {
        return array_map($this->files->sticker(...), $this->client->call(new M\GetForumTopicIconStickers()));
    }
}
