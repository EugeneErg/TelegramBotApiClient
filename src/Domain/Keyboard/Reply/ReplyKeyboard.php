<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply;

use EugeneErg\TelegramBotApiClient\Domain\Keyboard\InputFieldPlaceholder;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ReplyMarkup;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use InvalidArgumentException;

/**
 * Custom keyboard that replaces the system keyboard.
 */
final readonly class ReplyKeyboard implements ReplyMarkup
{
    /** @var non-empty-list<non-empty-list<KeyboardButton>> */
    public array $rows;

    /**
     * @param list<list<KeyboardButton>> $rows
     * @param bool $persistent always show the keyboard when the system keyboard is hidden
     * @param bool $resize fit the keyboard height to the buttons
     * @param bool $oneTime hide the keyboard after a button is pressed
     * @param bool $selective show only to mentioned users and the sender of the replied message
     */
    public function __construct(
        array $rows,
        public bool $persistent = false,
        public bool $resize = true,
        public bool $oneTime = false,
        public ?InputFieldPlaceholder $placeholder = null,
        public bool $selective = false,
    ) {
        $normalized = [];

        Elements::check($rows, 'Keyboard rows', 'array');

        foreach ($rows as $index => $row) {
            Elements::check($row, sprintf('Keyboard row %s', $index), KeyboardButton::class);

            if ($row === []) {
                throw new InvalidArgumentException('Keyboard rows must not be empty.');
            }

            $normalized[] = array_values($row);
        }

        if ($normalized === []) {
            throw new InvalidArgumentException('Keyboard must have at least one row.');
        }

        $this->rows = $normalized;
    }
}
