<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Dice;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\DiceEmoji;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Place;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\PlaceProvider;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageThreadId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\Album;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\AudioMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\DocumentMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\LocationMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\SendOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VenueMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VideoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class OutgoingTest extends TestCase
{
    public function testAlbumMixesPhotosAndVideos(): void
    {
        $album = new Album(new PhotoMessage(new FileId('p')), new VideoMessage(new FileId('v')));

        self::assertCount(2, $album->items);
    }

    public function testAlbumNeedsTwoToTenItems(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Album(new PhotoMessage(new FileId('p')));
    }

    public function testAlbumTooLarge(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Album(...array_fill(0, 11, new PhotoMessage(new FileId('p'))));
    }

    public function testAudioOnlyWithAudio(): void
    {
        self::assertCount(2, (new Album(new AudioMessage(new FileId('a')), new AudioMessage(new FileId('b'))))->items);

        $this->expectException(InvalidArgumentException::class);
        new Album(new AudioMessage(new FileId('a')), new PhotoMessage(new FileId('p')));
    }

    public function testDocumentsOnlyWithDocuments(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Album(new DocumentMessage(new FileId('d')), new VideoMessage(new FileId('v')));
    }

    public function testLiveLocationRules(): void
    {
        $point = new GeoPoint(55.75, 37.62);
        $live = new LocationMessage($point, livePeriod: Duration::minutes(15), heading: 90, proximityAlertRadius: 100);
        $forever = new LocationMessage($point, livePeriod: Duration::seconds(LocationMessage::LIVE_FOREVER));

        self::assertSame(90, $live->heading);
        self::assertSame(LocationMessage::LIVE_FOREVER, $forever->livePeriod?->seconds);
    }

    public function testHeadingRequiresLiveLocation(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new LocationMessage(new GeoPoint(0, 0), heading: 90);
    }

    public function testLivePeriodRange(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new LocationMessage(new GeoPoint(0, 0), livePeriod: Duration::seconds(30));
    }

    public function testVenueHasOnePlacePerProvider(): void
    {
        $venue = new VenueMessage(new GeoPoint(0, 0), 'Cafe', 'Street 1', new Place(PlaceProvider::Foursquare, 'f'), new Place(PlaceProvider::GooglePlaces, 'g'));

        self::assertCount(2, $venue->places);

        $this->expectException(InvalidArgumentException::class);
        new VenueMessage(new GeoPoint(0, 0), 'Cafe', 'Street 1', new Place(PlaceProvider::Foursquare, 'a'), new Place(PlaceProvider::Foursquare, 'b'));
    }

    public function testDiceValueRange(): void
    {
        self::assertSame(64, (new Dice(DiceEmoji::SlotMachine, 64))->value);

        $this->expectException(InvalidArgumentException::class);
        new Dice(DiceEmoji::Football, 6);
    }

    public function testSendOptionsAreImmutable(): void
    {
        $options = new SendOptions();
        $silent = $options->silently()->inThread(new MessageThreadId(7))->protected();

        self::assertFalse($options->silent);
        self::assertTrue($silent->silent);
        self::assertTrue($silent->protectContent);
        self::assertSame(7, $silent->threadId?->value);
    }
}
