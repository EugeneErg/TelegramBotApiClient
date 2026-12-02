<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use EugeneErg\TelegramBotApiClient\Application\Port\MessageGateway;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatAction;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ReplyMarkup;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\LinkPreviewOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageThreadId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\Album;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\OutgoingContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\SendOptions;
use EugeneErg\TelegramBotApiClient\Domain\Poll\Poll;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound\MessageMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound\PollMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\Flag;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\KeyboardMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\SendMethodFactory;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\TextMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\UserMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;

final readonly class MessageAdapter implements MessageGateway
{
    private const DELETE_BATCH = 100;

    public function __construct(
        private RawClientInterface $client,
        private MessageMapper $messages,
        private SendMethodFactory $sendMethods,
        private UserMapper $users,
        private TextMapper $texts,
        private KeyboardMapper $keyboards,
        private PollMapper $polls,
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

    public function forward(ChatMessage $message, ChatReference $to, SendOptions $options): Message
    {
        return $this->messages->message($this->client->call($this->sendMethods->forward($message, $to, $options)));
    }

    public function copy(ChatMessage $message, ChatReference $to, ?MessageText $caption, ?ReplyMarkup $markup, SendOptions $options): MessageId
    {
        return new MessageId($this->client->call($this->sendMethods->copy($message, $to, $caption, $markup, $options))->messageId);
    }

    public function editText(
        ChatMessage|InlineMessageId $target,
        MessageText $text,
        ?LinkPreviewOptions $linkPreview,
        ?InlineKeyboard $keyboard,
        ?BusinessConnectionId $businessConnectionId,
    ): ?Message {
        return $this->edited($target, $this->client->call(new M\EditMessageText(...[
            'businessConnectionId' => $businessConnectionId?->value,
            ...$this->texts->text($text),
            'linkPreviewOptions' => $linkPreview === null ? null : $this->sendMethods->linkPreview($linkPreview),
            'replyMarkup' => $keyboard === null ? null : $this->keyboards->inlineKeyboard($keyboard),
            ...$this->target($target),
        ])));
    }

    public function editCaption(
        ChatMessage|InlineMessageId $target,
        ?MessageText $caption,
        bool $captionAboveMedia,
        ?InlineKeyboard $keyboard,
        ?BusinessConnectionId $businessConnectionId,
    ): ?Message {
        return $this->edited($target, $this->client->call(new M\EditMessageCaption(...[
            'businessConnectionId' => $businessConnectionId?->value,
            ...$this->sendMethods->caption($caption),
            'showCaptionAboveMedia' => Flag::orNull($captionAboveMedia),
            'replyMarkup' => $keyboard === null ? null : $this->keyboards->inlineKeyboard($keyboard),
            ...$this->target($target),
        ])));
    }

    public function editKeyboard(ChatMessage|InlineMessageId $target, ?InlineKeyboard $keyboard, ?BusinessConnectionId $businessConnectionId): ?Message
    {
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
