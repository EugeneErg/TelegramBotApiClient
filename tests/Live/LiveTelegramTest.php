<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Live;

use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Domain\Bot\BotCommand;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\Exception\BadRequestException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\UnauthorizedException;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\CallbackButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Document;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Photo;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\PollContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\RichContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\WidgetContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Ephemeral\Ephemeral;
use EugeneErg\TelegramBotApiClient\Domain\Message\Ephemeral\EphemeralMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\Album;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\DocumentMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PollMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\SendOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\ButtonRow;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\Caption;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\Heading;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\ListBlock;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\ListItem;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\MediaEmbed;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\Paragraph;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\Table;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\TableCell;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\Thinking;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichButton;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMedia;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\Fragments;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\PlainText;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\Styled;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\TextStyle;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Text\Entity\Bold;
use EugeneErg\TelegramBotApiClient\Domain\Text\Entity\Italic;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSecret;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSettings;
use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetMessage;
use EugeneErg\TelegramBotApiClient\Telegram;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * The library against the real Bot API. Needs TELEGRAM_BOT_TOKEN and TELEGRAM_TEST_CHAT_ID
 * (a chat where the bot may write, e.g. a private chat after /start); without them every test
 * is skipped, unless TELEGRAM_LIVE_REQUIRED=1, which turns missing variables into a failure.
 * TELEGRAM_TEST_GROUP_ID, optional, enables the tests that need a group where the bot is an administrator.
 *
 * Every message a test sends is deleted afterwards; bot settings it touches are restored.
 */
final class LiveTelegramTest extends TestCase
{
    private const PREFIX = '[live test] ';

    private Telegram $telegram;

    private ChatId $chat;

    /** @var list<Message> */
    private array $sent = [];

    protected function setUp(): void
    {
        $token = self::env('TELEGRAM_BOT_TOKEN');
        $chat = self::env('TELEGRAM_TEST_CHAT_ID');

        if ($token === null || $chat === null || preg_match('/^-?\d+$/D', $chat) !== 1) {
            $reason = 'TELEGRAM_BOT_TOKEN and a numeric TELEGRAM_TEST_CHAT_ID are required for live tests.';

            if (self::env('TELEGRAM_LIVE_REQUIRED') === '1') {
                self::fail($reason);
            }

            self::markTestSkipped($reason);
        }

        $this->telegram = Telegram::create($token);
        $this->chat = new ChatId((int) $chat);
    }

    protected function tearDown(): void
    {
        foreach ($this->sent as $message) {
            try {
                $this->bot()->delete($message);
            } catch (Throwable) {
                // Already deleted by the test or too old; nothing to clean up.
            }
        }

        $this->sent = [];
    }

    public function testIdentity(): void
    {
        $me = $this->bot()->me();

        self::assertGreaterThan(0, $me->id->value);
        self::assertNotNull($me->username);
    }

    public function testFormattedTextIsEditedReactedAndDeleted(): void
    {
        $message = $this->keep($this->bot()->send(TextMessage::html(self::PREFIX . '<b>жирный</b> и <i>курсив</i>'), $this->chat));

        $text = $message->text();
        self::assertNotNull($text);
        self::assertSame(self::PREFIX . 'жирный и курсив', $text->value);
        self::assertCount(1, $text->entitiesOf(Bold::class));
        self::assertCount(1, $text->entitiesOf(Italic::class));

        $edited = $this->bot()->editText($message, self::PREFIX . 'изменено');
        self::assertSame(self::PREFIX . 'изменено', (string) $edited->text());
        self::assertTrue($edited->isEdited());

        $this->bot()->react($message, '👍');
        $this->bot()->removeReaction($message);

        $this->bot()->delete($message);
        $this->sent = [];
    }

    public function testInlineKeyboardIsSentAndReplaced(): void
    {
        $message = $this->keep($this->bot()->send(
            TextMessage::plain(self::PREFIX . 'клавиатура'),
            $this->chat,
            new InlineKeyboard([new CallbackButton('Да', 'yes'), new CallbackButton('Нет', 'no')]),
        ));
        self::assertNotNull($message->keyboard);

        $edited = $this->bot()->editKeyboard($message, InlineKeyboard::singleButton(new CallbackButton('Готово', 'done')));
        self::assertNotNull($edited?->keyboard);

        $cleared = $this->bot()->editKeyboard($message, null);
        self::assertNull($cleared?->keyboard);
    }

    public function testUploadedDocumentDownloadsByteForByte(): void
    {
        $contents = self::PREFIX . bin2hex(random_bytes(32));
        $message = $this->keep($this->bot()->send(
            new DocumentMessage(LocalFile::fromContents($contents, 'live-test.txt', 'text/plain'), self::PREFIX . 'документ'),
            $this->chat,
        ));

        self::assertInstanceOf(Document::class, $message->content);
        self::assertSame('live-test.txt', $message->content->document->file->name);
        self::assertSame($contents, $this->bot()->download($message->content->document->file->file->id));
    }

    public function testPhotoAndAlbumUploads(): void
    {
        $photo = $this->keep($this->bot()->send(new PhotoMessage(self::png(64, 48, [220, 60, 60]), self::PREFIX . 'фото'), $this->chat));
        self::assertInstanceOf(Photo::class, $photo->content);
        self::assertSame(self::PREFIX . 'фото', $photo->content->caption?->value);

        $album = $this->bot()->sendAlbum(new Album(
            new PhotoMessage(self::png(64, 48, [60, 160, 60]), self::PREFIX . 'альбом'),
            new PhotoMessage(self::png(48, 64, [60, 60, 200])),
        ), $this->chat);

        foreach ($album as $item) {
            $this->keep($item);
        }

        self::assertCount(2, $album);
        self::assertNotNull($album[0]->mediaGroupId);
        self::assertEquals($album[0]->mediaGroupId, $album[1]->mediaGroupId);
    }

    public function testPollIsSentAndStopped(): void
    {
        $message = $this->keep($this->bot()->send(PollMessage::regular(self::PREFIX . 'Работает?', 'Да', 'Конечно'), $this->chat));
        self::assertInstanceOf(PollContent::class, $message->content);
        self::assertCount(2, $message->content->poll->options);

        $poll = $this->bot()->stopPoll($message);
        self::assertTrue($poll->isClosed);
    }

    public function testDraftIsStreamedAndFinished(): void
    {
        $stream = $this->bot()->draft($this->chat->value, canStop: true);
        $stream->thinking();
        $stream->show(self::PREFIX . 'черновик…');
        $stream->show(MessageText::html(self::PREFIX . 'черновик <b>готов</b>'));

        $message = $this->keep($stream->finish(self::PREFIX . 'готово'));
        self::assertSame(self::PREFIX . 'готово', (string) $message->text());
    }

    public function testRichMessagesAndRichDraft(): void
    {
        $html = $this->keep($this->bot()->send(RichMessage::html(
            '<h1>[live test] Отчёт</h1><p><b>Жирный</b> абзац</p><img src="tg://photo?id=chart">',
            [new RichMedia('chart', new PhotoMessage(self::png(64, 48, [200, 120, 40])))],
        ), $this->chat));
        self::assertInstanceOf(RichContent::class, $html->content);
        self::assertInstanceOf(Heading::class, $html->content->blocks[0]);
        self::assertSame('[live test] Отчёт', $html->content->blocks[0]->text->plainText());

        $markdown = $this->keep($this->bot()->send(RichMessage::markdown("# [live test] Markdown\n\n- раз\n- два"), $this->chat));
        self::assertGreaterThan(0, $markdown->id->value);

        $blocks = $this->keep($this->bot()->send(RichMessage::blocks([
            new Heading(new PlainText('[live test] Блоки'), 2),
            new Paragraph(new Fragments(new PlainText('Рост '), new Styled(TextStyle::Bold, new PlainText('5%')))),
            new ListBlock([new ListItem([new Paragraph(new PlainText('раз'))]), new ListItem([new Paragraph(new PlainText('два'))], checked: true)]),
            new Table([[new TableCell(new PlainText('A'), header: true), new TableCell(new PlainText('B'), header: true)], [new TableCell(new PlainText('1')), new TableCell(new PlainText('2'))]], bordered: true),
            new MediaEmbed(new PhotoMessage(self::png(64, 48, [40, 120, 200])), new Caption(new PlainText('картинка'))),
            new ButtonRow([new RichButton(new PlainText('Ок'), new CallbackButton('Ок', 'ok'))]),
        ]), $this->chat));
        self::assertInstanceOf(RichContent::class, $blocks->content);
        self::assertSame('[live test] Блоки', $blocks->content->blocks[0] instanceof Heading ? $blocks->content->blocks[0]->text->plainText() : null);

        $stream = $this->bot()->draft($this->chat->value);
        $stream->show(RichMessage::blocks([new Thinking(new PlainText('[live test] думаю'))]));
        $stream->show(RichMessage::html('<p>[live test] черновик</p>'));
        $this->keep($stream->finish(RichMessage::html('<p>[live test] готово</p>')));
    }

    /**
     * Ephemeral messages need a group where the bot is an administrator (in a private chat Telegram
     * answers BOT_NOT_ADMIN): set TELEGRAM_TEST_GROUP_ID to the id or @username of such a group that the test user is in.
     */
    public function testEphemeralMessageIsSentEditedAndDeleted(): void
    {
        $group = self::env('TELEGRAM_TEST_GROUP_ID');

        $chat = match (true) {
            $group === null => null,
            preg_match('/^-\d+$/D', $group) === 1 => new ChatId((int) $group),
            preg_match('/^@[A-Za-z0-9_]{5,32}$/D', $group) === 1 => new ChatUsername($group),
            default => null,
        };

        if ($chat === null) {
            self::markTestSkipped('TELEGRAM_TEST_GROUP_ID (id or @username of a group where the bot is an administrator) is not set.');
        }

        $me = $this->chat->value;
        $sent = $this->bot()->send(TextMessage::plain(self::PREFIX . 'только тебе'), $chat, options: (new SendOptions())->ephemeral(Ephemeral::for($me)));
        self::assertTrue($sent->isEphemeral());

        $target = EphemeralMessage::of($sent, $me);
        self::assertNull($this->bot()->editText($target, self::PREFIX . 'изменено'));
        $this->bot()->delete($target);
    }

    /**
     * Telegram enables widgets per bot; without that it answers INPUT_MEDIA_WIDGET_NOT_ALLOWED.
     */
    public function testWidgetIsSentAndItsDataEdited(): void
    {
        try {
            $sent = $this->keep($this->bot()->send(new WidgetMessage('<div style="padding:8px">[live test] виджет</div>', height: 60, chatData: '{"n":1}', caption: self::PREFIX . 'виджет'), $this->chat));
        } catch (BadRequestException $exception) {
            if (str_contains($exception->getMessage(), 'WIDGET_NOT_ALLOWED')) {
                self::markTestSkipped('Widgets are not enabled for the test bot: ' . $exception->getMessage());
            }

            throw $exception;
        }

        self::assertInstanceOf(WidgetContent::class, $sent->content);

        $this->bot()->editWidgetData($sent, chatData: '{"n":2}');
    }

    public function testCommandsAreSetReadAndRemoved(): void
    {
        $settings = $this->bot()->settings();
        $language = 'eo';

        try {
            $settings->setCommands([new BotCommand('live_test', 'Проверка библиотеки')], language: $language);

            $commands = $settings->commands(language: $language);
            self::assertCount(1, $commands);
            self::assertSame('live_test', $commands[0]->name);
        } finally {
            $settings->deleteCommands(language: $language);
        }

        self::assertSame([], $settings->commands(language: $language));
    }

    public function testWebhookIsSetInspectedAndRemovedThenPollingWorks(): void
    {
        $bot = $this->bot();
        self::assertFalse($bot->webhookStatus()->isSet(), 'The test bot must not have a webhook: the test would remove it.');

        try {
            $bot->setWebhook(new WebhookSettings('https://example.com/telegram-live-test', WebhookSecret::generate()));
            self::assertSame('https://example.com/telegram-live-test', $bot->webhookStatus()->url?->value);
        } finally {
            $bot->deleteWebhook();
        }

        self::assertFalse($bot->webhookStatus()->isSet());
        self::assertIsList($this->telegram->longPolling(Duration::seconds(0))->poll());
    }

    public function testErrorsAreTyped(): void
    {
        try {
            $this->bot()->send(TextMessage::plain(self::PREFIX . 'никуда'), new ChatId(1));
            self::fail('Sending to an unknown chat must fail.');
        } catch (BadRequestException $exception) {
            self::assertStringContainsStringIgnoringCase('chat not found', $exception->getMessage());
        }

        $this->expectException(UnauthorizedException::class);
        Telegram::create('123456:' . str_repeat('A', 35), maxAttempts: 1)->bot()->me();
    }

    private function bot(): Bot
    {
        return $this->telegram->bot();
    }

    private function keep(Message $message): Message
    {
        $this->sent[] = $message;

        return $message;
    }

    private static function env(string $name): ?string
    {
        $value = getenv($name);

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * A solid-colour PNG, so the tests need no fixtures and no GD.
     *
     * @param positive-int $width
     * @param positive-int $height
     * @param array{int, int, int} $rgb
     */
    private static function png(int $width, int $height, array $rgb): LocalFile
    {
        $row = "\0" . str_repeat(pack('C3', ...$rgb), $width);
        $compressed = gzcompress(str_repeat($row, $height));
        self::assertIsString($compressed);

        $chunk = static fn(string $type, string $data): string => pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
        $png = "\x89PNG\r\n\x1a\n"
            . $chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0))
            . $chunk('IDAT', $compressed)
            . $chunk('IEND', '');

        return LocalFile::fromContents($png, sprintf('live-%dx%d.png', $width, $height), 'image/png');
    }
}
