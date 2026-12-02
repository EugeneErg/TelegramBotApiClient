<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

use Countable;
use InvalidArgumentException;
use IteratorAggregate;
use Traversable;

/**
 * Available sizes of one photo, from the smallest to the largest.
 *
 * @implements IteratorAggregate<int, PhotoSize>
 */
final readonly class PhotoSizes implements IteratorAggregate, Countable
{
    /** @var non-empty-list<PhotoSize> */
    public array $sizes;

    public function __construct(PhotoSize ...$sizes)
    {
        if ($sizes === []) {
            throw new InvalidArgumentException('A photo has at least one size.');
        }

        usort($sizes, static fn(PhotoSize $a, PhotoSize $b): int => $a->width * $a->height <=> $b->width * $b->height);
        $this->sizes = $sizes;
    }

    public function largest(): PhotoSize
    {
        return $this->sizes[count($this->sizes) - 1];
    }

    public function smallest(): PhotoSize
    {
        return $this->sizes[0];
    }

    public function getIterator(): Traversable
    {
        yield from $this->sizes;
    }

    public function count(): int
    {
        return count($this->sizes);
    }
}
