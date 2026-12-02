<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline;

use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ReplyMarkup;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use InvalidArgumentException;

/**
 * Buttons shown right below a message.
 */
final readonly class InlineKeyboard implements ReplyMarkup
{
    /** @var non-empty-list<non-empty-list<InlineButton>> */
    public array $rows;

    /**
     * @param list<InlineButton> ...$rows
     */
    public function __construct(array ...$rows)
    {
        $normalized = [];

        foreach (array_values($rows) as $rowIndex => $row) {
            Elements::check($row, sprintf('Keyboard row %d', $rowIndex), InlineButton::class);

            if ($row === []) {
                throw new InvalidArgumentException('Keyboard rows must not be empty.');
            }

            foreach (array_values($row) as $buttonIndex => $button) {
                if ($button->mustBeFirst() && ($rowIndex !== 0 || $buttonIndex !== 0)) {
                    throw new InvalidArgumentException(sprintf('%s must be the first button in the first row.', $button::class));
                }
            }

            $normalized[] = array_values($row);
        }

        if ($normalized === []) {
            throw new InvalidArgumentException('Keyboard must have at least one row.');
        }

        $this->rows = $normalized;
    }

    public static function singleButton(InlineButton $button): self
    {
        return new self([$button]);
    }

    /**
     * Places each button in its own row.
     */
    public static function column(InlineButton $first, InlineButton ...$others): self
    {
        return new self(...array_map(static fn(InlineButton $button): array => [$button], [$first, ...$others]));
    }

    /**
     * @return list<InlineButton>
     */
    public function buttons(): array
    {
        return array_merge(...$this->rows);
    }
}
