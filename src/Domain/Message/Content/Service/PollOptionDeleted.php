<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Message\MaybeInaccessibleMessage;
use EugeneErg\TelegramBotApiClient\Domain\Poll\PollOptionId;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;

/**
 * An option was deleted in a poll.
 */
final readonly class PollOptionDeleted implements ServiceEvent
{
    /**
     * @param ?MaybeInaccessibleMessage $pollMessage the message with the poll, if known
     */
    public function __construct(
        public PollOptionId $optionId,
        public FormattedText $optionText,
        public ?MaybeInaccessibleMessage $pollMessage = null,
    ) {}
}
