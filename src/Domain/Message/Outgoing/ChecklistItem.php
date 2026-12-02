<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\Message\Content\ChecklistTaskId;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use InvalidArgumentException;

/**
 * A task of a checklist to send or to put in place of the current tasks.
 */
final readonly class ChecklistItem
{
    public ChecklistTaskId $id;

    public MessageText $text;

    /**
     * @param ChecklistTaskId|int $id positive, unique in the checklist; keep the ids of existing tasks when editing
     * @param MessageText|string $text 1-100 characters; only bold, italic, underline, strikethrough, spoiler and custom emoji
     */
    public function __construct(ChecklistTaskId|int $id, MessageText|string $text)
    {
        $this->id = is_int($id) ? new ChecklistTaskId($id) : $id;
        $this->text = MessageText::of($text);

        if ($this->id->value < 1) {
            throw new InvalidArgumentException('Checklist task id must be positive.');
        }

        if ($this->text->text === '' || mb_strlen($this->text->text) > 100) {
            throw new InvalidArgumentException('Checklist task text must be 1-100 characters.');
        }
    }
}
