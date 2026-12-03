<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;

/**
 * @internal checks nested block lists
 */
final class Blocks
{
    /**
     * @param array<mixed> $blocks
     *
     * @return list<RichBlock>
     */
    public static function of(array $blocks, string $what): array
    {
        Elements::check($blocks, $what, RichBlock::class);

        /** @var list<RichBlock> */
        return array_values($blocks);
    }
}
