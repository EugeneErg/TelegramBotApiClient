<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Draft;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageThreadId;

/**
 * The user pressed the stop button of a draft streamed with a stop button.
 */
final readonly class GenerationStop
{
    public function __construct(
        public Chat $chat,
        public DraftId $draftId,
        public ?MessageThreadId $threadId = null,
    ) {}
}
