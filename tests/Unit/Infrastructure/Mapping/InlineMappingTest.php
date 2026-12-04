<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineAnswer;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineChatType;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineResultsButton;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Result;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Thumbnail;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\CallbackButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Place;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\PlaceProvider;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ContactMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\InvoiceMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\LocationMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VenueMessage;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarsInvoice;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Domain\Update;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\TestCase;

final class InlineMappingTest extends TestCase
{
    public function testInlineQuery(): void
    {
        $update = Mappers::updates()->update(Wire::hydrate(['update_id' => 1, 'inline_query' => [
            'id' => 'q', 'from' => Fixtures::user(), 'query' => 'cats', 'offset' => '20',
            'chat_type' => 'supergroup', 'location' => ['latitude' => 55.75, 'longitude' => 37.62],
        ]], W\Update::class));

        self::assertInstanceOf(Update\InlineQueryReceived::class, $update->event);
        $query = $update->event->query;
        self::assertSame('q', $query->id->value);
        self::assertSame(42, $query->from->id->value);
        self::assertSame('cats', $query->query);
        self::assertFalse($query->isFirstPage());
        self::assertSame(InlineChatType::Supergroup, $query->chatType);
        self::assertEquals(new GeoPoint(55.75, 37.62), $query->location);
    }

    public function testUnknownChatTypeIsTreatedAsUndetermined(): void
    {
        $query = Mappers::graph()->inline()->query(Wire::hydrate(['id' => 'q', 'from' => Fixtures::user(), 'query' => '', 'offset' => '', 'chat_type' => 'galaxy'], W\InlineQuery::class));

        self::assertNull($query->chatType);
        self::assertTrue($query->isFirstPage());
    }

    public function testChosenResult(): void
    {
        $update = Mappers::updates()->update(Wire::hydrate(['update_id' => 1, 'chosen_inline_result' => [
            'result_id' => 'r1', 'from' => Fixtures::user(), 'query' => 'cats', 'inline_message_id' => 'im',
        ]], W\Update::class));

        self::assertInstanceOf(Update\InlineResultChosen::class, $update->event);
        self::assertSame('r1', $update->event->result->resultId->value);
        self::assertSame('im', $update->event->result->inlineMessageId?->value);
        self::assertNull($update->event->result->location);
    }

    public function testInvalidChosenResultIdFails(): void
    {
        $this->expectException(MappingException::class);

        Mappers::graph()->inline()->chosenResult(Wire::hydrate(['result_id' => '', 'from' => Fixtures::user(), 'query' => ''], W\ChosenInlineResult::class));
    }

    public function testAnswer(): void
    {
        $answer = InlineAnswer::of(new Result\Article(
            'a',
            'Hello',
            TextMessage::html('<b>Hi</b>'),
            description: 'Says hi',
            url: 'https://example.com',
            thumbnail: new Thumbnail('https://example.com/t.jpg', 64, 64),
            keyboard: new InlineKeyboard([new CallbackButton('Like', 'like')]),
        ))->cachedFor(Duration::seconds(10))->personal()->nextPage('20')->withButton(InlineResultsButton::webApp('Open', 'https://example.com/app'));

        self::assertSame([
            'inline_query_id' => 'q',
            'results' => [[
                'type' => 'article',
                'id' => 'a',
                'title' => 'Hello',
                'input_message_content' => ['message_text' => '<b>Hi</b>', 'parse_mode' => 'HTML'],
                'reply_markup' => ['inline_keyboard' => [[['text' => 'Like', 'callback_data' => 'like']]]],
                'url' => 'https://example.com',
                'description' => 'Says hi',
                'thumbnail_url' => 'https://example.com/t.jpg',
                'thumbnail_width' => 64,
                'thumbnail_height' => 64,
            ]],
            'cache_time' => 10,
            'is_personal' => true,
            'next_offset' => '20',
            'button' => ['text' => 'Open', 'web_app' => ['url' => 'https://example.com/app']],
        ], $this->answer($answer));
    }

    public function testMediaByUrlAndCached(): void
    {
        $results = $this->results(
            Result\Photo::fromUrl('p', 'https://e.com/p.jpg', 'https://e.com/t.jpg', 800, 600, caption: MessageText::plain('Cat'), captionAboveMedia: true),
            Result\Photo::cached('pc', new FileId('photo')),
            Result\Gif::fromUrl('g', 'https://e.com/a.gif', 'https://e.com/t.gif', Result\AnimationThumbnailFormat::Gif, duration: Duration::seconds(3)),
            Result\Gif::cached('gc', new FileId('gif')),
            Result\Mpeg4Gif::fromUrl('m', 'https://e.com/a.mp4', 'https://e.com/t.jpg', width: 320),
            Result\Mpeg4Gif::cached('mc', new FileId('mp4')),
            Result\Video::fromUrl('v', 'https://e.com/v.mp4', 'https://e.com/t.jpg', 'Clip', duration: Duration::seconds(30)),
            Result\Video::embedded('ve', 'https://youtube.com/watch?v=1', 'https://e.com/t.jpg', 'Clip', new TextMessage('https://youtube.com/watch?v=1')),
            Result\Video::cached('vc', new FileId('video'), 'Clip'),
            Result\Audio::fromUrl('au', 'https://e.com/a.mp3', 'Song', 'Band', Duration::seconds(200)),
            Result\Audio::cached('auc', new FileId('audio')),
            Result\Voice::fromUrl('vo', 'https://e.com/v.ogg', 'Note', Duration::seconds(5)),
            Result\Voice::cached('voc', new FileId('voice'), 'Note'),
            Result\Document::fromUrl('d', 'https://e.com/a.pdf', Result\DocumentFormat::Pdf, 'Manual'),
            Result\Document::cached('dc', new FileId('doc'), 'Manual'),
            new Result\Sticker('s', new FileId('sticker')),
        );

        self::assertSame([
            ['type' => 'photo', 'id' => 'p', 'photo_url' => 'https://e.com/p.jpg', 'thumbnail_url' => 'https://e.com/t.jpg', 'photo_width' => 800, 'photo_height' => 600, 'caption' => 'Cat', 'show_caption_above_media' => true],
            ['type' => 'photo', 'id' => 'pc', 'photo_file_id' => 'photo'],
            ['type' => 'gif', 'id' => 'g', 'gif_url' => 'https://e.com/a.gif', 'gif_duration' => 3, 'thumbnail_url' => 'https://e.com/t.gif', 'thumbnail_mime_type' => 'image/gif'],
            ['type' => 'gif', 'id' => 'gc', 'gif_file_id' => 'gif'],
            ['type' => 'mpeg4_gif', 'id' => 'm', 'mpeg4_url' => 'https://e.com/a.mp4', 'mpeg4_width' => 320, 'thumbnail_url' => 'https://e.com/t.jpg'],
            ['type' => 'mpeg4_gif', 'id' => 'mc', 'mpeg4_file_id' => 'mp4'],
            ['type' => 'video', 'id' => 'v', 'video_url' => 'https://e.com/v.mp4', 'mime_type' => 'video/mp4', 'thumbnail_url' => 'https://e.com/t.jpg', 'title' => 'Clip', 'video_duration' => 30],
            ['type' => 'video', 'id' => 've', 'video_url' => 'https://youtube.com/watch?v=1', 'mime_type' => 'text/html', 'thumbnail_url' => 'https://e.com/t.jpg', 'title' => 'Clip', 'input_message_content' => ['message_text' => 'https://youtube.com/watch?v=1']],
            ['type' => 'video', 'id' => 'vc', 'video_file_id' => 'video', 'title' => 'Clip'],
            ['type' => 'audio', 'id' => 'au', 'audio_url' => 'https://e.com/a.mp3', 'title' => 'Song', 'performer' => 'Band', 'audio_duration' => 200],
            ['type' => 'audio', 'id' => 'auc', 'audio_file_id' => 'audio'],
            ['type' => 'voice', 'id' => 'vo', 'voice_url' => 'https://e.com/v.ogg', 'title' => 'Note', 'voice_duration' => 5],
            ['type' => 'voice', 'id' => 'voc', 'voice_file_id' => 'voice', 'title' => 'Note'],
            ['type' => 'document', 'id' => 'd', 'title' => 'Manual', 'document_url' => 'https://e.com/a.pdf', 'mime_type' => 'application/pdf'],
            ['type' => 'document', 'id' => 'dc', 'title' => 'Manual', 'document_file_id' => 'doc'],
            ['type' => 'sticker', 'id' => 's', 'sticker_file_id' => 'sticker'],
        ], $results);
    }

    public function testMediaByUrlWithOnlyRequiredFields(): void
    {
        self::assertSame([
            ['type' => 'gif', 'id' => 'g', 'gif_url' => 'https://e.com/a.gif', 'thumbnail_url' => 'https://e.com/t.jpg'],
            ['type' => 'audio', 'id' => 'au', 'audio_url' => 'https://e.com/a.mp3', 'title' => 'Song'],
            ['type' => 'voice', 'id' => 'vo', 'voice_url' => 'https://e.com/v.ogg', 'title' => 'Note'],
            ['type' => 'location', 'id' => 'l', 'latitude' => 1.5, 'longitude' => 2.5, 'title' => 'Here'],
        ], $this->results(
            Result\Gif::fromUrl('g', 'https://e.com/a.gif', 'https://e.com/t.jpg'),
            Result\Audio::fromUrl('au', 'https://e.com/a.mp3', 'Song'),
            Result\Voice::fromUrl('vo', 'https://e.com/v.ogg', 'Note'),
            new Result\Location('l', 'Here', new LocationMessage(new GeoPoint(1.5, 2.5))),
        ));
    }

    public function testPlacesContactsAndGames(): void
    {
        $location = new LocationMessage(new GeoPoint(1.5, 2.5), livePeriod: Duration::minutes(10), heading: 90);
        $venue = new VenueMessage(new GeoPoint(1.5, 2.5), 'Cafe', 'Main st', new Place(PlaceProvider::Foursquare, 'fsq'));

        self::assertSame([
            ['type' => 'location', 'id' => 'l', 'latitude' => 1.5, 'longitude' => 2.5, 'title' => 'Here', 'live_period' => 600, 'heading' => 90],
            ['type' => 'venue', 'id' => 'v', 'latitude' => 1.5, 'longitude' => 2.5, 'title' => 'Cafe', 'address' => 'Main st', 'foursquare_id' => 'fsq', 'thumbnail_url' => 'https://e.com/t.jpg'],
            ['type' => 'contact', 'id' => 'c', 'phone_number' => '+100', 'first_name' => 'Ann'],
            ['type' => 'game', 'id' => 'g', 'game_short_name' => 'snake'],
        ], $this->results(
            new Result\Location('l', 'Here', $location),
            new Result\Venue('v', $venue, 'https://e.com/t.jpg'),
            new Result\Contact('c', new ContactMessage('+100', 'Ann')),
            new Result\Game('g', 'snake'),
        ));
    }

    public function testMessageContents(): void
    {
        $contents = array_map(
            static fn(array $result): mixed => $result['input_message_content'] ?? null,
            $this->results(
                new Result\Article('l', 'L', new LocationMessage(new GeoPoint(1.5, 2.5), horizontalAccuracy: 10.5)),
                new Result\Article('v', 'V', new VenueMessage(new GeoPoint(1.5, 2.5), 'Cafe', 'Main st', new Place(PlaceProvider::GooglePlaces, 'g', 'cafe'))),
                new Result\Article('c', 'C', new ContactMessage('+100', 'Ann', 'Lee', 'BEGIN:VCARD')),
                new Result\Article('i', 'I', new InvoiceMessage(StarsInvoice::create('Premium', 'A month', 'premium-42', 250))),
            ),
        );

        self::assertSame([
            ['latitude' => 1.5, 'longitude' => 2.5, 'horizontal_accuracy' => 10.5],
            ['latitude' => 1.5, 'longitude' => 2.5, 'title' => 'Cafe', 'address' => 'Main st', 'google_place_id' => 'g', 'google_place_type' => 'cafe'],
            ['phone_number' => '+100', 'first_name' => 'Ann', 'last_name' => 'Lee', 'vcard' => 'BEGIN:VCARD'],
            ['title' => 'Premium', 'description' => 'A month', 'payload' => 'premium-42', 'provider_token' => '', 'currency' => 'XTR', 'prices' => [['label' => 'Premium', 'amount' => 250]]],
        ], $contents);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function results(Result\InlineResult ...$results): array
    {
        $answer = $this->answer(InlineAnswer::of(...$results));
        self::assertIsArray($answer['results']);

        /** @var list<array<string, mixed>> */
        return $answer['results'];
    }

    /**
     * @return array<string, mixed>
     */
    private function answer(InlineAnswer $answer): array
    {
        return (new Normalizer(Wire::schema()))->normalizeMethod(Mappers::graph()->outInline()->answer(new InlineQueryId('q'), $answer), null);
    }
}
