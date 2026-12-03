<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageEffectId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageThreadId;

/**
 * How to deliver a message. Immutable; use the with*() methods to derive variants.
 */
final readonly class SendOptions
{
    /**
     * @param bool $silent deliver without notification sound
     * @param bool $protectContent forbid forwarding and saving
     * @param bool $allowPaidBroadcast allow up to 1000 messages per second for a fee in Telegram Stars
     */
    public function __construct(
        public ?ReplyTo $replyTo = null,
        public bool $silent = false,
        public bool $protectContent = false,
        public bool $allowPaidBroadcast = false,
        public ?MessageThreadId $threadId = null,
        public ?MessageEffectId $effect = null,
        public ?BusinessConnectionId $businessConnectionId = null,
    ) {}

    public function withReplyTo(?ReplyTo $replyTo): self
    {
        return new self($replyTo, $this->silent, $this->protectContent, $this->allowPaidBroadcast, $this->threadId, $this->effect, $this->businessConnectionId);
    }

    public function withThreadId(?MessageThreadId $threadId): self
    {
        return new self($this->replyTo, $this->silent, $this->protectContent, $this->allowPaidBroadcast, $threadId, $this->effect, $this->businessConnectionId);
    }

    public function silently(): self
    {
        return new self($this->replyTo, true, $this->protectContent, $this->allowPaidBroadcast, $this->threadId, $this->effect, $this->businessConnectionId);
    }

    public function inThread(MessageThreadId $threadId): self
    {
        return new self($this->replyTo, $this->silent, $this->protectContent, $this->allowPaidBroadcast, $threadId, $this->effect, $this->businessConnectionId);
    }

    public function forBusinessConnection(BusinessConnectionId $connection): self
    {
        return new self($this->replyTo, $this->silent, $this->protectContent, $this->allowPaidBroadcast, $this->threadId, $this->effect, $connection);
    }

    public function protected(): self
    {
        return new self($this->replyTo, $this->silent, true, $this->allowPaidBroadcast, $this->threadId, $this->effect, $this->businessConnectionId);
    }
}
