<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Message\Draft\GenerationStop;

/**
 * A user asked the bot to stop generating a message streamed as a draft.
 * Compare $stop->draftId with DraftStream::id() to find the generation to cancel.
 */
final readonly class MessageGenerationStopped implements UpdateEvent
{
    public function __construct(public GenerationStop $stop) {}
}
