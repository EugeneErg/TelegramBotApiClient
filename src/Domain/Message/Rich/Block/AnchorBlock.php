<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

/**
 * A named position between blocks that anchor links lead to.
 */
final readonly class AnchorBlock implements RichBlock
{
    public function __construct(public string $name) {}
}
