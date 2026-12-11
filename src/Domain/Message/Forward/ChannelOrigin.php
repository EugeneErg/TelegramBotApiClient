<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Forward;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;

final readonly class ChannelOrigin extends ForwardOrigin
{
    public function __construct(
        DateTimeImmutable $sentAt,
        public Chat $channel,
        public MessageId $messageId,
        public ?string $authorSignature = null,
    ) {
        parent::__construct($sentAt);
    }
}
