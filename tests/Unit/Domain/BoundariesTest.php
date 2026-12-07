<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use Closure;
use EugeneErg\TelegramBotApiClient\Domain\Bot\BotCommand;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\NewInviteLink;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerFormat;
use EugeneErg\TelegramBotApiClient\Domain\Gift\GiftQuery;
use EugeneErg\TelegramBotApiClient\Domain\Gift\PremiumPeriod;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineAnswer;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineResultId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Result\Article;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Thumbnail;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\CopyTextButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\InputFieldPlaceholder;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RequestChatButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RequestId;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RequestManagedBotButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RequestUsersButton;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\DiceEmoji;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ChecklistItem;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ChecklistMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\LiveLocationUpdate;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\LocationMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PaidMediaMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PaidPhoto;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PollChoice;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PollMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\Heading;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMedia;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\PlainText;
use EugeneErg\TelegramBotApiClient\Domain\Message\SuggestedPost\SuggestedPostPrice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\InvoiceDetails;
use EugeneErg\TelegramBotApiClient\Domain\Payment\LabeledPrice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ProviderInvoice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarBalance;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Stars;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Ton;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use EugeneErg\TelegramBotApiClient\Domain\Shared\StartParameter;
use EugeneErg\TelegramBotApiClient\Domain\Sticker\NewSticker;
use EugeneErg\TelegramBotApiClient\Domain\Sticker\StickerSetName;
use EugeneErg\TelegramBotApiClient\Domain\Story\NewStory;
use EugeneErg\TelegramBotApiClient\Domain\Story\StoryPhoto;
use EugeneErg\TelegramBotApiClient\Domain\Story\StoryVideo;
use EugeneErg\TelegramBotApiClient\Domain\Text\Command;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSecret;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSettings;
use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetData;
use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetMessage;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use EugeneErg\TelegramBotApiClient\Tests\Double\DomainBuilder;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every rule of the Bot API is checked right at its edge: the last allowed value passes, the first forbidden one fails.
 * Multibyte text checks that lengths are counted in characters, as Telegram counts them.
 */
final class BoundariesTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure, list<mixed>, list<mixed>}>
     */
    public static function rules(): iterable
    {
        $here = new GeoPoint(1, 1);
        $live = Duration::seconds(60);
        $text = static fn(int $length): string => str_repeat('я', $length);
        $options = static fn(int $count): array => array_map(static fn(int $i): string => 'option ' . $i, range(1, $count));

        yield 'poll question length' => [static fn(int $n) => PollMessage::regular($text($n), 'a'), [1, 300], [301]];
        yield 'poll question with markup is not counted' => [static fn(int $n) => PollMessage::regular(MessageText::html($text($n)), 'a'), [301], []];
        yield 'poll option count' => [static fn(int $n) => PollMessage::regular('Q', ...$options($n)), [1, 12], [13]];
        yield 'poll explanation length' => [static fn(int $n) => PollMessage::quiz('Q', ['a', 'b'], 0)->withExplanation($text($n)), [200], [201]];
        yield 'poll explanation with markup is not counted' => [static fn(int $n) => PollMessage::quiz('Q', ['a', 'b'], 0)->withExplanation(MessageText::html($text($n))), [201], []];
        yield 'poll description length' => [static fn(int $n) => PollMessage::regular('Q', 'a')->withDescription($text($n)), [1024], [1025]];
        yield 'poll description with markup is not counted' => [static fn(int $n) => PollMessage::regular('Q', 'a')->withDescription(MessageText::html($text($n))), [1025], []];
        yield 'poll open period' => [static fn(int $n) => PollMessage::regular('Q', 'a')->closeAfter(Duration::seconds($n)), [5, 2628000], [4, 2628001]];
        yield 'poll country count' => [static fn(int $n) => PollMessage::regular('Q', 'a')->onlyFromCountries(...array_fill(0, $n, 'US')), [1, 12], [13]];
        yield 'poll country code' => [static fn(string $code) => PollMessage::regular('Q', 'a')->onlyFromCountries($code), ['US'], ['us', 'USA', 'xUS', 'USx', "US\n", 'U']];
        yield 'quiz correct options' => [static fn(int ...$correct) => PollMessage::quiz('Q', ['a', 'b', 'c'], ...$correct), [[0], [2], [0, 2]], [[], [3], [1, 1], [2, 1], [-1]]];

        yield 'location accuracy' => [static fn(float $m) => new LocationMessage($here, horizontalAccuracy: $m), [0.0, 1500.0], [-0.1, 1500.1]];
        yield 'location heading' => [static fn(int $d) => new LocationMessage($here, livePeriod: $live, heading: $d), [1, 360], [0, 361]];
        yield 'location alert radius' => [static fn(int $m) => new LocationMessage($here, livePeriod: $live, proximityAlertRadius: $m), [1, 100000], [0, 100001]];
        yield 'location live period' => [static fn(int $s) => new LocationMessage($here, livePeriod: Duration::seconds($s)), [60, 86400, LocationMessage::LIVE_FOREVER], [59, 86401]];
        yield 'heading needs a live location' => [static fn(int $d) => new LocationMessage($here, heading: $d), [], [90]];
        yield 'live location update' => [static fn(?float $horizontalAccuracy = null, ?int $heading = null, ?int $proximityAlertRadius = null) => new LiveLocationUpdate($here, $horizontalAccuracy, $heading, $proximityAlertRadius), [['horizontalAccuracy' => 1500.0, 'heading' => 360, 'proximityAlertRadius' => 100000]], [['horizontalAccuracy' => 1501.0], ['heading' => 0], ['proximityAlertRadius' => 0]]];
        yield 'coordinates' => [static fn(float $latitude, float $longitude) => new GeoPoint($latitude, $longitude), [[-90.0, -180.0], [90.0, 180.0]], [[-90.1, 0.0], [90.1, 0.0], [0.0, -180.1], [0.0, 180.1]]];

        yield 'bot command name' => [static fn(string $name) => new BotCommand($name, 'D'), ['start', 'a_1'], ['Start', "start\n", 'x start', 'start!', '']];
        yield 'received command name' => [static fn(string $name) => new Command($name), ['Start_1'], ["start\n", '!start', 'start!', '']];
        yield 'start parameter' => [static fn(string $value) => new StartParameter($value), ['abc-_1'], ["abc\n", '!abc', 'abc!', '']];
        yield 'sticker set name' => [static fn(string $value) => new StickerSetName($value), ['set_by_bot'], ["set\n", '1set', 'set!', 'a__b']];
        yield 'webhook secret' => [static fn(string $value) => new WebhookSecret($value), ['abc-_1'], ["abc\n", '!abc', 'abc!', '']];
        yield 'suggested bot username' => [static fn(string $value) => new RequestManagedBotButton('Create', 1, suggestedUsername: $value), ['abcd_bot'], ["abcd_bot\n", '1abcd_bot', 'abcd_bot!', 'abc']];
        yield 'command language' => [static fn(string $language) => (new FakeTelegram())->telegram()->bot()->settings()->setCommands([new BotCommand('start', 'D')], language: $language), ['en'], ["en\n", 'EN', 'eng', 'e']];
        yield 'star balance' => [static fn(int $stars, int $nanostars) => new StarBalance($stars, $nanostars), [[0, 999999999], [0, -999999999], [1, 5], [-1, -5]], [[0, 1000000000], [0, -1000000000], [1, -1], [-1, 1]]];
        yield 'suggested post price in stars' => [static fn(int $n) => SuggestedPostPrice::check(Stars::amount($n)), [5, 100000], [4, 100001]];
        yield 'suggested post price in TON' => [static fn(int $n) => SuggestedPostPrice::check(Ton::nanotons($n)), [10_000_000, 10_000_000_000_000], [9_999_999, 10_000_000_000_001]];

        yield 'sticker emoji count' => [static fn(int $n) => new NewSticker(new FileId('f'), StickerFormat::Static, ['😀', ...array_fill(0, $n - 1, '😀')]), [1, 20], [21]];
        yield 'sticker keyword count' => [static fn(int $n) => new NewSticker(new FileId('f'), StickerFormat::Static, ['😀'], array_fill(0, $n, 'k')), [20], [21]];
        yield 'sticker keyword length' => [static fn(int $n) => new NewSticker(new FileId('f'), StickerFormat::Static, ['😀'], [$text($n)]), [64], [65]];

        yield 'checklist task count' => [static fn(int $n) => new ChecklistMessage('List', array_map(static fn(int $i) => new ChecklistItem($i, 'task'), range(1, max(1, $n)))), [1, 30], [31]];
        yield 'checklist title length' => [static fn(int $n) => new ChecklistMessage($text($n), [new ChecklistItem(1, 'task')]), [1, 255], [0, 256]];

        yield 'requested user count' => [static fn(int $n) => new RequestUsersButton('Pick', 1, maxQuantity: $n), [1, 10], [0, 11]];
        yield 'rich media id' => [static fn(string $id) => new RichMedia($id, new PhotoMessage(new FileId('p'))), ['a', str_repeat('a', 64), 'A-z_0'], ['', str_repeat('a', 65), '!a', 'a!', "a\n"]];

        $bytes = static fn(int $length): string => str_repeat('a', $length);
        $photo = new StoryPhoto(LocalFile::fromContents('jpeg', 'a.jpg'));
        $article = new Article('a', 'A', TextMessage::plain('a'));

        yield 'command description' => [static fn(int $n) => new BotCommand('start', $text($n)), [1, 256], [0, 257]];
        yield 'invite link name' => [static fn(int $n) => NewInviteLink::direct($text($n)), [32], [33]];
        yield 'invite link member limit' => [static fn(int $n) => NewInviteLink::direct(memberLimit: $n), [1, 99999], [0, 100000]];
        yield 'gift page size' => [static fn(int $n) => new GiftQuery(limit: $n), [1, 100], [0, 101]];
        yield 'inline answer size' => [static fn(int $n) => InlineAnswer::of(...array_map(static fn(int $i): Article => new Article('a' . $i, 'A', TextMessage::plain('a')), range(1, $n))), [50], [51]];
        yield 'inline next offset' => [static fn(int $n) => InlineAnswer::of($article)->nextPage($bytes($n)), [1, 64], [0, 65]];
        yield 'inline result id' => [static fn(int $n) => new InlineResultId($bytes($n)), [1, 64], [0, 65]];
        yield 'thumbnail width' => [static fn(int $n) => new Thumbnail('https://example.com/t.jpg', width: $n), [1], [0]];
        yield 'thumbnail height' => [static fn(int $n) => new Thumbnail('https://example.com/t.jpg', height: $n), [1], [0]];
        yield 'text to copy' => [static fn(int $n) => new CopyTextButton('Copy', $text($n)), [1, 256], [0, 257]];
        yield 'input placeholder' => [static fn(int $n) => new InputFieldPlaceholder($text($n)), [1, 64], [0, 65]];
        yield 'request id' => [static fn(int $n) => RequestId::check($n), [-2147483648, 2147483647], [-2147483649, 2147483648]];
        foreach ([RequestChatButton::class, RequestUsersButton::class, RequestManagedBotButton::class] as $button) {
            yield 'request id of ' . $button => [static fn(int $n) => (new DomainBuilder())->build($button, ['requestId' => $n]), [-2147483648, 2147483647], [-2147483649, 2147483648]];
        }
        yield 'checklist item' => [static fn(int $n) => new ChecklistItem(1, $text($n)), [1, 100], [0, 101]];
        yield 'paid media price' => [static fn(int $n) => new PaidMediaMessage($n, [new PaidPhoto(new FileId('p'))]), [1, 25000], [0, 25001]];
        yield 'paid media items' => [static fn(int $n) => new PaidMediaMessage(1, array_fill(0, $n, new PaidPhoto(new FileId('p')))), [1, 10], [11]]; // @phpstan-ignore argument.type (the size is checked at runtime)
        yield 'paid media payload' => [static fn(int $n) => new PaidMediaMessage(1, [new PaidPhoto(new FileId('p'))], payload: $bytes($n)), [128], [129]];
        yield 'poll choice' => [static fn(int $n) => new PollChoice($text($n)), [100], [101]];
        yield 'heading level' => [static fn(int $n) => new Heading(new PlainText('h'), $n), [1, 6], [0, 7]];
        yield 'invoice title' => [static fn(int $n) => new InvoiceDetails($text($n), 'd', 'p'), [1, 32], [0, 33]];
        yield 'invoice description' => [static fn(int $n) => new InvoiceDetails('t', $text($n), 'p'), [1, 255], [0, 256]];
        yield 'suggested tips' => [static fn(int $n) => ProviderInvoice::create('1:t', 'T', 'D', 'p', new LabeledPrice('a', Money::of(1, 'EUR')))->withTips(Money::of(10, 'EUR'), ...array_map(static fn(int $i): Money => Money::of($i, 'EUR'), range(1, $n))), [4], [5]];
        yield 'story caption' => [static fn(int $n) => new NewStory($photo, $text($n)), [2048], [2049]];
        yield 'story video length' => [static fn(float $n) => new StoryVideo(LocalFile::fromContents('mp4', 'a.mp4'), $n), [0.0, 60.0], [-0.1, 60.1]];
        yield 'webhook connections' => [static fn(int $n) => new WebhookSettings('https://example.com/hook', maxConnections: $n), [1, 100], [0, 101]];
        yield 'widget data' => [static fn(int $n) => WidgetData::check($bytes($n), 'data'), [1024], [1025]];
        yield 'widget code' => [static fn(int $n) => WidgetData::html($bytes($n)), [1, 32768], [0, 32769]];
        yield 'widget width' => [static fn(int $n) => new WidgetMessage('<p>x</p>', width: $n), [1], [0]];
        yield 'widget height' => [static fn(int $n) => new WidgetMessage('<p>x</p>', height: $n), [1], [0]];
        yield 'star fraction' => [static fn(int $n) => new StarBalance(0, $n), [-999999999, 999999999], [-1000000000, 1000000000]];
    }

    /**
     * @param list<mixed> $valid
     * @param list<mixed> $invalid
     */
    #[DataProvider('rules')]
    public function testRuleHoldsAtItsEdges(Closure $build, array $valid, array $invalid): void
    {
        foreach ($valid as $value) {
            is_array($value) ? $build(...$value) : $build($value);
        }

        $accepted = [];

        foreach ($invalid as $value) {
            try {
                is_array($value) ? $build(...$value) : $build($value);
                $accepted[] = $value;
            } catch (InvalidArgumentException) {
            }
        }

        self::assertSame([], $accepted, 'These values must be rejected.');
    }

    public function testDiceRanges(): void
    {
        self::assertSame(
            [6, 6, 6, 5, 5, 64],
            array_map(static fn(DiceEmoji $dice): int => $dice->maxValue(), DiceEmoji::cases()),
        );
    }

    public function testStickerNeedsAnEmoji(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new NewSticker(new FileId('f'), StickerFormat::Static, []); // @phpstan-ignore argument.type (runtime validation is tested)
    }

    public function testPremiumPrices(): void
    {
        self::assertSame([1000, 1500, 2500], array_map(static fn(PremiumPeriod $period): int => $period->stars(), PremiumPeriod::cases()));
    }
}
