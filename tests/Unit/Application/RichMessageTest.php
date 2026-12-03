<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use Closure;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\AnimationMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\SendOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VideoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VoiceMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMedia;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMessage;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputFile;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class RichMessageTest extends TestCase
{
    public function testHtmlWithMediaIsSentAsRichMessage(): void
    {
        $client = $this->client();

        Gateways::bot($client)->send(RichMessage::html('<h1>Отчёт</h1><img src="tg://photo?id=chart">', [
            new RichMedia('chart', new PhotoMessage(LocalFile::fromContents('png', 'chart.png'), hasSpoiler: true)),
            new RichMedia('clip', new VoiceMessage(new FileId('voice-id'), duration: Duration::seconds(3))),
        ]), new ChatId(42), options: (new SendOptions())->silently());

        $call = $client->lastCall();
        self::assertInstanceOf(M\SendRichMessage::class, $call);
        self::assertSame(42, $call->chatId);
        self::assertTrue($call->disableNotification);
        self::assertSame('<h1>Отчёт</h1><img src="tg://photo?id=chart">', $call->richMessage->html);
        self::assertNull($call->richMessage->markdown);
        self::assertNull($call->richMessage->isRtl);
        self::assertNull($call->richMessage->skipEntityDetection);

        $media = $call->richMessage->media ?? [];
        self::assertCount(2, $media);
        self::assertSame('chart', $media[0]->id);
        self::assertInstanceOf(W\InputMediaPhoto::class, $media[0]->media);
        self::assertInstanceOf(InputFile::class, $media[0]->media->media);
        self::assertTrue($media[0]->media->hasSpoiler);
        self::assertEquals(new W\InputRichMessageMedia('clip', new W\InputMediaVoiceNote('voice-id', duration: 3)), $media[1]);
    }

    public function testMarkdownWithFlags(): void
    {
        $client = $this->client();

        Gateways::bot($client)->send(RichMessage::markdown('# שלום', rightToLeft: true, detectEntities: false), new ChatId(42));

        self::assertEquals(
            new M\SendRichMessage(new W\InputRichMessage(markdown: '# שלום', isRtl: true, skipEntityDetection: true), chatId: 42),
            $client->lastCall(),
        );
    }

    public function testRichDraftUsesFilesOnTelegramOnly(): void
    {
        $client = $this->client();
        $stream = Gateways::bot($client)->draft(42, id: 3);

        $stream->show(RichMessage::html('<p>Готовлю <img src="tg://video?id=v"></p>', [
            new RichMedia('v', new AnimationMessage(new FileId('gif-id'))),
        ]));

        $call = $client->lastCall();
        self::assertInstanceOf(M\SendRichMessageDraft::class, $call);
        self::assertSame([42, 3], [$call->chatId, $call->draftId]);
        self::assertInstanceOf(W\InputMediaAnimation::class, ($call->richMessage->media ?? [])[0]->media);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('drafts cannot upload');
        $stream->show(RichMessage::html('<p>x</p>', [new RichMedia('up', new VideoMessage(new FileId('v'), thumbnail: LocalFile::fromContents('t', 't.jpg')))]));
    }

    /**
     * @return iterable<string, array{Closure(): mixed}>
     */
    public static function invalidMessages(): iterable
    {
        yield 'empty' => [static fn(): RichMessage => RichMessage::html('  ')];
        yield 'bad media id' => [static fn(): RichMedia => new RichMedia('с пробелом', new PhotoMessage(new FileId('p')))];
        yield 'too long media id' => [static fn(): RichMedia => new RichMedia(str_repeat('a', 65), new PhotoMessage(new FileId('p')))];
        yield 'media caption' => [static fn(): RichMedia => new RichMedia('p', new PhotoMessage(new FileId('p'), 'подпись'))];
        yield 'duplicate ids' => [static fn(): RichMessage => RichMessage::markdown('x', [
            new RichMedia('p', new PhotoMessage(new FileId('1'))),
            new RichMedia('p', new PhotoMessage(new FileId('2'))),
        ])];
    }

    /**
     * @param Closure(): mixed $create
     */
    #[DataProvider('invalidMessages')]
    public function testInvalidInputIsRejected(Closure $create): void
    {
        $this->expectException(InvalidArgumentException::class);
        $create();
    }

    public function testMediaListElementsAreChecked(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new ReflectionMethod(RichMessage::class, 'html'))->invokeArgs(null, ['<p>x</p>', [new PhotoMessage(new FileId('p'))]]);
    }

    private function client(): FakeRawClient
    {
        return new FakeRawClient(static fn(MethodInterface $method): mixed => $method instanceof M\SendRichMessage
            ? Wire::hydrate(Fixtures::message(), W\Message::class)
            : true);
    }
}
