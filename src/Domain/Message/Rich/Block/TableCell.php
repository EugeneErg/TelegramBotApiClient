<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\RichText;
use InvalidArgumentException;

/**
 * A table cell; a cell without text is invisible.
 */
final readonly class TableCell
{
    public function __construct(
        public ?RichText $text,
        public bool $header = false,
        public int $colspan = 1,
        public int $rowspan = 1,
        public HorizontalAlignment $align = HorizontalAlignment::Left,
        public VerticalAlignment $valign = VerticalAlignment::Top,
    ) {
        if ($colspan < 1 || $rowspan < 1) {
            throw new InvalidArgumentException('Cell colspan and rowspan must be at least 1.');
        }
    }
}
