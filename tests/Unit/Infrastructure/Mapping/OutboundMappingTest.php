<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackData;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\File\RemoteFile;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ButtonStyle;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\InputFieldPlaceholder;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\DiceEmoji;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Place;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\PlaceProvider;
use EugeneErg\TelegramBotApiClient\Domain\Message\LinkPreviewOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageThreadId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\Text\Entity\Bold;
use EugeneErg\TelegramBotApiClient\Domain\Text\Entity\TextMention;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputFile;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\AttachmentCollector;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\TestCase;

final class OutboundMappingTest extends TestCase
{
    private AttachmentCollector $attachments;

    protected function setUp(): void
    {
        $this->attachments = new AttachmentCollector();
    }

    public function testTextWithOptions(): void
    {
        $method = Mappers::sendMethods()->send(
            new Outgoing\TextMessage(MessageText::html('<b>Hi</b>'), LinkPreviewOptions::disabled()),
            new ChatUsername('@my_channel'),
            Inline\InlineKeyboard::singleButton(new Inline\CallbackButton('Ok', new CallbackData('ok'), style: ButtonStyle::Success)),
            new Outgoing\SendOptions(
                replyTo: new Outgoing\ReplyTo(new ChatMessage(new ChatId(-100), new MessageId(5)), allowWithoutReply: true, quote: MessageText::plain('Hi'), quotePosition: 0),
                silent: true,
                threadId: new MessageThreadId(3),
            ),
        );

        self::assertSame('sendMessage', $method::getName());
        self::assertSame([
            'chat_id' => '@my_channel',
            'message_thread_id' => 3,
            'text' => '<b>Hi</b>',
            'parse_mode' => 'HTML',
            'link_preview_options' => ['is_disabled' => true],
            'disable_notification' => true,
            'reply_parameters' => ['message_id' => 5, 'chat_id' => -100, 'allow_sending_without_reply' => true, 'quote' => 'Hi', 'quote_position' => 0],
            'reply_markup' => ['inline_keyboard' => [[['text' => 'Ok', 'style' => 'success', 'callback_data' => 'ok']]]],
        ], $this->payload($method));
    }

    public function testEntitiesInsteadOfParseMode(): void
    {
        $user = new User(new UserId(7), 'Ann');
        $payload = $this->payload(Mappers::sendMethods()->send(
            new Outgoing\TextMessage(MessageText::withEntities('Hi Ann', new Bold(0, 2), new TextMention(3, 3, $user))),
            new ChatId(1),
            null,
            new Outgoing\SendOptions(),
        ));

        self::assertArrayNotHasKey('parse_mode', $payload);
        self::assertSame([
            ['type' => 'bold', 'offset' => 0, 'length' => 2],
            ['type' => 'text_mention', 'offset' => 3, 'length' => 3, 'user' => ['id' => 7, 'is_bot' => false, 'first_name' => 'Ann']],
        ], $payload['entities']);
    }

    public function testFileSources(): void
    {
        $factory = Mappers::sendMethods();
        $byId = $this->payload($factory->send(new Outgoing\PhotoMessage(new FileId('AgAC')), new ChatId(1), null, new Outgoing\SendOptions()));
        $byUrl = $this->payload($factory->send(new Outgoing\DocumentMessage(new RemoteFile('https://example.com/a.pdf')), new ChatId(1), null, new Outgoing\SendOptions()));
        $upload = $this->payload($factory->send(
            new Outgoing\VideoNoteMessage(LocalFile::fromContents('mp4', 'note.mp4'), Duration::seconds(10), 240, LocalFile::fromContents('jpg', 'thumb.jpg')),
            new ChatId(1),
            null,
            new Outgoing\SendOptions(),
        ));

        self::assertSame('AgAC', $byId['photo']);
        self::assertSame('https://example.com/a.pdf', $byUrl['document']);
        self::assertSame(['chat_id' => 1, 'duration' => 10, 'length' => 240], $upload);
        self::assertSame(['video_note', 'thumbnail'], array_keys($this->attachments->files()));
        self::assertSame('mp4', $this->attachments->files()['video_note']->contents());
    }

    public function testAlbumWithUploads(): void
    {
        $photo = LocalFile::fromContents('jpg', 'a.jpg', 'image/jpeg');
        $payload = $this->payload(Mappers::sendMethods()->album(
            new Outgoing\Album(
                new Outgoing\PhotoMessage($photo, MessageText::html('<i>first</i>'), hasSpoiler: true),
                new Outgoing\VideoMessage(new FileId('vid'), duration: Duration::minutes(1), supportsStreaming: true),
            ),
            new ChatId(1),
            new Outgoing\SendOptions(protectContent: true),
        ));

        self::assertSame([
            ['type' => 'photo', 'media' => 'attach://attached_file_0', 'caption' => '<i>first</i>', 'parse_mode' => 'HTML', 'has_spoiler' => true],
            ['type' => 'video', 'media' => 'vid', 'duration' => 60, 'supports_streaming' => true],
        ], $payload['media']);
        self::assertTrue($payload['protect_content']);
        self::assertInstanceOf(InputFile::class, $this->attachments->files()['attached_file_0']);
    }

    public function testLocationVenueContactDice(): void
    {
        $factory = Mappers::sendMethods();
        $options = new Outgoing\SendOptions();

        self::assertSame(
            ['chat_id' => 1, 'latitude' => 55.75, 'longitude' => 37.62, 'live_period' => 900, 'heading' => 90],
            $this->payload($factory->send(new Outgoing\LocationMessage(new GeoPoint(55.75, 37.62), livePeriod: Duration::minutes(15), heading: 90), new ChatId(1), null, $options)),
        );
        self::assertSame(
            ['chat_id' => 1, 'latitude' => 1.0, 'longitude' => 2.0, 'title' => 'Cafe', 'address' => 'Street', 'google_place_id' => 'g', 'google_place_type' => 'cafe'],
            $this->payload($factory->send(new Outgoing\VenueMessage(new GeoPoint(1, 2), 'Cafe', 'Street', new Place(PlaceProvider::GooglePlaces, 'g', 'cafe')), new ChatId(1), null, $options)),
        );
        self::assertSame(
            ['chat_id' => 1, 'phone_number' => '+1', 'first_name' => 'A'],
            $this->payload($factory->send(new Outgoing\ContactMessage('+1', 'A'), new ChatId(1), null, $options)),
        );
        self::assertSame(
            ['chat_id' => 1, 'emoji' => '🎰'],
            $this->payload($factory->send(new Outgoing\DiceMessage(DiceEmoji::SlotMachine), new ChatId(1), null, $options)),
        );
    }

    public function testReplyKeyboards(): void
    {
        $keyboards = Mappers::outKeyboards();

        self::assertSame([
            'keyboard' => [[['text' => 'Phone', 'request_contact' => true], ['text' => 'Quiz', 'request_poll' => ['type' => 'quiz']]], [['text' => 'Hi']]],
            'resize_keyboard' => true,
            'one_time_keyboard' => true,
            'input_field_placeholder' => 'Choose',
        ], Wire::normalize($keyboards->markup(new Reply\ReplyKeyboard(
            [[new Reply\RequestContactButton('Phone'), new Reply\RequestPollButton('Quiz', Reply\PollKind::Quiz)], [new Reply\TextButton('Hi')]],
            oneTime: true,
            placeholder: new InputFieldPlaceholder('Choose'),
        ))));
        self::assertSame(
            ['keyboard' => [[['text' => 'Where', 'request_location' => true], ['text' => 'App', 'web_app' => ['url' => 'https://example.com/app']], ['text' => 'Poll', 'request_poll' => []]]]],
            Wire::normalize($keyboards->markup(new Reply\ReplyKeyboard(
                [[new Reply\RequestLocationButton('Where'), new Reply\WebAppButton('App', 'https://example.com/app'), new Reply\RequestPollButton('Poll')]],
                resize: false,
            ))),
        );
        self::assertSame(['remove_keyboard' => true, 'selective' => true], Wire::normalize($keyboards->markup(new Reply\RemoveKeyboard(true))));
        self::assertSame(['force_reply' => true], Wire::normalize($keyboards->markup(new Reply\ForceReply())));
    }

    public function testInlineButtonKinds(): void
    {
        $keyboard = new Inline\InlineKeyboard(
            [new Inline\GameButton('Play')],
            [new Inline\SwitchInlineQueryButton('Share', 'cats', currentChat: true), new Inline\CopyTextButton('Copy', 'PROMO')],
            [new Inline\LoginButton('Login', new Inline\LoginUrl(new Url('https://example.com/login'), requestWriteAccess: true))],
            [new Inline\ChosenChatInlineQueryButton('Pick', 'q', allowGroups: true)],
            [new Inline\UnsupportedButton('Future', ['text' => 'Future', 'url' => 'https://example.com'])],
        );

        self::assertSame(['inline_keyboard' => [
            [['text' => 'Play', 'callback_game' => []]],
            [['text' => 'Share', 'switch_inline_query_current_chat' => 'cats'], ['text' => 'Copy', 'copy_text' => ['text' => 'PROMO']]],
            [['text' => 'Login', 'login_url' => ['url' => 'https://example.com/login', 'request_write_access' => true]]],
            [['text' => 'Pick', 'switch_inline_query_chosen_chat' => ['query' => 'q', 'allow_group_chats' => true]]],
            [['text' => 'Future', 'url' => 'https://example.com']],
        ]], Wire::normalize(Mappers::outKeyboards()->markup($keyboard)));
    }

    public function testForwardAndCopy(): void
    {
        $factory = Mappers::sendMethods();
        $source = new ChatMessage(new ChatId(-100), new MessageId(5));

        self::assertSame(
            ['chat_id' => 1, 'from_chat_id' => -100, 'disable_notification' => true, 'message_id' => 5],
            $this->payload($factory->forward($source, new ChatId(1), (new Outgoing\SendOptions())->silently())),
        );
        self::assertSame(
            ['chat_id' => 1, 'from_chat_id' => -100, 'message_id' => 5, 'caption' => 'New', 'reply_markup' => ['remove_keyboard' => true]],
            $this->payload($factory->copy($source, new ChatId(1), MessageText::plain('New'), new Reply\RemoveKeyboard(), new Outgoing\SendOptions())),
        );
    }

    /**
     * @param MethodInterface<mixed> $method
     *
     * @return array<string, mixed>
     */
    private function payload(MethodInterface $method): array
    {
        return (new Normalizer(Wire::schema()))->normalizeMethod($method, $this->attachments);
    }
}
