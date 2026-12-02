<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

enum PlaceProvider: string
{
    case Foursquare = 'foursquare';
    case GooglePlaces = 'google_places';
}
