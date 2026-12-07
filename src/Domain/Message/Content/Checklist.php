<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;

final readonly class Checklist implements MessageContent
{
    /**
     * @param list<ChecklistTask> $tasks
     */
    public function __construct(
        public FormattedText $title,
        public array $tasks,
        public bool $othersCanAddTasks = false,
        public bool $othersCanMarkTasksAsDone = false,
    ) {
        Elements::check($tasks, 'Checklist tasks', ChecklistTask::class);
    }
}
