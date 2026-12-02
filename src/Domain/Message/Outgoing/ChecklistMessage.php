<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use InvalidArgumentException;

/**
 * A checklist; sent and edited only on behalf of a business account (SendOptions::forBusinessConnection()).
 */
final readonly class ChecklistMessage implements OutgoingContent
{
    public MessageText $title;

    /** @var non-empty-list<ChecklistItem> */
    public array $tasks;

    /**
     * @param MessageText|string $title 1-255 characters
     * @param non-empty-list<ChecklistItem> $tasks 1-30 tasks with unique ids
     */
    public function __construct(
        MessageText|string $title,
        array $tasks,
        public bool $othersCanAddTasks = false,
        public bool $othersCanMarkTasksAsDone = false,
    ) {
        $this->title = MessageText::of($title);

        if ($this->title->text === '' || mb_strlen($this->title->text) > 255) {
            throw new InvalidArgumentException('Checklist title must be 1-255 characters.');
        }

        Elements::check($tasks, 'Checklist tasks', ChecklistItem::class);

        if ($tasks === [] || count($tasks) > 30) {
            throw new InvalidArgumentException('A checklist has 1-30 tasks.');
        }

        $ids = array_map(static fn(ChecklistItem $task): int => $task->id->value, $tasks);

        if (count($ids) !== count(array_unique($ids))) {
            throw new InvalidArgumentException('Checklist task ids must be unique.');
        }

        $this->tasks = array_values($tasks);
    }
}
