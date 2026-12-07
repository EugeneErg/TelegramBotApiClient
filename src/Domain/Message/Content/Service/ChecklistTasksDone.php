<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Message\Content\ChecklistTaskId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;

/**
 * Tasks of a checklist were marked as done or not done.
 */
final readonly class ChecklistTasksDone implements ServiceEvent
{
    /**
     * @param ?Message $checklist the checklist message, if still available
     * @param list<ChecklistTaskId> $done
     * @param list<ChecklistTaskId> $notDone
     */
    public function __construct(
        public ?Message $checklist,
        public array $done = [],
        public array $notDone = [],
    ) {
        Elements::check($done, 'Checklist tasks done done', ChecklistTaskId::class);
        Elements::check($notDone, 'Checklist tasks done not done', ChecklistTaskId::class);
    }
}
