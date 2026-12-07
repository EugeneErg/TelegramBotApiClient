<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerFormat;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Checklist;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Message\Sender\ChatSender;
use EugeneErg\TelegramBotApiClient\Domain\Message\Sender\UserSender;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction\UserPartner;
use EugeneErg\TelegramBotApiClient\Domain\Update\WidgetQueryReceived;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Testing\WireFaker;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\TestCase;

/**
 * Where Telegram names who or what by one of several fields, each field is read, and none at all is told apart.
 */
final class AlternativesTest extends TestCase
{
    public function testPollOptionAddedByAUserOrAChat(): void
    {
        $option = static fn(array $by): mixed => Mappers::polls()->poll(Wire::hydrate((new WireFaker(Wire::schema()))->object('Poll', [
            'options' => [['persistent_id' => 'o', 'text' => 'a', 'voter_count' => 0] + $by],
        ]), W\Poll::class))->options[0]->addedBy;

        self::assertInstanceOf(UserSender::class, $option(['added_by_user' => Fixtures::user()]));
        self::assertInstanceOf(ChatSender::class, $option(['added_by_chat' => Fixtures::supergroup()]));
        self::assertNull($option([]));
    }

    public function testPollAnswerByAUserOrAChat(): void
    {
        $voter = static fn(array $by): mixed => Mappers::polls()->answer(Wire::hydrate(['poll_id' => 'p', 'option_ids' => [0], 'option_persistent_ids' => ['o']] + $by, W\PollAnswer::class))->voter;

        self::assertInstanceOf(User::class, $voter(['user' => Fixtures::user()]));
        self::assertInstanceOf(Chat::class, $voter(['voter_chat' => Fixtures::supergroup()]));

        $this->expectException(MappingException::class);
        $voter([]);
    }

    public function testReactionByAUserOrAChat(): void
    {
        $by = static fn(array $by): mixed => Mappers::graph()->reactions()->change(Wire::hydrate([
            'chat' => Fixtures::supergroup(), 'message_id' => 1, 'date' => 1_700_000_000, 'old_reaction' => [], 'new_reaction' => [],
        ] + $by, W\MessageReactionUpdated::class))->by;

        self::assertInstanceOf(User::class, $by(['user' => Fixtures::user()]));
        self::assertInstanceOf(Chat::class, $by(['actor_chat' => Fixtures::supergroup()]));

        $this->expectException(MappingException::class);
        $by([]);
    }

    public function testCallbackQueryFromAMessageOrAnInlineMessage(): void
    {
        $origin = static fn(array $from): mixed => Mappers::updates()->callbackQuery(Wire::hydrate([
            'id' => 'q', 'from' => Fixtures::user(), 'chat_instance' => 'ci',
        ] + $from, W\CallbackQuery::class))->origin;

        self::assertInstanceOf(Message::class, $origin(['message' => Fixtures::message(1, ['text' => 'hi'])]));
        self::assertInstanceOf(InlineMessageId::class, $origin(['inline_message_id' => 'im']));

        $this->expectException(MappingException::class);
        $origin([]);
    }

    public function testAffiliateIsAUserOrAChatOrUnknown(): void
    {
        $receiver = static function (array $affiliate): mixed {
            $partner = Mappers::graph()->stars()->partner(Wire::hydrate([
                'type' => 'user', 'transaction_type' => 'invoice_payment', 'user' => Fixtures::user(),
                'affiliate' => ['commission_per_mille' => 100, 'amount' => 2] + $affiliate,
            ], W\TransactionPartner::class));

            return $partner instanceof UserPartner ? $partner->affiliate?->receiver : false;
        };

        self::assertInstanceOf(User::class, $receiver(['affiliate_user' => Fixtures::user()]));
        self::assertInstanceOf(Chat::class, $receiver(['affiliate_chat' => Fixtures::supergroup()]));
        self::assertNull($receiver([]));
    }

    public function testWidgetQueryFromAChatMessageOrAnInlineMessage(): void
    {
        $origin = static function (array $from): mixed {
            $update = Mappers::updates()->update(Wire::hydrate(['update_id' => 1, 'widget_query' => [
                'id' => 'w', 'from' => Fixtures::user(), 'type' => ['type' => 'data'], 'data' => 'd', 'chat_instance' => 'ci',
            ] + $from], W\Update::class));

            return $update->event instanceof WidgetQueryReceived ? $update->event->query->origin : false;
        };

        self::assertInstanceOf(ChatMessage::class, $origin(['chat' => Fixtures::supergroup(), 'message_id' => 5]));
        self::assertInstanceOf(InlineMessageId::class, $origin(['inline_message_id' => 'im']));
        self::assertNull($origin(['chat' => Fixtures::supergroup()]));
    }

    public function testChecklistTaskCompletedByAUserOrAChat(): void
    {
        $by = static function (array $by): mixed {
            $content = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['checklist' => [
                'title' => 'Plan', 'tasks' => [['id' => 1, 'text' => 'a', 'completion_date' => 1] + $by],
            ]]), W\Message::class))->content;

            return $content instanceof Checklist ? $content->tasks[0]->completedBy : false;
        };

        self::assertInstanceOf(User::class, $by(['completed_by_user' => Fixtures::user()]));
        self::assertInstanceOf(Chat::class, $by(['completed_by_chat' => Fixtures::supergroup()]));
    }

    public function testStickerFormat(): void
    {
        $format = static fn(array $flags): mixed => Mappers::graph()->files()->sticker(Wire::hydrate((new WireFaker(Wire::schema()))->object('Sticker', $flags), W\Sticker::class))->format;

        self::assertSame(StickerFormat::Static, $format([]));
        self::assertSame(StickerFormat::Animated, $format(['is_animated' => true]));
        self::assertSame(StickerFormat::Video, $format(['is_video' => true]));
    }
}
