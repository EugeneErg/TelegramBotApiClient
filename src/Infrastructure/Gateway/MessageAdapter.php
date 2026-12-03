<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Application\Port\MessageGateway;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatAction;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;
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
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound\MessageMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound\PollMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\Flag;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\KeyboardMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\ReactionMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\SendMethodFactory;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\TextMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\UnsupportedOptions;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\UserMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use InvalidArgumentException;

/**
 * @internal
 */
final readonly class MessageAdapter implements MessageGateway
{
    private const DELETE_BATCH = 100;

    private const BATCH_UNSUPPORTED = [
        UnsupportedOptions::EPHEMERAL,
        UnsupportedOptions::SUGGESTED_POST,
        UnsupportedOptions::REPLY_TO,
        UnsupportedOptions::PAID_BROADCAST,
        UnsupportedOptions::EFFECT,
        UnsupportedOptions::BUSINESS_CONNECTION,
    ];

    public function __construct(
        private RawClientInterface $client,
        private MessageMapper $messages,
        private SendMethodFactory $sendMethods,
        private UserMapper $users,
        private TextMapper $texts,
        private KeyboardMapper $keyboards,
        private PollMapper $polls,
        private ReactionMapper $reactions,
    ) {}

    public function send(OutgoingContent $content, ChatReference $to, ?ReplyMarkup $markup, SendOptions $options): Message
    {
        return $this->messages->message($this->client->call($this->sendMethods->send($content, $to, $markup, $options)));
    }

    public function sendAlbum(Album $album, ChatReference $to, SendOptions $options): array
    {
        $messages = array_map($this->messages->message(...), $this->client->call($this->sendMethods->album($album, $to, $options)));

        return $messages !== [] ? $messages : throw MappingException::because('Telegram returned no messages for the album.');
    }

    public function forward(ChatMessage $message, ChatReference $to, SendOptions $options, ?Duration $videoStartAt = null): Message
    {
        return $this->messages->message($this->client->call($this->sendMethods->forward($message, $to, $options, $videoStartAt)));
    }

    public function copy(ChatMessage $message, ChatReference $to, ?MessageText $caption, ?ReplyMarkup $markup, SendOptions $options, ?Duration $videoStartAt = null): MessageId
    {
        return new MessageId($this->client->call($this->sendMethods->copy($message, $to, $caption, $markup, $options, $videoStartAt))->messageId);
    }

    public function forwardMany(ChatReference $from, array $messages, ChatReference $to, SendOptions $options): array
    {
        UnsupportedOptions::reject($options, 'Forwarded messages', ...self::BATCH_UNSUPPORTED);

        return self::ids($this->client->call(new M\ForwardMessages(
            chatId: $this->users->chat($to),
            fromChatId: $this->users->chat($from),
            messageIds: self::sorted($messages),
            messageThreadId: $options->threadId?->value,
            directMessagesTopicId: $options->directMessagesTopic?->value,
            disableNotification: Flag::orNull($options->silent),
            protectContent: Flag::orNull($options->protectContent),
        )));
    }

    public function copyMany(ChatReference $from, array $messages, ChatReference $to, bool $removeCaptions, SendOptions $options): array
    {
        UnsupportedOptions::reject($options, 'Copied messages', ...self::BATCH_UNSUPPORTED);

        return self::ids($this->client->call(new M\CopyMessages(
            chatId: $this->users->chat($to),
            fromChatId: $this->users->chat($from),
            messageIds: self::sorted($messages),
            messageThreadId: $options->threadId?->value,
            directMessagesTopicId: $options->directMessagesTopic?->value,
            disableNotification: Flag::orNull($options->silent),
            protectContent: Flag::orNull($options->protectContent),
            removeCaption: Flag::orNull($removeCaptions),
        )));
    }

    public function editMedia(
        ChatMessage|InlineMessageId|EphemeralMessage $target,
        PhotoMessage|VideoMessage|LivePhotoMessage|AnimationMessage|AudioMessage|DocumentMessage $media,
        ?InlineKeyboard $keyboard,
        ?BusinessConnectionId $businessConnectionId,
    ): ?Message {
        if ($target instanceof EphemeralMessage) {
            $this->client->call(new M\EditEphemeralMessageMedia(...[
                ...$this->ephemeral($target),
                'media' => $this->sendMethods->media($media),
                'replyMarkup' => $keyboard === null ? null : $this->keyboards->inlineKeyboard($keyboard),
            ]));

            return null;
        }

        return $this->edited($target, $this->client->call(new M\EditMessageMedia(...[
            'businessConnectionId' => $businessConnectionId?->value,
            'media' => $this->sendMethods->media($media),
            'replyMarkup' => $keyboard === null ? null : $this->keyboards->inlineKeyboard($keyboard),
            ...$this->target($target),
        ])));
    }

    public function editLiveLocation(ChatMessage|InlineMessageId $target, LiveLocationUpdate $location, ?InlineKeyboard $keyboard, ?BusinessConnectionId $businessConnectionId): ?Message
    {
        return $this->edited($target, $this->client->call(new M\EditMessageLiveLocation(...[
            'businessConnectionId' => $businessConnectionId?->value,
            'latitude' => $location->point->latitude,
            'longitude' => $location->point->longitude,
            'livePeriod' => $location->livePeriod?->seconds,
            'horizontalAccuracy' => $location->horizontalAccuracy,
            'heading' => $location->heading,
            'proximityAlertRadius' => $location->proximityAlertRadius,
            'replyMarkup' => $keyboard === null ? null : $this->keyboards->inlineKeyboard($keyboard),
            ...$this->target($target),
        ])));
    }

    public function stopLiveLocation(ChatMessage|InlineMessageId $target, ?InlineKeyboard $keyboard, ?BusinessConnectionId $businessConnectionId): ?Message
    {
        return $this->edited($target, $this->client->call(new M\StopMessageLiveLocation(...[
            'businessConnectionId' => $businessConnectionId?->value,
            'replyMarkup' => $keyboard === null ? null : $this->keyboards->inlineKeyboard($keyboard),
            ...$this->target($target),
        ])));
    }

    public function editChecklist(ChatMessage $message, ChecklistMessage $checklist, ?InlineKeyboard $keyboard, BusinessConnectionId $businessConnectionId): Message
    {
        return $this->messages->message($this->client->call(new M\EditMessageChecklist(
            $businessConnectionId->value,
            $this->users->chat($message->chat),
            $message->messageId->value,
            $this->sendMethods->checklist($checklist),
            $keyboard === null ? null : $this->keyboards->inlineKeyboard($keyboard),
        )));
    }

    public function react(ChatMessage $message, ?Reaction $reaction, bool $big): void
    {
        $this->client->call(new M\SetMessageReaction(
            $this->users->chat($message->chat),
            $message->messageId->value,
            // An empty list removes the bot's reaction.
            $reaction === null ? [] : [$this->reactions->reaction($reaction)],
            Flag::orNull($big),
        ));
    }

    public function editText(
        ChatMessage|InlineMessageId|EphemeralMessage $target,
        MessageText|RichMessage $text,
        ?LinkPreviewOptions $linkPreview,
        ?InlineKeyboard $keyboard,
        ?BusinessConnectionId $businessConnectionId,
    ): ?Message {
        $fields = [
            ...($text instanceof RichMessage ? ['richMessage' => $this->sendMethods->richMessage($text)] : $this->texts->text($text)),
            'linkPreviewOptions' => $linkPreview === null ? null : $this->sendMethods->linkPreview($linkPreview),
            'replyMarkup' => $keyboard === null ? null : $this->keyboards->inlineKeyboard($keyboard),
        ];

        if ($target instanceof EphemeralMessage) {
            $this->client->call(new M\EditEphemeralMessageText(...[...$this->ephemeral($target), ...$fields]));

            return null;
        }

        return $this->edited($target, $this->client->call(new M\EditMessageText(...[
            'businessConnectionId' => $businessConnectionId?->value,
            ...$fields,
            ...$this->target($target),
        ])));
    }

    public function editCaption(
        ChatMessage|InlineMessageId|EphemeralMessage $target,
        ?MessageText $caption,
        bool $captionAboveMedia,
        ?InlineKeyboard $keyboard,
        ?BusinessConnectionId $businessConnectionId,
    ): ?Message {
        $fields = [
            ...$this->sendMethods->caption($caption),
            'showCaptionAboveMedia' => Flag::orNull($captionAboveMedia),
            'replyMarkup' => $keyboard === null ? null : $this->keyboards->inlineKeyboard($keyboard),
        ];

        if ($target instanceof EphemeralMessage) {
            $this->client->call(new M\EditEphemeralMessageCaption(...[...$this->ephemeral($target), ...$fields]));

            return null;
        }

        return $this->edited($target, $this->client->call(new M\EditMessageCaption(...[
            'businessConnectionId' => $businessConnectionId?->value,
            ...$fields,
            ...$this->target($target),
        ])));
    }

    public function editKeyboard(ChatMessage|InlineMessageId|EphemeralMessage $target, ?InlineKeyboard $keyboard, ?BusinessConnectionId $businessConnectionId): ?Message
    {
        if ($target instanceof EphemeralMessage) {
            $this->client->call(new M\EditEphemeralMessageReplyMarkup(...[
                ...$this->ephemeral($target),
                'replyMarkup' => $keyboard === null ? null : $this->keyboards->inlineKeyboard($keyboard),
            ]));

            return null;
        }

        return $this->edited($target, $this->client->call(new M\EditMessageReplyMarkup(...[
            'businessConnectionId' => $businessConnectionId?->value,
            'replyMarkup' => $keyboard === null ? null : $this->keyboards->inlineKeyboard($keyboard),
            ...$this->target($target),
        ])));
    }

    public function stopPoll(ChatMessage $message, ?InlineKeyboard $keyboard, ?BusinessConnectionId $businessConnectionId): Poll
    {
        return $this->polls->poll($this->client->call(new M\StopPoll(
            $this->users->chat($message->chat),
            $message->messageId->value,
            $businessConnectionId?->value,
            $keyboard === null ? null : $this->keyboards->inlineKeyboard($keyboard),
        )));
    }

    public function delete(ChatReference $chat, array $messages): void
    {
        $chatId = $this->users->chat($chat);

        if (count($messages) === 1) {
            $this->client->call(new M\DeleteMessage($chatId, $messages[0]->value));

            return;
        }

        foreach (array_chunk($messages, self::DELETE_BATCH) as $chunk) {
            $this->client->call(new M\DeleteMessages($chatId, array_map(static fn(MessageId $id): int => $id->value, $chunk)));
        }
    }

    public function pin(ChatMessage $message, bool $silent, ?BusinessConnectionId $businessConnectionId): void
    {
        $this->client->call(new M\PinChatMessage(
            $this->users->chat($message->chat),
            $message->messageId->value,
            $businessConnectionId?->value,
            Flag::orNull($silent),
        ));
    }

    public function unpin(ChatReference $chat, ?MessageId $message, ?BusinessConnectionId $businessConnectionId): void
    {
        $this->client->call(new M\UnpinChatMessage($this->users->chat($chat), $businessConnectionId?->value, $message?->value));
    }

    public function showAction(ChatReference $chat, ChatAction $action, ?MessageThreadId $threadId, ?BusinessConnectionId $businessConnectionId): void
    {
        $this->client->call(new M\SendChatAction($this->users->chat($chat), $action->value, $businessConnectionId?->value, $threadId?->value));
    }

    public function sendDraft(ChatId $chat, DraftId $draft, ?MessageText $text, ?MessageThreadId $threadId, bool $canStop, bool $keepOnStop): void
    {
        $this->client->call(new M\SendMessageDraft(...[
            'chatId' => $chat->value,
            'draftId' => $draft->value,
            'messageThreadId' => $threadId?->value,
            ...($text === null ? ['text' => ''] : $this->texts->text($text)),
            'canStop' => Flag::orNull($canStop),
            'keepOnStop' => Flag::orNull($keepOnStop),
        ]));
    }

    public function sendRichDraft(ChatId $chat, DraftId $draft, RichMessage $message, ?MessageThreadId $threadId, bool $canStop, bool $keepOnStop): void
    {
        $this->client->call(new M\SendRichMessageDraft(
            $chat->value,
            $draft->value,
            $this->sendMethods->richMessage($message, draft: true),
            $threadId?->value,
            Flag::orNull($canStop),
            Flag::orNull($keepOnStop),
        ));
    }

    /**
     * Telegram requires the identifiers in strictly increasing order.
     *
     * @param list<MessageId> $messages
     *
     * @return list<int>
     */
    private static function sorted(array $messages): array
    {
        $ids = array_values(array_unique(array_map(static fn(MessageId $id): int => $id->value, $messages)));
        sort($ids);

        return $ids;
    }

    /**
     * @param list<W\MessageId> $ids
     *
     * @return list<MessageId>
     */
    private static function ids(array $ids): array
    {
        return array_map(static fn(W\MessageId $id): MessageId => new MessageId($id->messageId), $ids);
    }

    public function approveSuggestedPost(ChatMessage $post, ?DateTimeImmutable $publishAt): void
    {
        $this->client->call(new M\ApproveSuggestedPost(self::directChat($post), $post->messageId->value, $publishAt?->getTimestamp()));
    }

    public function declineSuggestedPost(ChatMessage $post, ?string $comment): void
    {
        $this->client->call(new M\DeclineSuggestedPost(self::directChat($post), $post->messageId->value, $comment));
    }

    private static function directChat(ChatMessage $post): int
    {
        return $post->chat instanceof ChatId
            ? $post->chat->value
            : throw new InvalidArgumentException('Suggested posts are addressed by the numeric id of the direct messages chat.');
    }

    public function deleteEphemeral(EphemeralMessage $message): void
    {
        $this->client->call(new M\DeleteEphemeralMessage(...$this->ephemeral($message)));
    }

    /**
     * @return array{chatId: int|string, receiverUserId: int, ephemeralMessageId: int}
     */
    private function ephemeral(EphemeralMessage $message): array
    {
        return [
            'chatId' => $this->users->chat($message->chat),
            'receiverUserId' => $message->receiver->value,
            'ephemeralMessageId' => $message->id->value,
        ];
    }

    /**
     * @return array{chatId?: int|string, messageId?: int, inlineMessageId?: string}
     */
    private function target(ChatMessage|InlineMessageId $target): array
    {
        return $target instanceof ChatMessage
            ? ['chatId' => $this->users->chat($target->chat), 'messageId' => $target->messageId->value]
            : ['inlineMessageId' => $target->value];
    }

    private function edited(ChatMessage|InlineMessageId $target, W\Message|bool $result): ?Message
    {
        if ($target instanceof InlineMessageId) {
            return null;
        }

        return $result instanceof W\Message
            ? $this->messages->message($result)
            : throw MappingException::because('Telegram did not return the edited message.');
    }
}
