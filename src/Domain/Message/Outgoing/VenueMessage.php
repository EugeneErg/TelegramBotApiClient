<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineMessageContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Place;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\PlaceProvider;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use InvalidArgumentException;

final readonly class VenueMessage implements InlineMessageContent, OutgoingContent, PollMedia, PollChoiceMedia
{
    /** @var list<Place> */
    public array $places;

    public function __construct(
        public GeoPoint $point,
        public string $title,
        public string $address,
        Place ...$places,
    ) {
        $providers = array_map(static fn(Place $place): PlaceProvider => $place->provider, $places);

        if (count($providers) !== count(array_unique(array_map(static fn(PlaceProvider $provider): string => $provider->value, $providers)))) {
            throw new InvalidArgumentException('A venue has at most one identifier per place provider.');
        }

        $this->places = array_values($places);
    }
}
