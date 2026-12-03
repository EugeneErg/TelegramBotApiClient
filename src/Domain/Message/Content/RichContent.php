<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\Blocks;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\RichBlock;

/**
 * A received rich formatted message: headings, lists, tables, media and other blocks.
 */
final readonly class RichContent implements MessageContent
{
    /** @var list<RichBlock> */
    public array $blocks;

    /**
     * @param array<mixed> $blocks
     */
    public function __construct(array $blocks, public bool $rightToLeft = false)
    {
        $this->blocks = Blocks::of($blocks, 'Rich message blocks');
    }
}
