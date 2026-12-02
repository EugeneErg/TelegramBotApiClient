<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

final readonly class Venue implements MessageContent, Media
{
    /**
     * @param list<Place> $places identifiers of the venue in place directories
     */
    public function __construct(
        public Location $location,
        public string $title,
        public string $address,
        public array $places = [],
    ) {}
}
