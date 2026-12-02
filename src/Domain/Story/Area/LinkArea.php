<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Story\Area;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;

final readonly class LinkArea implements AreaKind
{
    public Url $url;

    public function __construct(Url|string $url)
    {
        $this->url = is_string($url) ? new Url($url) : $url;
    }
}
