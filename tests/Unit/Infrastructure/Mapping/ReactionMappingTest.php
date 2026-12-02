<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Channel;
use EugeneErg\TelegramBotApiClient\Domain\Message\Reaction\CustomEmojiReaction;
use EugeneErg\TelegramBotApiClient\Domain\Message\Reaction\EmojiReaction;
use EugeneErg\TelegramBotApiClient\Domain\Message\Reaction\PaidReaction;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Domain\Update;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\TestCase;

final class ReactionMappingTest extends TestCase
{
    private const GROUP = ['id' => -100, 'type' => 'supergroup', 'title' => 'G'];

    public function testReactionChange(): void
    {
        $update = Mappers::updates()->update(Wire::hydrate(['update_id' => 1, 'message_reaction' => [
            'chat' => self::GROUP, 'message_id' => 5, 'user' => Fixtures::user(), 'date' => 1700000000,
            'old_reaction' => [['type' => 'emoji', 'emoji' => '👍']],
            'new_reaction' => [['type' => 'emoji', 'emoji' => '👍'], ['type' => 'custom_emoji', 'custom_emoji_id' => 'e1'], ['type' => 'paid']],
        ]], W\Update::class));

        self::assertInstanceOf(Update\ReactionChanged::class, $update->event);
        $change = $update->event->change;
        self::assertInstanceOf(User::class, $change->by);
        self::assertSame(5, $change->messageId->value);
        self::assertEquals([new CustomEmojiReaction(new CustomEmojiId('e1')), new PaidReaction()], $change->added());
        self::assertSame([], $change->removed());
    }

    public function testReactionOnBehalfOfChat(): void
    {
        $change = Mappers::graph()->reactions()->change(Wire::hydrate([
            'chat' => self::GROUP, 'message_id' => 5, 'actor_chat' => ['id' => -200, 'type' => 'channel', 'title' => 'C'], 'date' => 1700000000,
            'old_reaction' => [['type' => 'emoji', 'emoji' => '👍']], 'new_reaction' => [],
        ], W\MessageReactionUpdated::class));

        self::assertInstanceOf(Channel::class, $change->by);
        self::assertEquals([new EmojiReaction('👍')], $change->removed());
    }

    public function testReactionCounts(): void
    {
        $update = Mappers::updates()->update(Wire::hydrate(['update_id' => 1, 'message_reaction_count' => [
            'chat' => self::GROUP, 'message_id' => 5, 'date' => 1700000000,
            'reactions' => [['type' => ['type' => 'emoji', 'emoji' => '🔥'], 'total_count' => 3]],
        ]], W\Update::class));

        self::assertInstanceOf(Update\ReactionCountsChanged::class, $update->event);
        self::assertEquals(new EmojiReaction('🔥'), $update->event->counts->counts[0]->reaction);
        self::assertSame(3, $update->event->counts->counts[0]->count);
    }
}
