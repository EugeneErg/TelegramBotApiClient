<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use InvalidArgumentException;

/**
 * A group of 2-10 media sent as one album. Audio files can be grouped only with audio files,
 * documents only with documents; photos and videos can be mixed.
 */
final readonly class Album
{
    /** @var non-empty-list<PhotoMessage|VideoMessage|LivePhotoMessage|AudioMessage|DocumentMessage> */
    public array $items;

    public function __construct(PhotoMessage|VideoMessage|LivePhotoMessage|AudioMessage|DocumentMessage ...$items)
    {
        if (count($items) < 2 || count($items) > 10) {
            throw new InvalidArgumentException('An album must contain 2-10 items.');
        }

        $groups = array_unique(array_map(
            static fn(AlbumItem $item): string => match (true) {
                $item instanceof AudioMessage => 'audio',
                $item instanceof DocumentMessage => 'document',
                default => 'visual',
            },
            $items,
        ));

        if (count($groups) > 1) {
            throw new InvalidArgumentException('Audio files and documents can be grouped only with items of the same kind.');
        }

        $this->items = array_values($items);
    }
}
