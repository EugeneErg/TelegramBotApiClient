<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\RichText;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;

/**
 * A table, row by row.
 */
final readonly class Table implements RichBlock
{
    /** @var list<list<TableCell>> */
    public array $rows;

    /**
     * @param array<mixed> $rows each row a list of TableCell
     */
    public function __construct(
        array $rows,
        public bool $bordered = false,
        public bool $striped = false,
        public bool $compact = false,
        public ?RichText $caption = null,
    ) {
        Elements::check($rows, 'Table rows', 'array');
        $checked = [];

        /** @var array<mixed> $row */
        foreach ($rows as $row) {
            Elements::check($row, 'Table cells', TableCell::class);
            /** @var list<TableCell> $cells */
            $cells = array_values($row);
            $checked[] = $cells;
        }

        $this->rows = $checked;
    }
}
