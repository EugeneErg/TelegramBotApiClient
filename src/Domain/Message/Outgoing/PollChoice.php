<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use InvalidArgumentException;

/**
 * An option of a poll being sent. A plain string is enough for an option without media.
 */
final readonly class PollChoice
{
    public MessageText $text;

    public function __construct(
        MessageText|string $text,
        public ?PollChoiceMedia $media = null,
    ) {
        $this->text = MessageText::of($text);

        if ($this->text->parseMode === null && mb_strlen($this->text->text, 'UTF-8') > 100) {
            throw new InvalidArgumentException('A poll option text must be 1-100 characters long.');
        }
    }

    public static function of(self|string $choice): self
    {
        return is_string($choice) ? new self($choice) : $choice;
    }
}
