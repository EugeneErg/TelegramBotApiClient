<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Domain\Bot\BotCommand;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Channel;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Supergroup;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\UnsupportedButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\UrlButton;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\Paragraph;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\UnsupportedBlock;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\ButtonText;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\RichText;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\UnsupportedRichText;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarBalance;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction\FragmentPartner;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction\UserPartner;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction\WithdrawalStatus;
use EugeneErg\TelegramBotApiClient\Domain\Text\Entity\Bold;
use EugeneErg\TelegramBotApiClient\Domain\Text\Entity\UnknownEntity;
use EugeneErg\TelegramBotApiClient\Domain\Update\UnsupportedUpdate;
use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateType;
use EugeneErg\TelegramBotApiClient\Domain\Update\WidgetQueryReceived;
use EugeneErg\TelegramBotApiClient\Domain\Widget\UnsupportedWidgetQueryKind;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use EugeneErg\TelegramBotApiClient\Testing\WireFaker;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\TestCase;

/**
 * Details of incoming objects that only show with the right values: given flags, filtered lists, fallbacks.
 */
final class InboundDetailsTest extends TestCase
{
    public function testFilteredListsStayLists(): void
    {
        $fake = (new FakeTelegram())->willReturn('getWebhookInfo', ['url' => '', 'has_custom_certificate' => false, 'pending_update_count' => 0, 'allowed_updates' => ['message', 'telepathy', 'poll']]);

        self::assertSame([UpdateType::Message, UpdateType::Poll], $fake->telegram()->bot()->webhookStatus()->allowedUpdates);

        $paid = self::content(['paid_media' => ['star_count' => 5, 'paid_media' => [
            ['type' => 'teleport'],
            ['type' => 'preview'],
        ]]]);
        self::assertInstanceOf(Content\PaidMedia::class, $paid);
        self::assertSame([0], array_keys($paid->items));
    }

    public function testGivenFlagsAndListsArrive(): void
    {
        $photo = self::content(['photo' => [Fixtures::photoSize('p', 10)], 'show_caption_above_media' => true]);
        $done = self::content(['checklist_tasks_done' => ['marked_as_done_task_ids' => [1], 'marked_as_not_done_task_ids' => [2, 3]]]);
        $poll = Mappers::polls()->poll(Wire::hydrate([
            'id' => 'p', 'question' => 'Q', 'options' => [['persistent_id' => 'o', 'text' => 'a', 'voter_count' => 0]],
            'total_voter_count' => 0, 'is_closed' => false, 'is_anonymous' => true, 'type' => 'regular', 'allows_multiple_answers' => false,
            'allows_revoting' => false, 'members_only' => false, 'country_codes' => ['DE'],
        ], W\Poll::class));

        self::assertInstanceOf(Content\Photo::class, $photo);
        self::assertTrue($photo->captionAboveMedia);
        self::assertInstanceOf(Content\Service\ChecklistTasksDone::class, $done);
        self::assertSame([2, 3], array_map(static fn($id): int => $id->value, $done->notDone));
        self::assertSame(['DE'], $poll->countryCodes);
    }

    public function testPassportElementFilesArrive(): void
    {
        $content = self::content(['passport_data' => [
            'data' => [['type' => 'utility_bill', 'hash' => 'h', 'files' => [['file_id' => 'f', 'file_unique_id' => 'fu', 'file_size' => 1, 'file_date' => 1]]]],
            'credentials' => ['data' => 'd', 'hash' => 'h', 'secret' => 's'],
        ]]);

        self::assertInstanceOf(Content\Service\PassportDataReceived::class, $content);
        self::assertCount(1, $content->elements[0]->files);
    }

    public function testSuggestedPostPaymentIsInStarsOrTon(): void
    {
        $paid = static fn(array $payment): mixed => self::content(['suggested_post_paid' => $payment]);

        $stars = $paid(['currency' => 'XTR', 'star_amount' => ['amount' => 5]]);
        $ton = $paid(['currency' => 'TON', 'amount' => 7]);

        self::assertInstanceOf(Content\Service\SuggestedPostPaid::class, $stars);
        self::assertEquals(new StarBalance(5), $stars->amount);
        self::assertInstanceOf(Content\Service\SuggestedPostPaid::class, $ton);
        self::assertSame(7, $ton->amount instanceof Money ? $ton->amount->amount : null);
        self::assertInstanceOf(Content\UnsupportedContent::class, $paid(['currency' => 'XTR', 'amount' => 7]));
        self::assertInstanceOf(Content\UnsupportedContent::class, $paid(['currency' => 'TON', 'star_amount' => ['amount' => 5]]));
        self::assertInstanceOf(Content\UnsupportedContent::class, $paid(['currency' => 'EUR', 'amount' => 7]));
    }

    public function testEmptyProviderChargeIdIsNone(): void
    {
        $payment = static fn(string $id): mixed => self::content(['successful_payment' => [
            'currency' => 'XTR', 'total_amount' => 5, 'invoice_payload' => 'p', 'telegram_payment_charge_id' => 't', 'provider_payment_charge_id' => $id,
        ]]);

        $empty = $payment('');
        $given = $payment('pc');

        self::assertInstanceOf(Content\Service\PaymentSucceeded::class, $empty);
        self::assertNull($empty->payment->providerChargeId);
        self::assertInstanceOf(Content\Service\PaymentSucceeded::class, $given);
        self::assertSame('pc', $given->payment->providerChargeId?->value);
    }

    public function testEntitiesAreReadByTheirTypeOnly(): void
    {
        $content = self::content(['text' => 'hello', 'entities' => [
            ['type' => 'bold', 'offset' => 0, 'length' => 1, 'url' => 'https://example.com'],
            ['type' => 'bold', 'offset' => 1, 'length' => 1, 'user' => Fixtures::user()],
            ['type' => 'bold', 'offset' => 2, 'length' => 1, 'custom_emoji_id' => '1'],
            ['type' => 'bold', 'offset' => 3, 'length' => 1, 'unix_time' => 1],
        ]]);

        self::assertInstanceOf(Content\Text::class, $content);
        self::assertContainsOnlyInstancesOf(Bold::class, $content->text->entities);
    }

    public function testGroupAndChannelTitlesArrive(): void
    {
        $chat = static fn(array $chat): mixed => Mappers::graph()->users()->chat(Wire::hydrate($chat, W\Chat::class));

        $group = $chat(['id' => -100, 'type' => 'supergroup', 'title' => 'Group']);
        $channel = $chat(['id' => -101, 'type' => 'channel', 'title' => 'News']);

        self::assertInstanceOf(Supergroup::class, $group);
        self::assertSame('Group', $group->title);
        self::assertInstanceOf(Channel::class, $channel);
        self::assertSame('News', $channel->title);
    }

    public function testUnknownKindsKeepTheirNameAndData(): void
    {
        $update = Mappers::updates()->update(Wire::hydrate(['update_id' => 1, 'teleportation' => ['to' => 'Mars'], 'transmutation' => []], W\Update::class))->event;
        $content = self::content(['teleport' => ['to' => 'Mars'], 'transmute' => []]);
        $widget = Mappers::updates()->update(Wire::hydrate(['update_id' => 1, 'widget_query' => [
            'id' => 'w', 'from' => Fixtures::user(), 'data' => 'd', 'chat_instance' => 'ci', 'type' => ['type' => 'hologram', 'depth' => 3],
        ]], W\Update::class))->event;

        self::assertInstanceOf(UnsupportedUpdate::class, $update);
        self::assertSame('teleportation', $update->type);
        self::assertInstanceOf(Content\UnsupportedContent::class, $content);
        self::assertSame('teleport', $content->kind);
        self::assertInstanceOf(WidgetQueryReceived::class, $widget);
        $kind = $widget->query->kind;
        self::assertInstanceOf(UnsupportedWidgetQueryKind::class, $kind);
        self::assertSame('hologram', $kind->type);
        self::assertSame(3, $kind->data['depth'] ?? null);
    }

    public function testInvalidValuesMakeAnUpdateUnsupported(): void
    {
        $poll = Mappers::updates()->update(Wire::hydrate(['update_id' => 1, 'poll' => (new WireFaker(Wire::schema()))->object('Poll', ['options' => []])], W\Update::class))->event;
        self::assertInstanceOf(UnsupportedUpdate::class, $poll);
        self::assertSame('A poll has at least one option.', $poll->reason);

        $event = Mappers::updates()->update(Wire::hydrate(['update_id' => 1, 'callback_query' => [
            'id' => 'q', 'from' => Fixtures::user(), 'chat_instance' => 'ci', 'inline_message_id' => 'im', 'data' => str_repeat('x', 65),
        ]], W\Update::class))->event;

        self::assertInstanceOf(UnsupportedUpdate::class, $event);
    }

    public function testFailedWithdrawalIsFailed(): void
    {
        $partner = Mappers::graph()->stars()->partner(Wire::hydrate(['type' => 'fragment', 'withdrawal_state' => ['type' => 'failed']], W\TransactionPartner::class));

        self::assertEquals(new FragmentPartner(WithdrawalStatus::Failed), $partner);
    }

    public function testUnknownPaidMediaAndEmptyPollMediaAreKeptAsUnknown(): void
    {
        self::assertNull(Mappers::graph()->media()->paidMediaItem(Wire::hydrate(['type' => 'hologram'], W\PaidMedia::class)));

        $media = Mappers::graph()->media()->pollMedia(Wire::hydrate([], W\PollMedia::class));
        self::assertInstanceOf(Content\UnsupportedContent::class, $media);
        self::assertSame('unknown', $media->kind);
    }

    public function testRichTextFallbacks(): void
    {
        $rich = static fn(array $block): mixed => self::content(['rich_message' => ['blocks' => [$block]]]);

        $unknownText = $rich(['type' => 'paragraph', 'text' => ['type' => 'sparkle', 'glow' => 2]]);
        $nested = $rich(['type' => 'paragraph', 'text' => ['a', ['b', 'c']]]);
        $badList = $rich(['type' => 'list', 'items' => [['label' => '1', 'blocks' => [], 'type' => 'runes']]]);
        $unknownBlock = $rich(['type' => 'hologram', 'depth' => 3, 'width' => 4]);
        $button = $rich(['type' => 'paragraph', 'text' => ['type' => 'button', 'button' => ['text' => '', 'url' => 'https://example.com']]]);

        self::assertInstanceOf(Content\RichContent::class, $unknownText);
        $text = self::paragraph($unknownText);
        self::assertInstanceOf(UnsupportedRichText::class, $text);
        self::assertSame('sparkle', $text->type);
        self::assertSame(2, $text->data['glow'] ?? null);
        self::assertInstanceOf(Content\RichContent::class, $nested);
        self::assertSame('abc', self::paragraph($nested)->plainText());
        self::assertInstanceOf(Content\RichContent::class, $badList);
        self::assertInstanceOf(UnsupportedBlock::class, $badList->blocks[0]);
        self::assertInstanceOf(Content\RichContent::class, $unknownBlock);
        self::assertInstanceOf(UnsupportedBlock::class, $unknownBlock->blocks[0]);
        self::assertSame(['depth' => 3, 'width' => 4], array_intersect_key($unknownBlock->blocks[0]->data, ['depth' => 0, 'width' => 0]));
        self::assertInstanceOf(Content\RichContent::class, $button);
        $text = self::paragraph($button);
        self::assertInstanceOf(ButtonText::class, $text);
        self::assertSame('?', $text->button->action?->text);
        self::assertInstanceOf(UrlButton::class, $text->button->action);
    }

    public function testResalePriceNeedsACurrencyAndAnAmount(): void
    {
        $price = static function (array $resale): mixed {
            $content = self::content(['unique_gift' => (new WireFaker(Wire::schema()))->object('UniqueGiftInfo', ['origin' => 'resale'] + $resale)]);

            return $content instanceof Content\Service\UniqueGiftReceived ? $content->lastResalePrice : false;
        };

        self::assertNotNull($price(['last_resale_currency' => 'XTR', 'last_resale_amount' => 5]));
        self::assertNull($price(['last_resale_currency' => '', 'last_resale_amount' => 5]));
        self::assertNull($price(['last_resale_amount' => 5]));
        self::assertNull($price(['last_resale_currency' => 'XTR']));
    }

    public function testButtonsOfAnUnknownStyleOrKindAreKeptAsUnsupportedWithAText(): void
    {
        $keyboard = static fn(array $button): mixed => self::message(['text' => 'hi', 'reply_markup' => ['inline_keyboard' => [[
            $button + ['text' => 'Go'],
            ['text' => 'Ok', 'callback_data' => 'ok'],
        ]]]])->keyboard?->rows[0] ?? [];

        self::assertInstanceOf(UnsupportedButton::class, $keyboard(['callback_data' => 'x', 'style' => 'neon'])[0] ?? null);
        self::assertNotInstanceOf(UnsupportedButton::class, $keyboard(['callback_data' => 'x', 'style' => 'danger'])[0] ?? null);
        self::assertNotInstanceOf(UnsupportedButton::class, $keyboard(['callback_data' => 'x'])[0] ?? null);

        $unknown = $keyboard(['text' => '', 'teleport' => true]);
        self::assertInstanceOf(UnsupportedButton::class, $unknown[0] ?? null);
        self::assertSame('?', $unknown[0]->text);
    }

    public function testForumTopicIconAndImplicitName(): void
    {
        $fake = (new FakeTelegram())->willReturn('createForumTopic', ['name' => 'T', 'icon_color' => 7322096, 'message_thread_id' => 5, 'icon_custom_emoji_id' => '42', 'is_name_implicit' => true]);

        $topic = $fake->telegram()->bot()->chat(-100)->createTopic('T');

        self::assertSame('42', $topic->icon?->value);
        self::assertTrue($topic->nameImplicit);
    }

    public function testEphemeralCommandsAreEphemeral(): void
    {
        $fake = (new FakeTelegram())->willReturn('getMyCommands', [['command' => 'start', 'description' => 'Start', 'is_ephemeral' => true]]);

        self::assertEquals([new BotCommand('start', 'Start', true)], $fake->telegram()->bot()->settings()->commands());
    }

    public function testCommandOfAMessageWithoutTextIsNone(): void
    {
        self::assertNull(self::message(['photo' => [Fixtures::photoSize('p', 10)]])->command());
        self::assertSame('start', self::message(['text' => '/start', 'entities' => [['type' => 'bot_command', 'offset' => 0, 'length' => 6]]])->command()?->name);
    }

    public function testCaptionOfEveryMediaIsItsText(): void
    {
        $faker = new WireFaker(Wire::schema());

        foreach (['photo' => [Fixtures::photoSize('p', 10)], 'video' => $faker->object('Video'), 'animation' => $faker->object('Animation'),
            'audio' => $faker->object('Audio'), 'document' => $faker->object('Document'), 'voice' => $faker->object('Voice')] as $kind => $media) {
            self::assertSame('caption', self::message([$kind => $media, 'caption' => 'caption'])->text()?->value, $kind);
        }

        self::assertNull(self::message(['sticker' => $faker->object('Sticker')])->text());
    }

    public function testWidgetCaptionMayBeAboveIt(): void
    {
        $widget = self::content(['widget' => ['html' => '<p>w</p>'], 'show_caption_above_media' => true]);

        self::assertInstanceOf(Content\WidgetContent::class, $widget);
        self::assertTrue($widget->captionAboveMedia);
    }

    public function testInvalidPollMediaIsKeptUnderItsKind(): void
    {
        $media = Mappers::graph()->media()->pollMedia(Wire::hydrate(['photo' => []], W\PollMedia::class));

        self::assertInstanceOf(Content\UnsupportedContent::class, $media);
        self::assertSame('photo', $media->kind);
    }

    public function testUnknownEntitiesAreNotTakenForKnownOnesByTheirFields(): void
    {
        $content = self::content(['text' => 'hello', 'entities' => [
            ['type' => 'sparkle', 'offset' => 0, 'length' => 1, 'url' => 'https://example.com'],
            ['type' => 'sparkle', 'offset' => 1, 'length' => 1, 'user' => Fixtures::user()],
            ['type' => 'sparkle', 'offset' => 2, 'length' => 1, 'custom_emoji_id' => '1'],
            ['type' => 'sparkle', 'offset' => 3, 'length' => 1, 'unix_time' => 1],
        ]]);

        self::assertInstanceOf(Content\Text::class, $content);
        self::assertContainsOnlyInstancesOf(UnknownEntity::class, $content->text->entities);
    }

    public function testPaidMediaOfAPurchaseSkipsUnknownItems(): void
    {
        $partner = Mappers::graph()->stars()->partner(Wire::hydrate([
            'type' => 'user', 'transaction_type' => 'paid_media_payment', 'user' => Fixtures::user(),
            'paid_media' => [['type' => 'teleport'], ['type' => 'preview'], ['type' => 'teleport'], ['type' => 'preview']],
        ], W\TransactionPartner::class));

        self::assertInstanceOf(UserPartner::class, $partner);
        self::assertCount(2, $partner->paidMedia);
        self::assertSame([0, 1], array_keys($partner->paidMedia));
        self::assertContainsOnlyInstancesOf(Content\PaidMediaPreview::class, $partner->paidMedia);
    }

    private static function paragraph(Content\RichContent $content): RichText
    {
        $block = $content->blocks[0];
        self::assertInstanceOf(Paragraph::class, $block);

        return $block->text;
    }

    /**
     * @param array<string, mixed> $fields
     */
    private static function content(array $fields): Content\MessageContent
    {
        return self::message($fields)->content;
    }

    /**
     * @param array<string, mixed> $fields
     */
    private static function message(array $fields): Message
    {
        return Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, $fields), W\Message::class));
    }
}
