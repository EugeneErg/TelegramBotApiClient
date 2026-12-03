<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use Closure;
use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ButtonStyle;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\CallbackButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\CopyTextButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\GameButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\LoginButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\LoginUrl;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\UrlButton;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\RichContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichButton;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichButtonStyle;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RichBlocksTest extends TestCase
{
    public function testBlocksAreSentTyped(): void
    {
        $client = $this->client();
        $p = static fn(string $text): Text\PlainText => new Text\PlainText($text);

        Gateways::bot($client)->send(RichMessage::blocks([
            new Block\Heading($p('Отчёт'), 2),
            new Block\Paragraph(new Text\Fragments(
                $p('Рост '),
                new Text\Styled(Text\TextStyle::Bold, new Text\Styled(Text\TextStyle::Italic, $p('5%'))),
                new Text\Linked(Text\LinkKind::Url, $p(' сайт'), 'https://example.com'),
                new Text\FormattedDate($p(' завтра'), new DateTimeImmutable('@1700000000'), 'r'),
                new Text\CustomEmojiText(new CustomEmojiId('e1'), '🙂'),
                new Text\ButtonText(new RichButton($p('Копировать'), new CopyTextButton('Копировать', 'текст'))),
            )),
            new Block\Divider(),
            new Block\ListBlock([
                new Block\ListItem([new Block\Paragraph($p('раз'))], value: 1, labelType: Block\ListLabelType::UppercaseRoman),
                new Block\ListItem([new Block\Paragraph($p('два'))], checked: false),
            ]),
            new Block\Quotation([new Block\Paragraph($p('цитата'))], $p('автор'), expandable: true),
            new Block\Table([[new Block\TableCell($p('A'), header: true, colspan: 2, align: Block\HorizontalAlignment::Center)]], bordered: true),
            new Block\Gallery(Block\GalleryKind::Slideshow, [
                new Block\MediaEmbed(new PhotoMessage(LocalFile::fromContents('png', 'a.png'), hasSpoiler: true), new Block\Caption($p('фото'))),
            ]),
            new Block\MapBlock(new GeoPoint(55.75, 37.62), zoom: 10),
            new Block\ButtonRow([
                new RichButton($p('Да'), new CallbackButton('Да', 'yes'), RichButtonStyle::Primary),
                new RichButton($p('Нельзя'), null),
            ], Block\HorizontalAlignment::Right),
        ], detectEntities: false), new ChatId(42));

        $call = $client->lastCall();
        self::assertInstanceOf(M\SendRichMessage::class, $call);
        self::assertTrue($call->richMessage->skipEntityDetection);
        self::assertNull($call->richMessage->html);
        $blocks = $call->richMessage->blocks ?? [];

        self::assertEquals(new W\InputRichBlockSectionHeading('Отчёт', 2), $blocks[0]);
        self::assertInstanceOf(W\InputRichBlockParagraph::class, $blocks[1]);
        self::assertEquals([
            'Рост ',
            new W\RichTextBold(new W\RichTextItalic('5%')),
            new W\RichTextUrl(' сайт', 'https://example.com'),
            new W\RichTextDateTime(' завтра', 1_700_000_000, 'r'),
            new W\RichTextCustomEmoji('e1', '🙂'),
            new W\RichTextButton(new W\RichMessageButton('Копировать', copyText: new W\CopyTextButton('текст'))),
        ], $blocks[1]->text);
        self::assertInstanceOf(W\InputRichBlockDivider::class, $blocks[2]);
        self::assertEquals(new W\InputRichBlockList([
            new W\InputRichBlockListItem([new W\InputRichBlockParagraph('раз')], value: 1, type: 'I'),
            new W\InputRichBlockListItem([new W\InputRichBlockParagraph('два')], hasCheckbox: true),
        ]), $blocks[3]);
        self::assertEquals(new W\InputRichBlockExpandableBlockQuotation([new W\InputRichBlockParagraph('цитата')], 'автор'), $blocks[4]);
        self::assertEquals(new W\InputRichBlockTable([[new W\RichBlockTableCell('center', 'top', 'A', true, 2)]], true), $blocks[5]);

        self::assertInstanceOf(W\InputRichBlockSlideshow::class, $blocks[6]);
        $photo = $blocks[6]->blocks[0];
        self::assertInstanceOf(W\InputRichBlockPhoto::class, $photo);
        self::assertInstanceOf(W\InputFile::class, $photo->photo->media);
        self::assertTrue($photo->photo->hasSpoiler);
        self::assertEquals(new W\RichBlockCaption('фото'), $photo->caption);

        self::assertEquals(new W\InputRichBlockMap(new W\Location(55.75, 37.62), 10), $blocks[7]);
        self::assertEquals(new W\InputRichBlockButtons([
            new W\RichMessageButton('Да', 'primary', callbackData: 'yes'),
            new W\RichMessageButton('Нельзя', disabled: new W\DisabledButton()),
        ], 'right'), $blocks[8]);
    }

    public function testReceivedRichContentCanBeSentBack(): void
    {
        $received = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['rich_message' => ['blocks' => [
            ['type' => 'paragraph', 'text' => ['a ', ['type' => 'bold', 'text' => 'b']]],
            ['type' => 'photo', 'photo' => [Fixtures::photoSize('small', 90), Fixtures::photoSize('big', 800)], 'has_spoiler' => true],
            ['type' => 'list', 'items' => [['label' => '•', 'blocks' => [['type' => 'paragraph', 'text' => 'x']]]]],
        ]]]), W\Message::class))->content;
        self::assertInstanceOf(RichContent::class, $received);

        $client = $this->client();
        $bot = Gateways::bot($client);

        try {
            $bot->send(RichMessage::blocks($received->blocks), new ChatId(42));
            self::fail('A received list item label must not be sent silently.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('label', $exception->getMessage());
        }

        $bot->send(RichMessage::blocks(array_slice($received->blocks, 0, 2)), new ChatId(42));
        $call = $client->lastCall();
        self::assertInstanceOf(M\SendRichMessage::class, $call);
        self::assertEquals([
            new W\InputRichBlockParagraph(['a ', new W\RichTextBold('b')]),
            new W\InputRichBlockPhoto(new W\InputMediaPhoto('big', hasSpoiler: true)),
        ], $call->richMessage->blocks);
    }

    public function testThinkingOnlyInDrafts(): void
    {
        $client = $this->client();
        $bot = Gateways::bot($client);
        $thinking = RichMessage::blocks([new Block\Thinking(new Text\PlainText('Думаю'))]);

        $bot->draft(42, id: 1)->show($thinking);
        $call = $client->lastCall();
        self::assertInstanceOf(M\SendRichMessageDraft::class, $call);
        self::assertEquals([new W\InputRichBlockThinking('Думаю')], $call->richMessage->blocks);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('only in drafts');
        $bot->send($thinking, new ChatId(42));
    }

    public function testDraftRejectsNestedUploads(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Gateways::bot($this->client())->draft(42)->show(RichMessage::blocks([
            new Block\Details(new Text\PlainText('ещё'), [
                new Block\ListBlock([new Block\ListItem([new Block\MediaEmbed(new PhotoMessage(LocalFile::fromContents('p', 'p.png')))])]),
            ]),
        ]));
    }

    /**
     * @return iterable<string, array{Closure(): RichMessage}>
     */
    public static function unsendable(): iterable
    {
        $p = new Text\PlainText('x');

        yield 'unknown block' => [static fn(): RichMessage => RichMessage::blocks([new Block\UnsupportedBlock('hologram', [])])];
        yield 'unknown text' => [static fn(): RichMessage => RichMessage::blocks([new Block\Paragraph(new Text\UnsupportedRichText('sparkle', []))])];
        yield 'button icon' => [static fn(): RichMessage => RichMessage::blocks([new Block\ButtonRow([new RichButton($p, new UrlButton('x', new Url('https://e.com'), new CustomEmojiId('e')))])])];
        yield 'button style on action' => [static fn(): RichMessage => RichMessage::blocks([new Block\ButtonRow([new RichButton($p, new CallbackButton('x', 'd', style: ButtonStyle::Danger))])])];
        yield 'game button' => [static fn(): RichMessage => RichMessage::blocks([new Block\ButtonRow([new RichButton($p, new GameButton('x'))])])];
        yield 'login for another bot' => [static fn(): RichMessage => RichMessage::blocks([new Block\ButtonRow([new RichButton($p, new LoginButton('x', new LoginUrl(new Url('https://e.com'), botUsername: new ChatUsername('@other_bot'))))])])];
    }

    /**
     * @param Closure(): RichMessage $message
     */
    #[DataProvider('unsendable')]
    public function testUnsendableContentIsRejected(Closure $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        Gateways::bot($this->client())->send($message(), new ChatId(42));
    }

    public function testEmptyAndCaptionedInputIsRejected(): void
    {
        try {
            RichMessage::blocks([]);
            self::fail('Empty message accepted.');
        } catch (InvalidArgumentException) {
        }

        $this->expectException(InvalidArgumentException::class);
        new Block\MediaEmbed(new PhotoMessage(new FileId('p'), 'подпись'));
    }

    private function client(): FakeRawClient
    {
        return new FakeRawClient(static fn(MethodInterface $method): mixed => $method instanceof M\SendRichMessage
            ? Wire::hydrate(Fixtures::message(), W\Message::class)
            : true);
    }
}
