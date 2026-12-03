<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\Chat\DirectMessages\DirectMessagesTopic;
use EugeneErg\TelegramBotApiClient\Domain\Chat\DirectMessages\DirectMessagesTopicId;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Ephemeral\Ephemeral;
use EugeneErg\TelegramBotApiClient\Domain\Message\Ephemeral\EphemeralMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageEffectId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageThreadId;
use EugeneErg\TelegramBotApiClient\Domain\Message\SuggestedPost\SuggestedPost;
use InvalidArgumentException;

/**
 * How to deliver a message. Immutable; use the with*() methods to derive variants.
 */
final readonly class SendOptions
{
    /**
     * @param bool $silent deliver without notification sound
     * @param bool $protectContent forbid forwarding and saving
     * @param bool $allowPaidBroadcast allow up to 1000 messages per second for a fee in Telegram Stars
     * @param ?Ephemeral $ephemeral show the message to one user only
     * @param ?DirectMessagesTopicId $directMessagesTopic the conversation in a channel's direct messages chat
     * @param ?SuggestedPost $suggestedPost suggest the message as a channel post (direct messages chats only)
     */
    public function __construct(
        public ?ReplyTo $replyTo = null,
        public bool $silent = false,
        public bool $protectContent = false,
        public bool $allowPaidBroadcast = false,
        public ?MessageThreadId $threadId = null,
        public ?MessageEffectId $effect = null,
        public ?BusinessConnectionId $businessConnectionId = null,
        public ?Ephemeral $ephemeral = null,
        public ?DirectMessagesTopicId $directMessagesTopic = null,
        public ?SuggestedPost $suggestedPost = null,
    ) {
        if ($replyTo?->message instanceof EphemeralMessageId && $ephemeral === null) {
            throw new InvalidArgumentException('A reply to an ephemeral message must itself be ephemeral.');
        }
    }

    public function withReplyTo(?ReplyTo $replyTo): self
    {
        return $this->with(['replyTo' => $replyTo]);
    }

    public function withThreadId(?MessageThreadId $threadId): self
    {
        return $this->with(['threadId' => $threadId]);
    }

    public function silently(): self
    {
        return $this->with(['silent' => true]);
    }

    public function inThread(MessageThreadId $threadId): self
    {
        return $this->with(['threadId' => $threadId]);
    }

    public function forBusinessConnection(BusinessConnectionId $connection): self
    {
        return $this->with(['businessConnectionId' => $connection]);
    }

    public function protected(): self
    {
        return $this->with(['protectContent' => true]);
    }

    public function ephemeral(?Ephemeral $ephemeral): self
    {
        return $this->with(['ephemeral' => $ephemeral]);
    }

    public function inDirectMessagesTopic(DirectMessagesTopic|DirectMessagesTopicId $topic): self
    {
        return $this->with(['directMessagesTopic' => $topic instanceof DirectMessagesTopic ? $topic->id : $topic]);
    }

    public function suggestingPost(?SuggestedPost $post): self
    {
        return $this->with(['suggestedPost' => $post]);
    }

    /**
     * @param array<string, mixed> $changes
     */
    private function with(array $changes): self
    {
        $values = [...get_object_vars($this), ...$changes];

        return new self(
            $values['replyTo'] instanceof ReplyTo ? $values['replyTo'] : null,
            $values['silent'] === true,
            $values['protectContent'] === true,
            $values['allowPaidBroadcast'] === true,
            $values['threadId'] instanceof MessageThreadId ? $values['threadId'] : null,
            $values['effect'] instanceof MessageEffectId ? $values['effect'] : null,
            $values['businessConnectionId'] instanceof BusinessConnectionId ? $values['businessConnectionId'] : null,
            $values['ephemeral'] instanceof Ephemeral ? $values['ephemeral'] : null,
            $values['directMessagesTopic'] instanceof DirectMessagesTopicId ? $values['directMessagesTopic'] : null,
            $values['suggestedPost'] instanceof SuggestedPost ? $values['suggestedPost'] : null,
        );
    }
}
