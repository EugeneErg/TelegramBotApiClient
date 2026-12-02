<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Serialization;

use EugeneErg\TelegramBotApiClient\Domain\Text\ParseMode;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\SerializationException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetMe;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendMediaGroup;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendPhoto;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetMyCommands;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\BotCommand;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\BotCommandScopeChat;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InlineKeyboardButton;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InlineKeyboardMarkup;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputFile;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputMediaPhoto;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputMediaVideo;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\UnknownMessageOrigin;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\AttachmentCollector;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Schema;
use EugeneErg\TelegramBotApiClient\Tests\Double\UndescribedMethod;
use PHPUnit\Framework\TestCase;
use stdClass;

final class NormalizerTest extends TestCase
{
    private Normalizer $normalizer;

    protected function setUp(): void
    {
        $this->normalizer = new Normalizer(Schema::bundled());
    }

    public function testUsesWireNamesAndOmitsNulls(): void
    {
        $parameters = $this->normalizer->normalizeMethod(
            new SendMessage(text: 'Hi', chatId: 42, disableNotification: false, replyMarkup: new InlineKeyboardMarkup([
                [new InlineKeyboardButton('Docs', url: 'https://core.telegram.org')],
            ])),
            new AttachmentCollector(),
        );

        self::assertSame([
            'chat_id' => 42,
            'text' => 'Hi',
            'disable_notification' => false,
            'reply_markup' => ['inline_keyboard' => [[['text' => 'Docs', 'url' => 'https://core.telegram.org']]]],
        ], $parameters);
    }

    public function testMethodWithoutParameters(): void
    {
        self::assertSame([], $this->normalizer->normalizeMethod(new GetMe(), null));
    }

    public function testAddsDiscriminatorConstants(): void
    {
        $parameters = $this->normalizer->normalizeMethod(
            new SetMyCommands([new BotCommand('start', 'Start the bot')], scope: new BotCommandScopeChat('@channel')),
            null,
        );

        self::assertSame(['type' => 'chat', 'chat_id' => '@channel'], $parameters['scope']);
    }

    public function testTopLevelFileBecomesSeparatePart(): void
    {
        $file = InputFile::fromContents('jpeg', 'cat.jpg');
        $attachments = new AttachmentCollector();

        $parameters = $this->normalizer->normalizeMethod(new SendPhoto($file, chatId: 1), $attachments);

        self::assertSame(['chat_id' => 1], $parameters);
        self::assertSame(['photo' => $file], $attachments->files());
    }

    public function testNestedFilesAreAttachedOnce(): void
    {
        $photo = InputFile::fromContents('jpeg', 'cat.jpg');
        $video = InputFile::fromContents('mp4', 'cat.mp4');
        $attachments = new AttachmentCollector();

        $parameters = $this->normalizer->normalizeMethod(new SendMediaGroup(1, [
            new InputMediaPhoto($photo, caption: 'first'),
            new InputMediaVideo($video, thumbnail: $photo),
            new InputMediaPhoto('AgACAgIAAxkBAAIB'),
        ]), $attachments);

        self::assertSame([
            ['type' => 'photo', 'media' => 'attach://attached_file_0', 'caption' => 'first'],
            ['type' => 'video', 'media' => 'attach://attached_file_1', 'thumbnail' => 'attach://attached_file_0'],
            ['type' => 'photo', 'media' => 'AgACAgIAAxkBAAIB'],
        ], $parameters['media']);
        self::assertSame(['attached_file_0' => $photo, 'attached_file_1' => $video], $attachments->files());
    }

    public function testFilesRequireCollector(): void
    {
        $this->expectException(SerializationException::class);
        $this->expectExceptionMessage('File uploads are not allowed here (photo).');

        $this->normalizer->normalizeMethod(new SendPhoto(InputFile::fromContents('x', 'a.jpg'), chatId: 1), null);
    }

    public function testUnknownVariantIsSentAsReceived(): void
    {
        self::assertSame(
            ['type' => 'hologram', 'x' => 1],
            $this->normalizer->normalize(new UnknownMessageOrigin('hologram', ['type' => 'hologram', 'x' => 1]), null),
        );
    }

    public function testBackedEnumsAreSentByValue(): void
    {
        self::assertSame('HTML', $this->normalizer->normalize(ParseMode::Html, null));
    }

    public function testRejectsForeignObjects(): void
    {
        $this->expectException(SerializationException::class);

        $this->normalizer->normalize(new stdClass(), null);
    }

    public function testRejectsMethodMissingFromSchema(): void
    {
        $this->expectException(SerializationException::class);
        $this->expectExceptionMessage('Method "doMagic" is not described in the schema.');

        $this->normalizer->normalizeMethod(new UndescribedMethod(), null);
    }
}
