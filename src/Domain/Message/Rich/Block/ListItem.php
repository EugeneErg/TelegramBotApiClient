<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

/**
 * An item of a list. $checked is null for an item without a checkbox.
 */
final readonly class ListItem
{
    /** @var list<RichBlock> */
    public array $blocks;

    /**
     * @param array<mixed> $blocks
     * @param ?string $label the label as shown (bullet or number); received messages only
     * @param ?int $value the number of the item in an ordered list
     */
    public function __construct(
        array $blocks,
        public ?bool $checked = null,
        public ?int $value = null,
        public ?ListLabelType $labelType = null,
        public ?string $label = null,
    ) {
        $this->blocks = Blocks::of($blocks, 'List item blocks');
    }

    public function hasCheckbox(): bool
    {
        return $this->checked !== null;
    }
}
