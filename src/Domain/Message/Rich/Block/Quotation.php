<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\RichText;

/**
 * A block quotation; an expandable one is collapsed until the reader opens it.
 */
final readonly class Quotation implements RichBlock
{
    /** @var list<RichBlock> */
    public array $blocks;

    /**
     * @param array<mixed> $blocks
     */
    public function __construct(array $blocks, public ?RichText $credit = null, public bool $expandable = false)
    {
        $this->blocks = Blocks::of($blocks, 'Quotation blocks');
    }
}
