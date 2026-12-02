<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

/**
 * The chat title was changed.
 */
final readonly class TitleChanged implements ServiceEvent
{
    public function __construct(public string $title) {}
}
