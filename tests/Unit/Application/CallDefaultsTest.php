<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use Closure;
use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Application\BusinessActions;
use EugeneErg\TelegramBotApiClient\Domain\Business\AcceptedGifts;
use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Gift\OwnedGiftId;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarsInvoice;
use EugeneErg\TelegramBotApiClient\Domain\Story\NewStory;
use EugeneErg\TelegramBotApiClient\Domain\Story\StoryPhoto;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A call made with its defaults sends none of the optional flags: Telegram's own default applies.
 */
final class CallDefaultsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(Bot): void, string, list<string>}>
     */
    public static function calls(): iterable
    {
        $message = new ChatMessage(new ChatId(-100), new MessageId(1));
        $business = static fn(Bot $bot): BusinessActions => $bot->business(new BusinessConnectionId('bc'));

        yield 'game score' => [static function (Bot $bot) use ($message): void {
            $bot->setGameScore($message, 7, 10);
        }, 'setGameScore', ['force']];
        yield 'copy many' => [static function (Bot $bot): void {
            $bot->copyMany(-100, [1], 42);
        }, 'copyMessages', ['remove_caption']];
        yield 'pin' => [static function (Bot $bot) use ($message): void {
            $bot->pin($message);
        }, 'pinChatMessage', ['disable_notification']];
        yield 'callback answer' => [static function (Bot $bot): void {
            $bot->answerCallback(new CallbackQueryId('q'));
        }, 'answerCallbackQuery', ['show_alert']];
        yield 'invoice link' => [static function (Bot $bot): void {
            $bot->createInvoiceLink(StarsInvoice::create('T', 'D', 'p', 5));
        }, 'createInvoiceLink', ['subscription_period', 'business_connection_id']];
        yield 'delete webhook' => [static function (Bot $bot): void {
            $bot->deleteWebhook();
        }, 'deleteWebhook', ['drop_pending_updates']];
        yield 'administrator rights' => [static function (Bot $bot): void {
            $bot->settings()->setDefaultAdministratorRights(null);
        }, 'setMyDefaultAdministratorRights', ['for_channels']];
        yield 'remove business photo' => [static function (Bot $bot) use ($business): void {
            $business($bot)->removeProfilePhoto();
        }, 'removeBusinessAccountProfilePhoto', ['is_public']];
        yield 'upgrade gift' => [static function (Bot $bot) use ($business): void {
            $business($bot)->upgradeGift(new OwnedGiftId('g'));
        }, 'upgradeGift', ['keep_original_details']];
        yield 'post story' => [static function (Bot $bot) use ($business): void {
            $business($bot)->postStory(new NewStory(new StoryPhoto(LocalFile::fromContents('jpeg', 'a.jpg'))));
        }, 'postStory', ['post_to_chat_page', 'protect_content']];
    }

    /**
     * @param Closure(Bot): void $call
     * @param list<string> $absent
     */
    #[DataProvider('calls')]
    public function testOptionalFlagsAreNotSent(Closure $call, string $method, array $absent): void
    {
        $fake = new FakeTelegram();
        $call($fake->telegram()->bot());

        $sent = $fake->lastCall($method);

        foreach ($absent as $parameter) {
            self::assertFalse($sent->has($parameter), $parameter);
        }
    }

    public function testGiftSettingsHideTheButtonUnlessAsked(): void
    {
        $fake = new FakeTelegram();
        $fake->telegram()->bot()->business(new BusinessConnectionId('bc'))->setGiftSettings(new AcceptedGifts());

        self::assertFalse($fake->lastCall('setBusinessAccountGiftSettings')->parameter('show_gift_button'));
    }
}
