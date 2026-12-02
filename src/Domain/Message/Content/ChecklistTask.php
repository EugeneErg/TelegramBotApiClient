<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

final readonly class ChecklistTask
{
    /**
     * @param User|Chat|null $completedBy who marked the task as done, if it is done
     */
    public function __construct(
        public ChecklistTaskId $id,
        public FormattedText $text,
        public User|Chat|null $completedBy = null,
        public ?DateTimeImmutable $completedAt = null,
    ) {}

    public function isDone(): bool
    {
        return $this->completedBy !== null || $this->completedAt !== null;
    }
}
