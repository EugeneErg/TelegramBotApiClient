<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Bot\BotToken;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\LeftMember;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\MembershipChange;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\RegularMember;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Supergroup;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\File\RemoteFile;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Result\Media;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Result\Video as VideoResult;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\CallbackButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\PayButton;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\ChecklistTask;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\ChecklistTaskId;
use EugeneErg\TelegramBotApiClient\Domain\Message\LinkPreviewOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageEffectId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageThreadId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\AnimationMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\AudioMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\DocumentMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\LinkAttachment;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ReplyTo;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\SendOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VideoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Reaction\CustomEmojiReaction;
use EugeneErg\TelegramBotApiClient\Domain\Message\Reaction\EmojiReaction;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\Table;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\TableCell;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMedia;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\PlainText;
use EugeneErg\TelegramBotApiClient\Domain\Passport\PassportElementType;
use EugeneErg\TelegramBotApiClient\Domain\Passport\TranslationFileError;
use EugeneErg\TelegramBotApiClient\Domain\Passport\TranslationFilesError;
use EugeneErg\TelegramBotApiClient\Domain\Payment\LabeledPrice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ProviderInvoice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ProviderToken;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarBalance;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarsInvoice;
use EugeneErg\TelegramBotApiClient\Domain\Poll\PollAnswer;
use EugeneErg\TelegramBotApiClient\Domain\Poll\PollId;
use EugeneErg\TelegramBotApiClient\Domain\Poll\PollOptionId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\Story\Area\AreaPosition;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Domain\Text\Entity\BotCommand as BotCommandEntity;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetData;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * Small rules of domain objects, each checked from both sides.
 */
final class SemanticsTest extends TestCase
{
    public function testJoiningAndLeavingNeedPresenceToChange(): void
    {
        $ann = new User(new UserId(7), 'Ann');
        $change = static fn(bool $before, bool $after): MembershipChange => new MembershipChange(
            new Supergroup(new ChatId(-100), 'G'),
            $ann,
            new DateTimeImmutable('@0'),
            $before ? new RegularMember($ann) : new LeftMember($ann),
            $after ? new RegularMember($ann) : new LeftMember($ann),
        );

        self::assertTrue($change(false, true)->joined());
        self::assertFalse($change(true, true)->joined());
        self::assertFalse($change(false, false)->joined());
        self::assertTrue($change(true, false)->left());
        self::assertFalse($change(true, true)->left());
    }

    public function testLocalFilesMustBeReadableFilesAndStreams(): void
    {
        self::assertSame(basename(__FILE__), LocalFile::fromPath(__FILE__)->filename);
        self::assertSame('given.php', LocalFile::fromPath(__FILE__, 'given.php')->filename);
        self::assertThrows(static fn() => LocalFile::fromPath(__DIR__));
        // @phpstan-ignore argument.type (a non-stream is the point, checked at run time)
        self::assertThrows(static fn() => LocalFile::fromStream('not a stream', 'a.txt'));
    }

    public function testTelegramLinksAreRefusedWhereTelegramMustDownload(): void
    {
        foreach (['tg://resolve', 'TG://resolve'] as $url) {
            self::assertThrows(static fn() => new RemoteFile($url));
            self::assertThrows(static fn() => Media::url($url));
            self::assertThrows(static fn() => new LinkAttachment($url));
        }

        self::assertTrue((new Url('HTTPS://example.com'))->isHttps());
        self::assertFalse((new Url('http://example.com'))->isHttps());
        self::assertSame('TG://resolve', (new Url('TG://resolve'))->value);
    }

    public function testEachButtonOfAColumnHasItsRow(): void
    {
        self::assertCount(3, InlineKeyboard::column(new CallbackButton('a', 'a'), new CallbackButton('b', 'b'), new CallbackButton('c', 'c'))->rows);
    }

    public function testATaskIsDoneWhenSomeoneOrSomeTimeCompletedIt(): void
    {
        $task = static fn(?User $by, ?DateTimeImmutable $at): ChecklistTask => new ChecklistTask(new ChecklistTaskId(1), new FormattedText('a'), $by, $at);

        self::assertTrue($task(new User(new UserId(7), 'Ann'), null)->isDone());
        self::assertTrue($task(null, new DateTimeImmutable('@1'))->isDone());
        self::assertFalse($task(null, null)->isDone());
    }

    public function testLinkPreviewMediaIsSmallOrLarge(): void
    {
        self::assertTrue((new LinkPreviewOptions(preferSmallMedia: true))->preferSmallMedia);
        self::assertTrue((new LinkPreviewOptions(preferLargeMedia: true))->preferLargeMedia);
        self::assertThrows(static fn() => new LinkPreviewOptions(preferSmallMedia: true, preferLargeMedia: true));
    }

    public function testQuotesKeepTheirKind(): void
    {
        $rich = new PlainText('q');

        self::assertSame($rich, (new ReplyTo(new MessageId(1), quote: $rich))->quote);
        self::assertEquals(MessageText::of('q'), (new ReplyTo(new MessageId(1), quote: 'q'))->quote);
        self::assertNull((new ReplyTo(new MessageId(1)))->quote);
    }

    public function testOptionsKeepWhatWasSetBefore(): void
    {
        $options = (new SendOptions(effect: new MessageEffectId('e')))->inThread(new MessageThreadId(5));

        self::assertEquals(new MessageEffectId('e'), $options->effect);
    }

    public function testCustomEmojiReactionsAreEqualByEmoji(): void
    {
        $reaction = new CustomEmojiReaction(new CustomEmojiId('1'));

        self::assertTrue($reaction->equals(new CustomEmojiReaction(new CustomEmojiId('1'))));
        self::assertFalse($reaction->equals(new CustomEmojiReaction(new CustomEmojiId('2'))));
        self::assertFalse($reaction->equals(new EmojiReaction('👍')));
    }

    public function testCellsSpanAtLeastOneRowAndColumn(): void
    {
        self::assertThrows(static fn() => new TableCell(null, rowspan: 0));
        self::assertThrows(static fn() => new TableCell(null, colspan: 0));
    }

    public function testTranslationsBelongToIdentityAndAddressDocuments(): void
    {
        foreach ([PassportElementType::Passport, PassportElementType::UtilityBill] as $type) {
            self::assertSame($type, (new TranslationFileError($type, 'h', 'm'))->type);
            self::assertSame($type, (new TranslationFilesError($type, ['h'], 'm'))->type);
        }

        self::assertThrows(static fn() => new TranslationFileError(PassportElementType::PhoneNumber, 'h', 'm'));
        self::assertThrows(static fn() => new TranslationFilesError(PassportElementType::PhoneNumber, ['h'], 'm'));
    }

    public function testNanostarsStayWithinAStar(): void
    {
        self::assertSame(999_999_999, (new StarBalance(0, 999_999_999))->nanostars);
        self::assertSame(-999_999_999, (new StarBalance(0, -999_999_999))->nanostars);
        self::assertThrows(static fn() => new StarBalance(0, 1_000_000_000));
        self::assertThrows(static fn() => new StarBalance(0, -1_000_000_000));
    }

    public function testStarsInvoicePriceIsLabelledByTheTitleUnlessGiven(): void
    {
        self::assertSame('Pro', StarsInvoice::create('Pro', 'D', 'p', 5)->prices()[0]->label);
        self::assertSame('Month', StarsInvoice::create('Pro', 'D', 'p', 5, 'Month')->prices()[0]->label);
    }

    public function testAnAnswerIsRetractedOnlyWithoutAnyChoice(): void
    {
        $poll = new PollId('p');
        $ann = new User(new UserId(7), 'Ann');

        self::assertTrue((new PollAnswer($poll, $ann, [], []))->isRetracted());
        self::assertFalse((new PollAnswer($poll, $ann, [0], []))->isRetracted());
        self::assertFalse((new PollAnswer($poll, $ann, [], [new PollOptionId('a')]))->isRetracted());
    }

    public function testAreasAreUprightWithSharpCornersByDefault(): void
    {
        $position = new AreaPosition(1, 2, 3, 4);

        self::assertSame([0.0, 0.0], [$position->rotation, $position->cornerRadius]);
    }

    public function testEscapedHtmlKeepsQuotesAndReplacesBrokenBytes(): void
    {
        self::assertSame('"a" &lt;b&gt; \'c\'', MessageText::escapeHtml('"a" <b> \'c\''));
        self::assertSame("\u{FFFD}", MessageText::escapeHtml("\xFF"));
    }

    public function testWidgetHtmlFitsWhenCompressedAtTheMaximumLevel(): void
    {
        self::assertSame('<p>ok</p>', WidgetData::html('<p>ok</p>'));
        self::assertThrows(static fn() => WidgetData::html(random_bytes(5_000)));
    }

    public function testSecretsAreHiddenFromDumps(): void
    {
        self::assertSame(['botId' => 123, 'value' => '***'], BotToken::fromString('123:abc')->__debugInfo());
        self::assertSame(['value' => '***'], (new ProviderToken('284685063:TEST:abc'))->__debugInfo());
    }

    public function testRequestedContactsAreNotSharedWithTheProviderUnlessAsked(): void
    {
        $invoice = ProviderInvoice::create('1:t', 'T', 'D', 'p', new LabeledPrice('a', Money::of(1, 'EUR')))
            ->requestPhoneNumber()->requestEmail()->requestShippingAddress();

        self::assertFalse($invoice->contact->sharePhoneNumberWithProvider);
        self::assertFalse($invoice->contact->shareEmailWithProvider);
        self::assertFalse($invoice->isFlexible);
    }

    public function testProviderDataIsPlainJson(): void
    {
        $invoice = ProviderInvoice::create('1:t', 'T', 'D', 'p', new LabeledPrice('a', Money::of(1, 'EUR')))
            ->withProviderData(['name' => 'Zoë', 'url' => 'https://a/b']);

        self::assertSame('{"name":"Zoë","url":"https://a/b"}', $invoice->providerData);
    }

    public function testTipsAreInThePriceCurrency(): void
    {
        $invoice = ProviderInvoice::create('1:t', 'T', 'D', 'p', new LabeledPrice('a', Money::of(1, 'EUR')));

        self::assertThrows(static fn() => $invoice->withTips(Money::of(10, 'USD')));
        self::assertThrows(static fn() => $invoice->withTips(Money::of(10, 'EUR'), Money::of(5, 'USD')));
    }

    public function testMainFilesCountForBeingOnTelegram(): void
    {
        $local = LocalFile::fromContents('x', 'a.bin');

        self::assertFalse(RichMedia::storedOnTelegram(new VideoMessage($local)));
        self::assertFalse(RichMedia::storedOnTelegram(new AnimationMessage($local)));
        self::assertFalse(RichMedia::storedOnTelegram(new AudioMessage($local)));
        self::assertFalse(RichMedia::storedOnTelegram(new DocumentMessage($local)));
    }

    public function testCellsAreChecked(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Table cells: element [0] must be TableCell');

        new Table([[new stdClass()]]);
    }

    public function testNanostarsMayBeZeroWhateverTheStars(): void
    {
        self::assertSame(0, (new StarBalance(-1, 0))->nanostars);
        self::assertSame(0, (new StarBalance(1, 0))->nanostars);
        self::assertSame(-5, (new StarBalance(0, -5))->nanostars);
    }

    public function testCommandIsTheEntityAtTheStart(): void
    {
        $text = new FormattedText('/a /b', new BotCommandEntity(3, 2), new BotCommandEntity(0, 2));

        self::assertSame('a', $text->command()?->name);
    }

    public function testFirstButtonOfKeyedRowsIsFirst(): void
    {
        $keyboard = new InlineKeyboard(...['top' => ['first' => new PayButton('Pay')]]); // @phpstan-ignore argument.type (keys are dropped at runtime)

        self::assertCount(1, $keyboard->rows);
    }

    public function testCachedVideosAreNotEmbedded(): void
    {
        self::assertFalse(VideoResult::cached('r', new FileId('v'), 'T')->embedded);
    }

    private static function assertThrows(callable $call): void
    {
        try {
            $call();
        } catch (InvalidArgumentException $exception) {
            self::assertNotSame('', $exception->getMessage());

            return;
        }

        self::fail('Expected the call to be refused.');
    }
}
