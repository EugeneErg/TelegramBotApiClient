<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Serialization;

use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PaidMediaMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PaidVideo;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ReplyTo;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\SendOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\PlainText;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\UnionDefinition;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\UnknownFields;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Lookalikes\Message as Lookalike;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * How a union picks its variant, and how fields unknown to the schema are kept.
 */
final class UnionsAndUnknownFieldsTest extends TestCase
{
    public function testUnionResolvesByStringOrIntAndFallsBackToItsDefaultFirst(): void
    {
        $union = new UnionDefinition('U', 'kind', ['a' => 'A', '7' => 'Seven'], default: 'D', fallback: 'F');
        $fallbackOnly = new UnionDefinition('U', 'kind', ['a' => 'A'], fallback: 'F');

        self::assertSame('A', $union->resolve('a'));
        self::assertSame('Seven', $union->resolve(7));
        self::assertSame('Seven', $union->resolve('7'));
        self::assertSame('D', $union->resolve('b'));
        self::assertSame('D', $union->resolve(1.5));
        self::assertSame('F', $fallbackOnly->resolve('b'));
        self::assertNull((new UnionDefinition('U', 'kind', ['a' => 'A']))->resolve('b'));
    }

    public function testUnknownFieldsOfEveryObjectAreKept(): void
    {
        $first = Wire::hydrate(Fixtures::message(1, ['text' => 'a', 'novelty' => 1]), W\Message::class);
        $second = Wire::hydrate(Fixtures::message(2, ['text' => 'b', 'surprise' => 2]), W\Message::class);

        self::assertSame(['novelty' => 1], UnknownFields::of($first));
        self::assertSame(['surprise' => 2], UnknownFields::of($second));
    }

    public function testOnlyWireTypesHaveAWireName(): void
    {
        self::assertSame('Message', Wire::schema()->typeNameOf(Wire::hydrate(Fixtures::message(1, ['text' => 'a']), W\Message::class)));
        self::assertNull(Wire::schema()->typeNameOf(new Lookalike()));
        self::assertNull(Wire::schema()->typeNameOf(new stdClass()));
        self::assertSame(W\InputFile::class, Wire::schema()->classOf('InputFile'));
    }

    public function testPaidVideoWithoutDurationSendsNone(): void
    {
        $fake = new FakeTelegram();
        $fake->telegram()->bot()->send(new PaidMediaMessage(5, [new PaidVideo(new FileId('v'))]), 42);
        $media = $fake->lastCall('sendPaidMedia')->parameter('media');

        self::assertIsArray($media);
        self::assertIsArray($media[0]);
        self::assertArrayNotHasKey('duration', $media[0]);
    }

    public function testASingleRichQuoteGoesOutAsAList(): void
    {
        $fake = new FakeTelegram();
        $fake->telegram()->bot()->send(new TextMessage('hi'), 42, options: (new SendOptions())->withReplyTo(new ReplyTo(new MessageId(1), quote: new PlainText('q'))));
        $reply = $fake->lastCall('sendMessage')->parameter('reply_parameters');

        self::assertIsArray($reply);
        self::assertIsArray($reply['quote_rich_texts'] ?? null);
        self::assertTrue(array_is_list($reply['quote_rich_texts']));
    }
}
