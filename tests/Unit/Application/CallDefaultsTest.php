<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use Closure;
use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Application\BusinessActions;
use EugeneErg\TelegramBotApiClient\Domain\Bot\BotSettingsChange;
use EugeneErg\TelegramBotApiClient\Domain\Business\AcceptedGifts;
use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Gift\OwnedGiftId;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarsInvoice;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Story\NewStory;
use EugeneErg\TelegramBotApiClient\Domain\Story\StoryPhoto;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSettings;
use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetId;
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
            $bot->answerCallbackQuery(new CallbackQueryId('q'));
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
        yield 'game score keeps the message updated' => [static function (Bot $bot) use ($message): void {
            $bot->setGameScore($message, 7, 10);
        }, 'setGameScore', ['disable_edit_message']];
        yield 'default administrator rights for groups' => [static function (Bot $bot): void {
            $bot->settings()->defaultAdministratorRights();
        }, 'getMyDefaultAdministratorRights', ['for_channels']];
        yield 'settings changed partly' => [static function (Bot $bot): void {
            $bot->settings()->change(new BotSettingsChange(supportsInlineQueries: true));
        }, 'setMySettings', ['inline_feedback_share_denominator', 'callback_query_mode', 'can_join_groups']];
        yield 'custom emoji thumbnail removed' => [static function (Bot $bot): void {
            $bot->stickers()->setCustomEmojiThumbnail('set_by_bot', null);
        }, 'setCustomEmojiStickerSetThumbnail', ['custom_emoji_id']];
        yield 'webhook without secret' => [static function (Bot $bot): void {
            $bot->setWebhook(new WebhookSettings('https://example.com/hook'));
        }, 'setWebhook', ['secret_token']];
        yield 'shared widget without cache time' => [static function (Bot $bot): void {
            $bot->editSharedWidgetData(new WidgetId('w'), 'data');
        }, 'editSharedWidgetData', ['cache_time']];
        yield 'suggested post published now' => [static function (Bot $bot): void {
            $bot->approveSuggestedPost(new ChatMessage(new ChatId(-100), new MessageId(1)));
        }, 'approveSuggestedPost', ['send_date']];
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

    public function testGameScoreCanLeaveTheMessageAlone(): void
    {
        $fake = new FakeTelegram();
        $fake->telegram()->bot()->setGameScore(new InlineMessageId('im'), 7, 10, editMessage: false);
        $call = $fake->lastCall('setGameScore');

        self::assertTrue($call->parameter('disable_edit_message'));
        self::assertSame('im', $call->parameter('inline_message_id'));
    }

    public function testProfileAnimationMainFrameIsInSeconds(): void
    {
        $fake = new FakeTelegram();
        $settings = $fake->telegram()->bot()->settings();
        $settings->setProfileAnimation(LocalFile::fromContents('mp4', 'a.mp4'));
        $without = $fake->lastCall('setMyProfilePhoto')->parameter('photo');
        $settings->setProfileAnimation(LocalFile::fromContents('mp4', 'a.mp4'), Duration::seconds(2));
        $with = $fake->lastCall('setMyProfilePhoto')->parameter('photo');

        self::assertIsArray($without);
        self::assertArrayNotHasKey('main_frame_timestamp', $without);
        self::assertIsArray($with);
        self::assertSame(2.0, $with['main_frame_timestamp']);
    }

    public function testDraftThinkingSendsEmptyText(): void
    {
        $fake = new FakeTelegram();
        $fake->telegram()->bot()->draft(7)->thinking();

        self::assertSame('', $fake->lastCall('sendMessageDraft')->parameter('text'));
    }

    public function testGiftSettingsHideTheButtonUnlessAsked(): void
    {
        $fake = new FakeTelegram();
        $fake->telegram()->bot()->business(new BusinessConnectionId('bc'))->setGiftSettings(new AcceptedGifts());

        self::assertFalse($fake->lastCall('setBusinessAccountGiftSettings')->parameter('show_gift_button'));
    }

    /**
     * @return iterable<string, array{Closure(Bot, int|null): void, string, int}>
     */
    public static function pages(): iterable
    {
        yield 'star transactions' => [static function (Bot $bot, ?int $offset): void {
            $offset === null ? $bot->stars()->transactions() : $bot->stars()->transactions($offset);
        }, 'getStarTransactions', 100];
        yield 'profile photos' => [static function (Bot $bot, ?int $offset): void {
            $offset === null ? $bot->user(42)->profilePhotos() : $bot->user(42)->profilePhotos($offset);
        }, 'getUserProfilePhotos', 100];
        yield 'profile audios' => [static function (Bot $bot, ?int $offset): void {
            $offset === null ? $bot->user(42)->profileAudios() : $bot->user(42)->profileAudios($offset);
        }, 'getUserProfileAudios', 100];
    }

    /**
     * @param Closure(Bot, int|null): void $call
     */
    #[DataProvider('pages')]
    public function testPagesStartAtTheTopAndAreAsLongAsAllowed(Closure $call, string $method, int $limit): void
    {
        $fake = new FakeTelegram();
        $call($fake->telegram()->bot(), null);

        self::assertFalse($fake->lastCall($method)->has('offset'));
        self::assertSame($limit, $fake->lastCall($method)->parameter('limit'));

        $call($fake->telegram()->bot(), 5);

        self::assertSame(5, $fake->lastCall($method)->parameter('offset'));
    }

    public function testPersonalChatMessagesComeAsManyAsAllowed(): void
    {
        $fake = new FakeTelegram();
        $fake->telegram()->bot()->user(42)->personalChatMessages();

        self::assertSame(20, $fake->lastCall('getUserPersonalChatMessages')->parameter('limit'));
    }
}
