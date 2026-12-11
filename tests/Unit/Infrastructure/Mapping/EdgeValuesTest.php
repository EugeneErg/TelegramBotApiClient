<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Checklist;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Text;
use EugeneErg\TelegramBotApiClient\Domain\Message\Forward\UnknownOrigin;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Text\Entity\UnknownEntity;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSecret;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\TestCase;

/**
 * Values at the edge of what Telegram sends map to the nearest meaningful one, not to an error.
 */
final class EdgeValuesTest extends TestCase
{
    public function testUnknownEntityIsKeptWithinTheText(): void
    {
        $content = self::message(['text' => 'hello', 'entities' => [
            ['type' => 'sparkle', 'offset' => 0, 'length' => 1],
            ['type' => 'sparkle', 'offset' => -3, 'length' => 0],
        ]])->content;

        self::assertInstanceOf(Text::class, $content);
        $entities = $content->text->entities;
        self::assertContainsOnlyInstancesOf(UnknownEntity::class, $entities);
        self::assertSame([[0, 1], [0, 1]], array_map(static fn(UnknownEntity $entity): array => [$entity->offset, $entity->length], $entities));
    }

    public function testUnknownOriginWithoutDateIsDatedTheEpoch(): void
    {
        $origin = self::message(['text' => 'hi', 'forward_origin' => ['type' => 'time_machine']])->forward?->origin;

        self::assertInstanceOf(UnknownOrigin::class, $origin);
        self::assertSame(0, $origin->sentAt->getTimestamp());
    }

    public function testChecklistTaskCompletedAtZeroIsNotDone(): void
    {
        $content = self::message(['checklist' => ['title' => 'Plan', 'tasks' => [
            ['id' => 1, 'text' => 'open', 'completion_date' => 0],
            ['id' => 2, 'text' => 'done', 'completion_date' => 1],
        ]]])->content;

        self::assertInstanceOf(Checklist::class, $content);
        self::assertNull($content->tasks[0]->completedAt);
        self::assertSame(1, $content->tasks[1]->completedAt?->getTimestamp());
    }

    public function testGeneratedWebhookSecretCarries256Bits(): void
    {
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/D', WebhookSecret::generate()->value);
    }

    /**
     * @param array<string, mixed> $extra
     */
    private static function message(array $extra): Message
    {
        return Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, $extra), W\Message::class));
    }
}
