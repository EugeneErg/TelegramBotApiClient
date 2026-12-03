<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use InvalidArgumentException;

/**
 * A bulleted, numbered or checkbox list.
 */
final readonly class ListBlock implements RichBlock
{
    /** @var non-empty-list<ListItem> */
    public array $items;

    /**
     * @param array<mixed> $items
     */
    public function __construct(array $items)
    {
        Elements::check($items, 'List items', ListItem::class);
        /** @var list<ListItem> $items */
        $items = array_values($items);

        if ($items === []) {
            throw new InvalidArgumentException('A list needs at least one item.');
        }

        $this->items = $items;
    }
}
