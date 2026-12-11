<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Chat\DirectMessages\DirectMessagesTopic;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\MessageContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Ephemeral\EphemeralMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Forward\Forward;
use EugeneErg\TelegramBotApiClient\Domain\Message\Sender\ChatSender;
use EugeneErg\TelegramBotApiClient\Domain\Message\Sender\Sender;
use EugeneErg\TelegramBotApiClient\Domain\Message\Sender\UserSender;
use EugeneErg\TelegramBotApiClient\Domain\Message\SuggestedPost\SuggestedPostInfo;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;
use EugeneErg\TelegramBotApiClient\Domain\Text\Command;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * A message: the envelope (who, where, when, in reply to what) and exactly one {@see MessageContent}.
 */
final readonly class Message implements MaybeInaccessibleMessage
{
    /**
     * @param ?Sender $sender absent only for some channel posts
     * @param ?User $viaBot the bot through which the message was sent in inline mode
     * @param ?InlineKeyboard $keyboard inline keyboard attached to the message
     * @param bool $paidPost a channel post that was paid for and must not be deleted for 24 hours
     * @param ?Money $paidPrice in stars: what the sender paid for the message
     */
    public function __construct(
        public MessageId $id,
        public Chat $chat,
        public DateTimeImmutable $sentAt,
        public MessageContent $content,
        public ?Sender $sender = null,
        public ?Forward $forward = null,
        public ?Reply $reply = null,
        public ?DateTimeImmutable $editedAt = null,
        public ?MessageThreadId $threadId = null,
        public bool $isTopicMessage = false,
        public ?User $viaBot = null,
        public ?MediaGroupId $mediaGroupId = null,
        public ?MessageEffectId $effectId = null,
        public ?BusinessConnectionId $businessConnectionId = null,
        public bool $protectedContent = false,
        public bool $isFromOffline = false,
        public ?InlineKeyboard $keyboard = null,
        public ?EphemeralMessageId $ephemeralId = null,
        public ?DirectMessagesTopic $directMessagesTopic = null,
        public ?SuggestedPostInfo $suggestedPost = null,
        public ?GuestQueryId $guestQuery = null,
        public User|Chat|null $guestCaller = null,
        public ?User $receiver = null,
        public ?string $senderTag = null,
        public bool $paidPost = false,
        public ?Money $paidPrice = null,
    ) {}

    /**
     * Seen only by one user ($receiver, when Telegram says who); edit and delete it through EphemeralMessage::of().
     */
    public function isEphemeral(): bool
    {
        return $this->ephemeralId !== null;
    }

    public function chat(): Chat
    {
        return $this->chat;
    }

    public function id(): MessageId
    {
        return $this->id;
    }

    public function reference(): ChatMessage
    {
        return new ChatMessage($this->chat->id, $this->id);
    }

    /**
     * The user who wrote the message, if it was not sent on behalf of a chat.
     */
    public function author(): ?User
    {
        return $this->sender instanceof UserSender ? $this->sender->user : null;
    }

    public function isSentOnBehalfOfChat(): bool
    {
        return $this->sender instanceof ChatSender;
    }

    /**
     * The text of a text message or the caption of a media message.
     */
    public function text(): ?FormattedText
    {
        $content = $this->content;

        return match (true) {
            $content instanceof Content\Text => $content->text,
            $content instanceof Content\Photo,
            $content instanceof Content\Video,
            $content instanceof Content\Animation,
            $content instanceof Content\Audio,
            $content instanceof Content\Document,
            $content instanceof Content\Voice => $content->caption,
            default => null,
        };
    }

    /**
     * The bot command the text or the caption starts with, e.g. "/start ref-42".
     */
    public function command(): ?Command
    {
        return $this->text()?->command();
    }

    /**
     * Whether the message is one of the commands, e.g. isCommand('start') for "/start" and "/start@my_bot".
     * The addressee is not checked: in groups with privacy mode off, use command()->isFor() to skip other bots' commands.
     */
    public function isCommand(string $name, string ...$others): bool
    {
        $command = $this->command();

        if ($command === null) {
            return false;
        }

        foreach ([$name, ...$others] as $candidate) {
            if ($command->is($candidate)) {
                return true;
            }
        }

        return false;
    }

    public function isEdited(): bool
    {
        return $this->editedAt !== null;
    }

    public function isForwarded(): bool
    {
        return $this->forward !== null;
    }
}
