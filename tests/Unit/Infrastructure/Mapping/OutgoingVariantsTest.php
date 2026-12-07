<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use Closure;
use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Domain\Bot\BotCommand;
use EugeneErg\TelegramBotApiClient\Domain\Bot\CommandScope;
use EugeneErg\TelegramBotApiClient\Domain\Bot\CommandScopeKind;
use EugeneErg\TelegramBotApiClient\Domain\Bot\MenuButton;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\Album;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\AlbumItem;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\AnimationMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\AudioMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\DocumentMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\LivePhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PollChoice;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PollChoiceMedia;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PollMedia;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PollMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VideoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VoiceMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMedia;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMessage;
use EugeneErg\TelegramBotApiClient\Domain\Passport\PassportElementError;
use EugeneErg\TelegramBotApiClient\Domain\Story\Area\AreaKind;
use EugeneErg\TelegramBotApiClient\Domain\Story\Area\AreaPosition;
use EugeneErg\TelegramBotApiClient\Domain\Story\Area\StoryArea;
use EugeneErg\TelegramBotApiClient\Domain\Story\NewStory;
use EugeneErg\TelegramBotApiClient\Domain\Story\StoryPhoto;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Testing\FakeCall;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use EugeneErg\TelegramBotApiClient\Tests\Double\DomainBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every variant of every sealed hierarchy the library sends goes out as its own kind on the wire.
 */
final class OutgoingVariantsTest extends TestCase
{
    /**
     * @return iterable<string, array{class-string|list<class-string>, Closure(Bot, object): void, string, Closure(FakeCall): mixed}>
     */
    public static function hierarchies(): iterable
    {
        yield 'passport errors' => [
            PassportElementError::class,
            static function (Bot $bot, object $error): void {
                $bot->user(7)->setPassportErrors([$error]);
            },
            'setPassportDataErrors',
            static fn(FakeCall $call): mixed => self::at($call->parameter('errors'), 0, 'source'),
        ];
        yield 'menu buttons' => [
            MenuButton::class,
            static function (Bot $bot, object $button): void {
                self::assertInstanceOf(MenuButton::class, $button);
                $bot->settings()->setMenuButton($button);
            },
            'setChatMenuButton',
            static fn(FakeCall $call): mixed => self::at($call->parameter('menu_button'), 'type'),
        ];
        yield 'story areas' => [
            AreaKind::class,
            static function (Bot $bot, object $kind): void {
                self::assertInstanceOf(AreaKind::class, $kind);
                $bot->business(new BusinessConnectionId('bc'))->postStory(new NewStory(
                    new StoryPhoto(LocalFile::fromContents('jpeg', 'a.jpg')),
                    areas: [new StoryArea(new AreaPosition(1, 1, 1, 1), $kind)],
                ));
            },
            'postStory',
            static fn(FakeCall $call): mixed => self::at($call->parameter('areas'), 0, 'type', 'type'),
        ];
        yield 'album items' => [
            AlbumItem::class,
            static function (Bot $bot, object $item): void {
                self::assertTrue($item instanceof PhotoMessage || $item instanceof VideoMessage || $item instanceof LivePhotoMessage
                    || $item instanceof AudioMessage || $item instanceof DocumentMessage);
                $bot->sendAlbum(new Album($item, $item), 42);
            },
            'sendMediaGroup',
            static fn(FakeCall $call): mixed => self::at($call->parameter('media'), 0, 'type'),
        ];
        yield 'poll media' => [
            PollMedia::class,
            static function (Bot $bot, object $media): void {
                self::assertInstanceOf(PollMedia::class, $media);
                $bot->send(PollMessage::regular('Q', 'a', 'b')->withMedia($media), 42);
            },
            'sendPoll',
            static fn(FakeCall $call): mixed => self::at($call->parameter('media'), 'type'),
        ];
        yield 'poll choice media' => [
            PollChoiceMedia::class,
            static function (Bot $bot, object $media): void {
                self::assertInstanceOf(PollChoiceMedia::class, $media);
                $bot->send(PollMessage::regular('Q', new PollChoice('a', $media), 'b'), 42);
            },
            'sendPoll',
            static fn(FakeCall $call): mixed => self::at($call->parameter('options'), 0, 'media', 'type'),
        ];
        yield 'rich message media' => [
            [PhotoMessage::class, VideoMessage::class, AnimationMessage::class, AudioMessage::class, DocumentMessage::class, VoiceMessage::class],
            static function (Bot $bot, object $media): void {
                self::assertTrue($media instanceof PhotoMessage || $media instanceof VideoMessage || $media instanceof AnimationMessage
                    || $media instanceof AudioMessage || $media instanceof DocumentMessage || $media instanceof VoiceMessage);
                $bot->send(RichMessage::html('<p>a</p>', [new RichMedia('m', $media)]), 42);
            },
            'sendRichMessage',
            static fn(FakeCall $call): mixed => self::at($call->parameter('rich_message'), 'media', 0, 'media', 'type'),
        ];
    }

    /**
     * @param class-string|list<class-string> $hierarchy
     * @param Closure(Bot, object): void $send
     * @param Closure(FakeCall): mixed $kind
     */
    #[DataProvider('hierarchies')]
    public function testEveryVariantGoesOutAsItsOwnKind(string|array $hierarchy, Closure $send, string $method, Closure $kind): void
    {
        $kinds = [];

        foreach (is_array($hierarchy) ? $hierarchy : DomainBuilder::sealed($hierarchy) as $variant) {
            $fake = new FakeTelegram();
            $send($fake->telegram()->bot(), (new DomainBuilder())->build($variant));
            $kinds[$variant] = $kind($fake->lastCall($method));
        }

        self::assertSame(array_values(array_unique($kinds, SORT_REGULAR)), array_values($kinds), 'Two variants went out as the same kind.');
    }

    public function testEveryCommandScopeGoesOutAsItsOwnKind(): void
    {
        $chat = new ChatId(-100);
        $scopes = [
            CommandScope::default(),
            CommandScope::allPrivateChats(),
            CommandScope::allGroupChats(),
            CommandScope::allChatAdministrators(),
            CommandScope::chat($chat),
            CommandScope::chatAdministrators($chat),
            CommandScope::chatMember($chat, new UserId(7)),
        ];
        $kinds = [];

        foreach ($scopes as $scope) {
            $fake = new FakeTelegram();
            $fake->telegram()->bot()->settings()->setCommands([new BotCommand('start', 'Start')], $scope);
            $kinds[] = serialize(self::at($fake->lastCall('setMyCommands')->parameter('scope'), 'type'));
        }

        self::assertCount(count(CommandScopeKind::cases()), array_unique($kinds));
    }

    private static function at(mixed $value, int|string ...$path): mixed
    {
        foreach ($path as $key) {
            $value = is_array($value) ? $value[$key] ?? null : null;
        }

        return $value;
    }
}
