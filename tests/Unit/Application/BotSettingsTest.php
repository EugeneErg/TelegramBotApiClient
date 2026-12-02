<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\Bot\BotCommand;
use EugeneErg\TelegramBotApiClient\Domain\Bot\BotSettingsChange;
use EugeneErg\TelegramBotApiClient\Domain\Bot\CallbackQueryMode;
use EugeneErg\TelegramBotApiClient\Domain\Bot\CommandScope;
use EugeneErg\TelegramBotApiClient\Domain\Bot\CommandsMenuButton;
use EugeneErg\TelegramBotApiClient\Domain\Bot\DefaultMenuButton;
use EugeneErg\TelegramBotApiClient\Domain\Bot\InlineFeedback;
use EugeneErg\TelegramBotApiClient\Domain\Bot\WebAppMenuButton;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdministratorRights;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdminRight;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class BotSettingsTest extends TestCase
{
    public function testCommandsWithScopes(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);
        $settings = Gateways::bot($client)->settings();

        $settings->setCommands([new BotCommand('start', 'Start'), new BotCommand('help', 'Help', ephemeral: true)]);
        $settings->setCommands([new BotCommand('ban', 'Ban')], CommandScope::chatAdministrators(new ChatId(-1)), 'ru');
        $settings->deleteCommands(CommandScope::chatMember(new ChatId(-1), new UserId(7)));

        self::assertEquals([
            new M\SetMyCommands([new W\BotCommand('start', 'Start'), new W\BotCommand('help', 'Help', true)], new W\BotCommandScopeDefault()),
            new M\SetMyCommands([new W\BotCommand('ban', 'Ban')], new W\BotCommandScopeChatAdministrators(-1), 'ru'),
            new M\DeleteMyCommands(new W\BotCommandScopeChatMember(-1, 7)),
        ], $client->calls);
    }

    public function testReadsCommands(): void
    {
        $client = new FakeRawClient(static fn(): array => [new W\BotCommand('start', 'Start')]);

        self::assertEquals([new BotCommand('start', 'Start')], Gateways::bot($client)->settings()->commands(CommandScope::allPrivateChats()));
        self::assertEquals(new M\GetMyCommands(new W\BotCommandScopeAllPrivateChats()), $client->lastCall());
    }

    public function testTexts(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);
        $settings = Gateways::bot($client)->settings();

        $settings->setName('Помощник', 'ru');
        $settings->setDescription(null, 'ru');
        $settings->setShortDescription('Helps');

        self::assertEquals([
            new M\SetMyName('Помощник', 'ru'),
            new M\SetMyDescription('', 'ru'),
            new M\SetMyShortDescription('Helps'),
        ], $client->calls);
    }

    public function testMenuButton(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);
        $settings = Gateways::bot($client)->settings();

        $settings->setMenuButton(new WebAppMenuButton('Shop', 'https://example.com/shop'), new User(new UserId(7), 'Ann'));
        $settings->setMenuButton(new CommandsMenuButton());

        self::assertEquals([
            new M\SetChatMenuButton(7, new W\MenuButtonWebApp('Shop', new W\WebAppInfo('https://example.com/shop'))),
            new M\SetChatMenuButton(null, new W\MenuButtonCommands()),
        ], $client->calls);

        $read = Gateways::bot(new FakeRawClient(static fn(): W\MenuButtonDefault => new W\MenuButtonDefault()))->settings()->menuButton();
        self::assertInstanceOf(DefaultMenuButton::class, $read);
    }

    public function testDefaultAdministratorRights(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);

        Gateways::bot($client)->settings()->setDefaultAdministratorRights(AdministratorRights::of(AdminRight::PostMessages), forChannels: true);

        $call = $client->lastCall();
        self::assertInstanceOf(M\SetMyDefaultAdministratorRights::class, $call);
        self::assertTrue($call->forChannels);
        self::assertTrue($call->rights?->canPostMessages);
        self::assertFalse($call->rights->canDeleteMessages);
    }

    public function testProfilePhotoAndSettings(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);
        $bot = Gateways::bot($client);

        $bot->settings()->setProfileAnimation(LocalFile::fromContents('video', 'a.mp4'), Duration::seconds(2));
        $bot->settings()->change(new BotSettingsChange(supportsInlineQueries: true, inlineFeedback: InlineFeedback::All, callbackQueryMode: CallbackQueryMode::Auto));
        $bot->logOut();
        $bot->closeInstance();

        [$photo, $change, $logOut, $close] = $client->calls;
        self::assertInstanceOf(M\SetMyProfilePhoto::class, $photo);
        self::assertInstanceOf(W\InputProfilePhotoAnimated::class, $photo->photo);
        self::assertSame(2.0, $photo->photo->mainFrameTimestamp);
        self::assertEquals(new M\SetMySettings(supportsInlineQueries: true, inlineFeedbackShareDenominator: 1, callbackQueryMode: 'auto'), $change);
        self::assertEquals(new M\LogOut(), $logOut);
        self::assertEquals(new M\Close(), $close);
    }

    public function testValidation(): void
    {
        $settings = Gateways::bot(new FakeRawClient(static fn(): bool => true))->settings();

        foreach ([
            static fn() => new BotCommand('Start', 'Upper case'),
            static fn() => new BotCommand('start', ''),
            static fn() => $settings->setCommands([new BotCommand('a', 'A'), new BotCommand('a', 'B')]),
            static fn() => $settings->setCommands(array_map(static fn(int $i): BotCommand => new BotCommand('c' . $i, 'C'), range(1, 101))),
            static fn() => $settings->setName('Bot', 'rus'),
            static fn() => $settings->setShortDescription(str_repeat('a', 121)),
            static fn() => new WebAppMenuButton('Shop', 'http://example.com'),
        ] as $call) {
            try {
                $call();
                self::fail('Expected an exception.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
