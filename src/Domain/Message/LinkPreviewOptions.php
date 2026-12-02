<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use InvalidArgumentException;

final readonly class LinkPreviewOptions
{
    public ?Url $url;

    /**
     * @param ?Url $url URL for the preview; the first URL in the text by default
     */
    public function __construct(
        public bool $disabled = false,
        Url|string|null $url = null,
        public bool $preferSmallMedia = false,
        public bool $preferLargeMedia = false,
        public bool $showAboveText = false,
    ) {
        $this->url = is_string($url) ? new Url($url) : $url;

        if ($preferSmallMedia && $preferLargeMedia) {
            throw new InvalidArgumentException('A preview cannot prefer both small and large media.');
        }
    }

    public static function disabled(): self
    {
        return new self(disabled: true);
    }
}
