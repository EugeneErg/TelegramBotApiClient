<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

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
use PHPUnit\Framework\TestCase;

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
}
