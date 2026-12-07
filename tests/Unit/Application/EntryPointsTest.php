<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use Closure;
use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Application\Update\UpdateDispatcher;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdminRight;
use EugeneErg\TelegramBotApiClient\Domain\Gift\GiftQuery;
use EugeneErg\TelegramBotApiClient\Domain\Gift\SavedFilter;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\LinkPreviewOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Update\MessageReceived;
use EugeneErg\TelegramBotApiClient\Infrastructure\Event\EventDispatcher;
use EugeneErg\TelegramBotApiClient\Infrastructure\Event\ListenerProvider;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * Public calls that are otherwise only reached through other calls, each used directly.
 */
final class EntryPointsTest extends TestCase
{
    public function testOneUpdateIsDispatched(): void
    {
        $received = [];
        $provider = (new ListenerProvider())->listen(MessageReceived::class, static function (MessageReceived $event) use (&$received): void {
            $received[] = $event;
        });
        $fake = new FakeTelegram();

        (new UpdateDispatcher(new EventDispatcher($provider)))->dispatch($fake->textMessage('hi'));

        self::assertCount(1, $received);
    }

    public function testBusinessGiftsAreFiltered(): void
    {
        $fake = new FakeTelegram();
        $fake->telegram()->bot()->business(new BusinessConnectionId('bc'))->gifts(new GiftQuery(unlimited: false), SavedFilter::UnsavedOnly);
        $call = $fake->lastCall('getBusinessAccountGifts');

        self::assertTrue($call->parameter('exclude_unlimited'));
        self::assertTrue($call->parameter('exclude_saved'));
        self::assertFalse($call->has('exclude_unsaved'));
        self::assertFalse($call->has('exclude_unique'));
    }

    public function testDefaultAdministratorRightsAreRead(): void
    {
        $fake = (new FakeTelegram())->willReturn('getMyDefaultAdministratorRights', ['is_anonymous' => true, 'can_manage_chat' => true]);

        $rights = $fake->telegram()->bot()->settings()->defaultAdministratorRights(forChannels: true);

        self::assertTrue($rights->anonymous);
        self::assertSame([AdminRight::ManageChat], $rights->granted);
        self::assertTrue($fake->lastCall('getMyDefaultAdministratorRights')->parameter('for_channels'));
    }

    public function testEditedTextKeepsItsLinkPreviewOptions(): void
    {
        $fake = new FakeTelegram();
        $fake->telegram()->bot()->editText(new ChatMessage(new ChatId(-100), new MessageId(1)), 'hi', linkPreview: new LinkPreviewOptions(disabled: true));

        self::assertSame(['is_disabled' => true], $fake->lastCall('editMessageText')->parameter('link_preview_options'));
    }

    /**
     * @return iterable<string, array{Closure(Bot, list<mixed>): void}>
     */
    public static function lists(): iterable
    {
        yield 'commands' => [static function (Bot $bot, array $wrong): void {
            // @phpstan-ignore argument.type (a wrong element is the point, checked at run time)
            $bot->settings()->setCommands($wrong);
        }];
        yield 'business messages' => [static function (Bot $bot, array $wrong): void {
            // @phpstan-ignore argument.type (a wrong element is the point, checked at run time)
            $bot->business(new BusinessConnectionId('bc'))->deleteMessages($wrong);
        }];
        yield 'copied messages' => [static function (Bot $bot, array $wrong): void {
            // @phpstan-ignore argument.type (a wrong element is the point, checked at run time)
            $bot->copyMany(-100, $wrong, 42);
        }];
        yield 'users with access' => [static function (Bot $bot, array $wrong): void {
            $bot->managedBot(5)->restrictAccess($wrong);
        }];
        yield 'new stickers' => [static function (Bot $bot, array $wrong): void {
            // @phpstan-ignore argument.type (a wrong element is the point, checked at run time)
            $bot->stickers()->create(7, 'set_by_bot', 'Set', $wrong);
        }];
        yield 'passport errors' => [static function (Bot $bot, array $wrong): void {
            $bot->user(7)->setPassportErrors($wrong);
        }];
    }

    /**
     * @param Closure(Bot, list<mixed>): void $call
     */
    #[DataProvider('lists')]
    public function testListsRefuseWrongElements(Closure $call): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('element [0] must be');

        $call((new FakeTelegram())->telegram()->bot(), [new stdClass()]);
    }
}
