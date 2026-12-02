<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;

/**
 * A forum topic was renamed or got another icon.
 */
final readonly class TopicEdited implements ServiceEvent
{
    /**
     * @param bool $iconChanged the icon was changed; then $newIcon null means it was removed
     */
    public function __construct(
        public ?string $newName,
        public bool $iconChanged,
        public ?CustomEmojiId $newIcon = null,
    ) {}
}
