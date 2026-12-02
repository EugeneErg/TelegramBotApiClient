<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Poll;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Media;
use EugeneErg\TelegramBotApiClient\Domain\Message\Sender\Sender;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;

/**
 * An option of a received poll.
 */
final readonly class PollOption
{
    /**
     * @param int $voterCount may be 0 if unknown, e.g. while results are hidden
     * @param ?Sender $addedBy who added the option after the poll was created
     */
    public function __construct(
        public PollOptionId $id,
        public FormattedText $text,
        public int $voterCount,
        public ?Media $media = null,
        public ?Sender $addedBy = null,
        public ?DateTimeImmutable $addedAt = null,
    ) {}
}
