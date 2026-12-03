<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

/**
 * A collage or a slideshow of blocks, usually media.
 */
final readonly class Gallery implements RichBlock
{
    /** @var list<RichBlock> */
    public array $blocks;

    /**
     * @param array<mixed> $blocks
     */
    public function __construct(public GalleryKind $kind, array $blocks, public ?Caption $caption = null)
    {
        $this->blocks = Blocks::of($blocks, 'Gallery blocks');
    }
}
