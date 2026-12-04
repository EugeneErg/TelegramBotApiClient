<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\CallbackButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\GameButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\LoginButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\LoginUrl;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\PayButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\UnsupportedButton;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichButton;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What only the sending side decides: fields Telegram does not send back, and what cannot be sent.
 */
final class RichSendingTest extends TestCase
{
    public function testChecklistItemsAndLabels(): void
    {
        $paragraph = new Block\Paragraph(new Text\PlainText('x'));

        self::assertSame([['type' => 'list', 'items' => [
            ['blocks' => [['type' => 'paragraph', 'text' => 'x']], 'has_checkbox' => true, 'is_checked' => true],
            ['blocks' => [['type' => 'paragraph', 'text' => 'x']], 'has_checkbox' => true],
            ['blocks' => [['type' => 'paragraph', 'text' => 'x']], 'value' => 3, 'type' => 'I'],
        ]]], $this->send(new Block\ListBlock([
            new Block\ListItem([$paragraph], checked: true),
            new Block\ListItem([$paragraph], checked: false),
            new Block\ListItem([$paragraph], value: 3, labelType: Block\ListLabelType::UppercaseRoman),
        ])));
    }

    public function testButtonRowWithoutAlignment(): void
    {
        self::assertSame(
            [['type' => 'buttons', 'buttons' => [['text' => 'b', 'callback_data' => 'd']]]],
            $this->send(new Block\ButtonRow([new RichButton(new Text\PlainText('b'), new CallbackButton('ignored', 'd'))])),
        );
    }

    /**
     * @return iterable<string, array{Block\RichBlock, string}>
     */
    public static function unsendable(): iterable
    {
        $button = static fn(InlineButton $action): Block\RichBlock => new Block\ButtonRow([new RichButton(new Text\PlainText('b'), $action)]);

        yield 'game button' => [$button(new GameButton('g')), 'GameButton cannot be used in a rich message.'];
        yield 'pay button' => [$button(new PayButton('p')), 'PayButton cannot be used in a rich message.'];
        yield 'unknown button' => [$button(new UnsupportedButton('u', [])), 'UnsupportedButton cannot be used in a rich message.'];
        yield 'login for another bot' => [$button(new LoginButton('l', new LoginUrl('https://example.com/login', botUsername: new ChatUsername('other_bot')))), 'cannot name another bot'];
        yield 'unknown block' => [new Block\UnsupportedBlock('hologram', []), 'A rich block of unknown type "hologram" cannot be sent.'];
        yield 'unknown text' => [new Block\Paragraph(new Text\UnsupportedRichText('sparkle', [])), 'Rich text of unknown type "sparkle" cannot be sent.'];
        yield 'list item label' => [new Block\ListBlock([new Block\ListItem([new Block\Paragraph(new Text\PlainText('x'))], label: '1.')]), 'list item label is chosen by Telegram'];
    }

    #[DataProvider('unsendable')]
    public function testWhatCannotBeSentIsRejected(Block\RichBlock $block, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $this->send($block);
    }

    private function send(Block\RichBlock $block): mixed
    {
        $normalized = Wire::normalize(Mappers::sendMethods()->richMessage(RichMessage::blocks([$block])));
        self::assertIsArray($normalized);

        return $normalized['blocks'] ?? null;
    }
}
