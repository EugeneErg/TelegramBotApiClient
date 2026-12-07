<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Message\Content\ChecklistTask;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;

/**
 * Tasks were added to a checklist.
 */
final readonly class ChecklistTasksAdded implements ServiceEvent
{
    /**
     * @param ?Message $checklist the checklist message, if still available
     * @param list<ChecklistTask> $tasks
     */
    public function __construct(
        public ?Message $checklist,
        public array $tasks,
    ) {
        Elements::check($tasks, 'Checklist tasks added tasks', ChecklistTask::class);
    }
}
