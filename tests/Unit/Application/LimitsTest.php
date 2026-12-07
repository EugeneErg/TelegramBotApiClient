<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use Closure;
use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Application\BusinessActions;
use EugeneErg\TelegramBotApiClient\Domain\Bot\BotCommand;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerFormat;
use EugeneErg\TelegramBotApiClient\Domain\Gift\GiftId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Result\Article;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Sticker\NewSticker;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetId;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Limits the Bot API documents for a call are checked before the call is made:
 * the last allowed value goes through, the first value past it fails without a request.
 */
final class LimitsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(Bot, int): void, list<int>, list<int>}>
     */
    public static function limits(): iterable
    {
        $post = new ChatMessage(new ChatId(-100), new MessageId(1));
        $text = static fn(int $length): string => str_repeat('я', $length);
        $ids = static fn(int $count): array => $count <= 0 ? [] : range(1, $count);
        $sticker = new NewSticker(new FileId('s'), StickerFormat::Static, ['😀']);

        yield 'game score' => [static function (Bot $bot, int $n) use ($post): void {
            $bot->setGameScore($post, 7, $n);
        }, [0], [-1]];
        yield 'widget cache time' => [static function (Bot $bot, int $n): void {
            $bot->editSharedWidgetData(new WidgetId('w'), '{}', Duration::seconds($n));
        }, [5, 3600], [4, 3601]];
        yield 'decline comment' => [static function (Bot $bot, int $n) use ($post, $text): void {
            $bot->declineSuggestedPost($post, $text($n));
        }, [128], [129]];
        yield 'forward many' => [static function (Bot $bot, int $n) use ($ids): void {
            $bot->forwardMany(-100, $ids($n), 42); // @phpstan-ignore argument.type (an empty list is checked at runtime)
        }, [1, 100], [0, 101]];
        yield 'copy many' => [static function (Bot $bot, int $n) use ($ids): void {
            $bot->copyMany(-100, $ids($n), 42); // @phpstan-ignore argument.type (an empty list is checked at runtime)
        }, [1, 100], [0, 101]];

        yield 'business delete' => [static function (Bot $bot, int $n) use ($ids): void {
            self::business($bot)->deleteMessages($ids($n)); // @phpstan-ignore argument.type (an empty list is checked at runtime)
        }, [1, 100], [0, 101]];
        yield 'business first name' => [static function (Bot $bot, int $n) use ($text): void {
            self::business($bot)->setName($text($n));
        }, [64], [65]];
        yield 'business last name' => [static function (Bot $bot, int $n) use ($text): void {
            self::business($bot)->setName('A', $text($n));
        }, [64], [65]];
        yield 'business username' => [static function (Bot $bot, int $n): void {
            self::business($bot)->setUsername(str_repeat('a', $n));
        }, [32], [33]];
        yield 'business bio' => [static function (Bot $bot, int $n) use ($text): void {
            self::business($bot)->setBio($text($n));
        }, [140], [141]];
        yield 'business stars' => [static function (Bot $bot, int $n): void {
            self::business($bot)->transferStarsToBot($n);
        }, [1, 10000], [0, 10001]];

        yield 'administrator title' => [static function (Bot $bot, int $n) use ($text): void {
            $bot->chat(-100)->setAdministratorTitle(7, $text($n));
        }, [16], [17]];
        yield 'chat title' => [static function (Bot $bot, int $n) use ($text): void {
            $bot->chat(-100)->setTitle($text($n));
        }, [128], [129]];
        yield 'chat description' => [static function (Bot $bot, int $n) use ($text): void {
            $bot->chat(-100)->setDescription($text($n));
        }, [255], [256]];
        yield 'subscription price' => [static function (Bot $bot, int $n): void {
            $bot->chat(-100)->createSubscriptionInviteLink($n);
        }, [1, 10000], [0, 10001]];
        yield 'subscription link name' => [static function (Bot $bot, int $n) use ($text): void {
            $bot->chat(-100)->createSubscriptionInviteLink(5, $text($n));
        }, [32], [33]];
        yield 'topic name' => [static function (Bot $bot, int $n) use ($text): void {
            $bot->chat(-100)->createTopic($text($n));
        }, [1, 128], [129]];

        yield 'sticker set size' => [static function (Bot $bot, int $n) use ($sticker): void {
            $bot->stickers()->create(7, 'set_by_bot', 'Set', array_fill(0, $n, $sticker)); // @phpstan-ignore argument.type (an empty list is checked at runtime)
        }, [1, 50], [0, 51]];
        yield 'sticker set title' => [static function (Bot $bot, int $n) use ($text): void {
            $bot->stickers()->rename('set_by_bot', $text($n));
        }, [1, 64], [0, 65]];
        yield 'sticker emoji' => [static function (Bot $bot, int $n): void {
            $bot->stickers()->setEmoji(new FileId('s'), '😀', ...array_fill(0, $n - 1, '😀'));
        }, [1, 20], [21]];
        yield 'sticker keyword count' => [static function (Bot $bot, int $n): void {
            $bot->stickers()->setKeywords(new FileId('s'), ...array_fill(0, $n, 'a'));
        }, [0, 20], [21]];
        yield 'sticker keyword length' => [static function (Bot $bot, int $n) use ($text): void {
            $bot->stickers()->setKeywords(new FileId('s'), $text($n));
        }, [64], [65]];

        yield 'bot name' => [static function (Bot $bot, int $n) use ($text): void {
            $bot->settings()->setName($text($n));
        }, [64], [65]];
        yield 'bot description' => [static function (Bot $bot, int $n) use ($text): void {
            $bot->settings()->setDescription($text($n));
        }, [512], [513]];
        yield 'bot short description' => [static function (Bot $bot, int $n) use ($text): void {
            $bot->settings()->setShortDescription($text($n));
        }, [120], [121]];
        yield 'bot commands' => [static function (Bot $bot, int $n): void {
            $bot->settings()->setCommands(array_map(static fn(int $i): BotCommand => new BotCommand('c' . $i, 'd'), range(1, $n)));
        }, [100], [101]];
        yield 'gift text' => [static function (Bot $bot, int $n) use ($text): void {
            $bot->gifts()->send(new UserId(7), new GiftId('g'), $text($n));
        }, [128], [129]];
        yield 'managed bot access' => [static function (Bot $bot, int $n): void {
            $bot->managedBot(9)->restrictAccess(range(1, $n));
        }, [10], [11]];
        yield 'star transactions page' => [static function (Bot $bot, int $n): void {
            $bot->stars()->transactions(limit: $n);
        }, [1, 100], [0, 101]];
        yield 'star transactions offset' => [static function (Bot $bot, int $n): void {
            $bot->stars()->transactions($n);
        }, [0], [-1]];
        yield 'personal chat messages' => [static function (Bot $bot, int $n): void {
            $bot->user(7)->personalChatMessages($n);
        }, [1, 20], [0, 21]];
        yield 'profile photos page' => [static function (Bot $bot, int $n): void {
            $bot->user(7)->profilePhotos(limit: $n);
        }, [1, 100], [0, 101]];
        yield 'profile photos offset' => [static function (Bot $bot, int $n): void {
            $bot->user(7)->profilePhotos($n);
        }, [0], [-1]];
        yield 'profile audios page' => [static function (Bot $bot, int $n): void {
            $bot->user(7)->profileAudios(limit: $n);
        }, [1, 100], [0, 101]];
        yield 'verification description' => [static function (Bot $bot, int $n) use ($text): void {
            $bot->user(7)->verify($text($n));
        }, [70], [71]];
    }

    /**
     * @param Closure(Bot, int): void $call
     * @param list<int> $valid
     * @param list<int> $invalid
     */
    #[DataProvider('limits')]
    public function testLimitIsCheckedBeforeTheCall(Closure $call, array $valid, array $invalid): void
    {
        foreach ($valid as $value) {
            $fake = new FakeTelegram();
            $call($fake->telegram()->bot(), $value);
            self::assertCount(1, $fake->calls(), sprintf('%d is allowed', $value));
        }

        foreach ($invalid as $value) {
            $fake = new FakeTelegram();

            try {
                $call($fake->telegram()->bot(), $value);
                self::fail(sprintf('%d was accepted', $value));
            } catch (InvalidArgumentException) {
                self::assertSame([], $fake->calls(), sprintf('%d reached Telegram', $value));
            }
        }
    }

    public function testSharingNeedsAKindOfChat(): void
    {
        $fake = new FakeTelegram();
        $bot = $fake->telegram()->bot();
        $article = new Article('a', 'A', TextMessage::plain('a'));

        $bot->savePreparedInlineMessage(7, $article, allowChannels: true);

        $this->expectException(InvalidArgumentException::class);
        $bot->savePreparedInlineMessage(7, $article);
    }

    public function testInviteLinkMustNotBeEmpty(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new FakeTelegram())->telegram()->bot()->chat(-100)->revokeInviteLink('');
    }

    private static function business(Bot $bot): BusinessActions
    {
        return $bot->business(new BusinessConnectionId('bc'));
    }
}
