<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

/**
 * Identifier of a venue in an external place directory.
 */
final readonly class Place
{
    public function __construct(
        public PlaceProvider $provider,
        public string $id,
        public ?string $type = null,
    ) {}
}
