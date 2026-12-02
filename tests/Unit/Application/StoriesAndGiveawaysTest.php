<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\ForwardedStory;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Giveaway;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\GiveawayWinners;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\MessageContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service\GiveawayCompleted;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service\GiveawayCreated;
use EugeneErg\TelegramBotApiClient\Domain\Message\Reaction\EmojiReaction;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use EugeneErg\TelegramBotApiClient\Domain\Story\Area\AreaPosition;
use EugeneErg\TelegramBotApiClient\Domain\Story\Area\LinkArea;
use EugeneErg\TelegramBotApiClient\Domain\Story\Area\LocationArea;
use EugeneErg\TelegramBotApiClient\Domain\Story\Area\ReactionArea;
use EugeneErg\TelegramBotApiClient\Domain\Story\Area\StoryArea;
use EugeneErg\TelegramBotApiClient\Domain\Story\NewStory;
use EugeneErg\TelegramBotApiClient\Domain\Story\StoryId;
use EugeneErg\TelegramBotApiClient\Domain\Story\StoryPeriod;
use EugeneErg\TelegramBotApiClient\Domain\Story\StoryPhoto;
use EugeneErg\TelegramBotApiClient\Domain\Story\StoryVideo;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class StoriesAndGiveawaysTest extends TestCase
{
    public function testPostsAndManagesStories(): void
    {
        $client = new FakeRawClient(static fn(): W\Story => Wire::hydrate(['chat' => Fixtures::chat(42), 'id' => 9], W\Story::class));
        $business = Gateways::bot($client)->business(new BusinessConnectionId('bc'));
        $position = new AreaPosition(50, 50, 20, 10);

        $story = $business->postStory(new NewStory(new StoryPhoto(LocalFile::fromContents('jpg', 'a.jpg')), 'Новинка', [
            new StoryArea($position, new LinkArea('https://example.com')),
            new StoryArea($position, new ReactionArea(new EmojiReaction('🔥'), dark: true)),
            new StoryArea($position, new LocationArea(new GeoPoint(1.5, 2.5), 'RU', city: 'Москва')),
        ]), StoryPeriod::TwelveHours, keepOnPage: true);
        $business->repostStory($story);
        $business->editStory($story, new NewStory(new StoryVideo(LocalFile::fromContents('mp4', 'a.mp4'), 10.0, animation: true)));
        $business->deleteStory(new StoryId(9));

        self::assertSame(9, $story->id->value);
        [$post, $repost, $edit, $delete] = $client->calls;
        self::assertInstanceOf(M\PostStory::class, $post);
        self::assertSame(43200, $post->activePeriod);
        self::assertTrue($post->postToChatPage);
        self::assertSame('Новинка', $post->caption);
        self::assertCount(3, $post->areas ?? []);
        self::assertEquals(new W\StoryAreaTypeLink('https://example.com'), $post->areas[0]->type);
        self::assertEquals(new W\StoryAreaTypeLocation(1.5, 2.5, new W\LocationAddress('RU', city: 'Москва')), $post->areas[2]->type);
        self::assertEquals(new M\RepostStory('bc', 42, 9, 86400), $repost);
        self::assertInstanceOf(M\EditStory::class, $edit);
        self::assertInstanceOf(W\InputStoryContentVideo::class, $edit->content);
        self::assertTrue($edit->content->isAnimation);
        self::assertEquals(new M\DeleteStory('bc', 9), $delete);
    }

    public function testForwardedStory(): void
    {
        $content = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['story' => ['chat' => Fixtures::chat(5), 'id' => 77]]), W\Message::class))->content;

        self::assertInstanceOf(ForwardedStory::class, $content);
        self::assertSame(77, $content->story->id->value);
    }

    public function testGiveaways(): void
    {
        $channel = ['id' => -1, 'type' => 'channel', 'title' => 'C'];

        $giveaway = $this->content(['giveaway' => ['chats' => [$channel], 'winners_selection_date' => 1700000000, 'winner_count' => 3, 'prize_star_count' => 500, 'country_codes' => ['RU']]]);
        self::assertInstanceOf(Giveaway::class, $giveaway);
        self::assertSame(500, $giveaway->prizeStars);
        self::assertSame(['RU'], $giveaway->countryCodes);

        $winners = $this->content(['giveaway_winners' => ['chat' => $channel, 'giveaway_message_id' => 5, 'winners_selection_date' => 1700000000, 'winner_count' => 1, 'winners' => [Fixtures::user()]]]);
        self::assertInstanceOf(GiveawayWinners::class, $winners);
        self::assertSame(5, $winners->giveawayMessage->value);
        self::assertCount(1, $winners->winners);

        self::assertInstanceOf(GiveawayCreated::class, $this->content(['giveaway_created' => []]));
        $completed = $this->content(['giveaway_completed' => ['winner_count' => 3, 'unclaimed_prize_count' => 1]]);
        self::assertInstanceOf(GiveawayCompleted::class, $completed);
        self::assertSame(1, $completed->unclaimedPrizeCount);
    }

    public function testLimits(): void
    {
        foreach ([
            static fn() => new NewStory(new StoryPhoto(LocalFile::fromContents('jpg', 'a.jpg')), str_repeat('a', 2049)),
            static fn() => new StoryVideo(LocalFile::fromContents('mp4', 'a.mp4'), 61.0),
        ] as $create) {
            try {
                $create();
                self::fail('Expected an exception.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function content(array $extra): MessageContent
    {
        return Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, $extra), W\Message::class))->content;
    }
}
