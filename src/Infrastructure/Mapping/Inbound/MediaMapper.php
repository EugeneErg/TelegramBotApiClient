<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;

use EugeneErg\TelegramBotApiClient\Domain\Message\Content;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use InvalidArgumentException;

/**
 * Media shared by messages and polls.
 *
 * @internal
 */
final readonly class MediaMapper
{
    public function __construct(
        private FileMapper $files,
        private Normalizer $normalizer,
    ) {}

    public function location(W\Location $location): Content\Location
    {
        return new Content\Location(
            new GeoPoint($location->latitude, $location->longitude),
            $location->horizontalAccuracy,
            $location->livePeriod === null ? null : Duration::seconds($location->livePeriod),
            $location->heading,
            $location->proximityAlertRadius,
        );
    }

    public function venue(W\Venue $venue): Content\Venue
    {
        $places = [];

        if ($venue->foursquareId !== null) {
            $places[] = new Content\Place(Content\PlaceProvider::Foursquare, $venue->foursquareId, $venue->foursquareType);
        }

        if ($venue->googlePlaceId !== null) {
            $places[] = new Content\Place(Content\PlaceProvider::GooglePlaces, $venue->googlePlaceId, $venue->googlePlaceType);
        }

        return new Content\Venue($this->location($venue->location), $venue->title, $venue->address, $places);
    }

    /**
     * Exactly one field of a PollMedia is set; unknown or invalid media is kept as raw data.
     */
    public function paidMediaItem(W\PaidMedia $item): ?Content\PaidMediaItem
    {
        return match (true) {
            $item instanceof W\PaidMediaPreview => new Content\PaidMediaPreview($item->width, $item->height, $item->duration === null ? null : Duration::seconds($item->duration)),
            $item instanceof W\PaidMediaPhoto => new Content\PaidMediaPhoto($this->files->photoSizes($item->photo)),
            $item instanceof W\PaidMediaVideo => new Content\PaidMediaVideo($this->files->video($item->video)),
            $item instanceof W\PaidMediaLivePhoto => new Content\PaidMediaLivePhoto($this->files->livePhoto($item->livePhoto)),
            default => null,
        };
    }

    public function pollMedia(W\PollMedia $media): Content\Media
    {
        try {
            return match (true) {
                $media->photo !== null => new Content\Photo($this->files->photoSizes($media->photo)),
                $media->video !== null => new Content\Video($this->files->video($media->video)),
                $media->livePhoto !== null => new Content\LivePhoto($this->files->livePhoto($media->livePhoto)),
                $media->animation !== null => new Content\Animation($this->files->animation($media->animation)),
                $media->audio !== null => new Content\Audio($this->files->audio($media->audio)),
                $media->document !== null => new Content\Document($this->files->document($media->document)),
                $media->sticker !== null => new Content\Sticker($this->files->sticker($media->sticker)),
                $media->venue !== null => $this->venue($media->venue),
                $media->location !== null => $this->location($media->location),
                $media->link !== null => new Content\Link(new Url($media->link->url)),
                default => $this->unsupported($media),
            };
        } catch (InvalidArgumentException) {
            return $this->unsupported($media);
        }
    }

    private function unsupported(W\PollMedia $media): Content\UnsupportedContent
    {
        /** @var array<string, mixed> $data */
        $data = $this->normalizer->normalize($media, null);

        return new Content\UnsupportedContent((string) (array_key_first($data) ?? 'unknown'), $data);
    }
}
