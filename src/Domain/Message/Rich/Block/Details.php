<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\RichText;

/**
 * A collapsible section: the summary is always visible, the blocks are shown on demand.
 */
final readonly class Details implements RichBlock
{
    /** @var list<RichBlock> */
    public array $blocks;

    /**
     * @param array<mixed> $blocks
     */
    public function __construct(public RichText $summary, array $blocks, public bool $open = false)
    {
        $this->blocks = Blocks::of($blocks, 'Details blocks');
    }
}
