<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackData;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\CallbackButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\CopyTextButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\GameButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\LoginUrl;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\PayButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\UrlButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\WebAppButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\ReplyKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\TextButton;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class KeyboardTest extends TestCase
{
    public function testBuildsInlineKeyboard(): void
    {
        $keyboard = new InlineKeyboard(
            [new PayButton('Pay ⭐'), new UrlButton('Terms', new Url('https://example.com/terms'))],
            [new CallbackButton('Cancel', new CallbackData('cancel'))],
        );

        self::assertCount(2, $keyboard->rows);
        self::assertCount(3, $keyboard->buttons());
    }

    public function testUnambiguousPrimitivesBecomeValueObjects(): void
    {
        $callback = new CallbackButton('Ok', 'ok');
        $url = new UrlButton('Site', 'https://example.com');

        self::assertEquals(new CallbackData('ok'), $callback->data);
        self::assertEquals(new Url('https://example.com'), $url->url);
    }

    public function testPrimitivesAreValidatedLikeValueObjects(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new CallbackButton('Ok', str_repeat('x', 65));
    }

    public function testColumnAndSingleButton(): void
    {
        $a = new CallbackButton('A', new CallbackData('a'));
        $b = new CallbackButton('B', new CallbackData('b'));

        self::assertSame([[$a], [$b]], InlineKeyboard::column($a, $b)->rows);
        self::assertSame([[$a]], InlineKeyboard::singleButton($a)->rows);
    }

    public function testPayButtonMustBeFirst(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('must be the first button in the first row');

        new InlineKeyboard([new CallbackButton('A', new CallbackData('a')), new PayButton('Pay')]);
    }

    public function testGameButtonMustBeInFirstRow(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new InlineKeyboard([new CallbackButton('A', new CallbackData('a'))], [new GameButton('Play')]);
    }

    public function testRejectsEmptyRows(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new InlineKeyboard([]);
    }

    public function testRejectsEmptyKeyboard(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new InlineKeyboard();
    }

    public function testWebAppRequiresHttps(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new WebAppButton('App', new Url('http://example.com'));
    }

    public function testLoginUrlRequiresHttps(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new LoginUrl(new Url('http://example.com'));
    }

    public function testCopyTextLength(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new CopyTextButton('Copy', str_repeat('a', 257));
    }

    public function testButtonTextRequired(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new TextButton('');
    }

    public function testReplyKeyboardRejectsEmptyRows(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ReplyKeyboard([[new TextButton('A')], []]);
    }
}
