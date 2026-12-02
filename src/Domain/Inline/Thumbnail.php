<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use InvalidArgumentException;

/**
 * Picture shown next to a result in the list.
 */
final readonly class Thumbnail
{
    public Url $url;

    public function __construct(
        Url|string $url,
        public ?int $width = null,
        public ?int $height = null,
    ) {
        $this->url = is_string($url) ? new Url($url) : $url;

        if (($width !== null && $width < 1) || ($height !== null && $height < 1)) {
            throw new InvalidArgumentException('Thumbnail size must be positive.');
        }
    }

    public static function of(self|Url|string $thumbnail): self
    {
        return $thumbnail instanceof self ? $thumbnail : new self($thumbnail);
    }
}
