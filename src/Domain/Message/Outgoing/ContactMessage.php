<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineMessageContent;

final readonly class ContactMessage implements InlineMessageContent, OutgoingContent
{
    /**
     * @param ?string $vcard additional data about the contact in the vCard format, 0-2048 bytes
     */
    public function __construct(
        public string $phoneNumber,
        public string $firstName,
        public ?string $lastName = null,
        public ?string $vcard = null,
    ) {}
}
