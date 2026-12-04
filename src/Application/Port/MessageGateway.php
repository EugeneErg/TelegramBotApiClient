<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatAction;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ReplyMarkup;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Draft\DraftId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Ephemeral\EphemeralMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\LinkPreviewOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageThreadId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\Album;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\AnimationMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\AudioMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ChecklistMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\DocumentMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\LiveLocationUpdate;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\LivePhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\OutgoingContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\SendOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VideoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Reaction\Reaction;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMessage;
use EugeneErg\TelegramBotApiClient\Domain\Poll\Poll;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;

/**
 * Sending and changing messages.
 *
 * Edits address a message in a chat ({@see ChatMessage}) or a message sent in inline mode
 * ({@see InlineMessageId}); Telegram returns the edited message only for the former.
 *
 * @internal
 */
interface MessageGateway
{
    /**
     * @throws TelegramExceptionInterface
     */
    public function send(OutgoingContent $content, ChatReference $to, ?ReplyMarkup $markup, SendOptions $options): Message;

    /**
     * @throws TelegramExceptionInterface
     *
     * @return non-empty-list<Message>
     */
    public function sendAlbum(Album $album, ChatReference $to, SendOptions $options): array;

    /**
     * @throws TelegramExceptionInterface
     */
    public function forward(ChatMessage $message, ChatReference $to, SendOptions $options, ?Duration $videoStartAt = null): Message;

    /**
     * Sends a copy without the link to the original message.
     *
     * @param ?MessageText $caption new caption for media; the original caption is kept when null
     *
     * @throws TelegramExceptionInterface
     */
    public function copy(ChatMessage $message, ChatReference $to, ?MessageText $caption, ?ReplyMarkup $markup, SendOptions $options, ?Duration $videoStartAt = null): MessageId;

    /**
     * @throws TelegramExceptionInterface
     *
     * @return ($target is ChatMessage ? Message : null)
     */
    public function editText(
        ChatMessage|InlineMessageId|EphemeralMessage $target,
        MessageText|RichMessage $text,
        ?LinkPreviewOptions $linkPreview,
        ?InlineKeyboard $keyboard,
        ?BusinessConnectionId $businessConnectionId,
    ): ?Message;

    /**
     * @param ?MessageText $caption null removes the caption
     *
     * @throws TelegramExceptionInterface
     *
     * @return ($target is ChatMessage ? Message : null)
     */
    public function editCaption(
        ChatMessage|InlineMessageId|EphemeralMessage $target,
        ?MessageText $caption,
        bool $captionAboveMedia,
        ?InlineKeyboard $keyboard,
        ?BusinessConnectionId $businessConnectionId,
    ): ?Message;

    /**
     * @param ?InlineKeyboard $keyboard null removes the keyboard
     *
     * @throws TelegramExceptionInterface
     *
     * @return ($target is ChatMessage ? Message : null)
     */
    public function editKeyboard(
        ChatMessage|InlineMessageId|EphemeralMessage $target,
        ?InlineKeyboard $keyboard,
        ?BusinessConnectionId $businessConnectionId,
    ): ?Message;

    /**
     * Closes a poll sent by the bot and returns its final state.
     *
     * @throws TelegramExceptionInterface
     */
    /**
     * @param list<MessageId> $messages
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<MessageId>
     */
    public function forwardMany(ChatReference $from, array $messages, ChatReference $to, SendOptions $options): array;

    /**
     * @param list<MessageId> $messages
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<MessageId>
     */
    public function copyMany(ChatReference $from, array $messages, ChatReference $to, bool $removeCaptions, SendOptions $options): array;

    /**
     * @throws TelegramExceptionInterface
     */
    public function editMedia(
        ChatMessage|InlineMessageId|EphemeralMessage $target,
        PhotoMessage|VideoMessage|LivePhotoMessage|AnimationMessage|AudioMessage|DocumentMessage $media,
        ?InlineKeyboard $keyboard,
        ?BusinessConnectionId $businessConnectionId,
    ): ?Message;

    /**
     * @throws TelegramExceptionInterface
     */
    public function editLiveLocation(ChatMessage|InlineMessageId $target, LiveLocationUpdate $location, ?InlineKeyboard $keyboard, ?BusinessConnectionId $businessConnectionId): ?Message;

    /**
     * @throws TelegramExceptionInterface
     */
    public function stopLiveLocation(ChatMessage|InlineMessageId $target, ?InlineKeyboard $keyboard, ?BusinessConnectionId $businessConnectionId): ?Message;

    /**
     * @throws TelegramExceptionInterface
     */
    public function react(ChatMessage $message, ?Reaction $reaction, bool $big): void;

    /**
     * @throws TelegramExceptionInterface
     */
    public function editChecklist(ChatMessage $message, ChecklistMessage $checklist, ?InlineKeyboard $keyboard, BusinessConnectionId $businessConnectionId): Message;

    public function stopPoll(ChatMessage $message, ?InlineKeyboard $keyboard, ?BusinessConnectionId $businessConnectionId): Poll;

    /**
     * @param non-empty-list<MessageId> $messages up to 100 messages of one chat
     *
     * @throws TelegramExceptionInterface
     */
    public function delete(ChatReference $chat, array $messages): void;

    /**
     * @throws TelegramExceptionInterface
     */
    public function pin(ChatMessage $message, bool $silent, ?BusinessConnectionId $businessConnectionId): void;

    /**
     * Unpins the message, or the most recent pinned message when $message is null.
     *
     * @throws TelegramExceptionInterface
     */
    public function unpin(ChatReference $chat, ?MessageId $message, ?BusinessConnectionId $businessConnectionId): void;

    /**
     * @throws TelegramExceptionInterface
     */
    public function showAction(ChatReference $chat, ChatAction $action, ?MessageThreadId $threadId, ?BusinessConnectionId $businessConnectionId): void;

    /**
     * Streams a temporary preview of a message being generated; null text shows a "Thinking..." placeholder.
     *
     * @throws TelegramExceptionInterface
     */
    public function sendDraft(ChatId $chat, DraftId $draft, ?MessageText $text, ?MessageThreadId $threadId, bool $canStop, bool $keepOnStop): void;

    /**
     * Streams a temporary preview of a rich message being generated.
     *
     * @throws TelegramExceptionInterface
     */
    public function sendRichDraft(ChatId $chat, DraftId $draft, RichMessage $message, ?MessageThreadId $threadId, bool $canStop, bool $keepOnStop): void;

    /**
     * @throws TelegramExceptionInterface
     */
    public function deleteEphemeral(EphemeralMessage $message): void;

    /**
     * @throws TelegramExceptionInterface
     */
    public function approveSuggestedPost(ChatMessage $post, ?DateTimeImmutable $publishAt): void;

    /**
     * @throws TelegramExceptionInterface
     */
    public function declineSuggestedPost(ChatMessage $post, ?string $comment): void;
}
