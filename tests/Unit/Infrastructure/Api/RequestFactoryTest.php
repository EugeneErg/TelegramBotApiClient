<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Api;

use EugeneErg\TelegramBotApiClient\Domain\Method\GetMe;
use EugeneErg\TelegramBotApiClient\Domain\Method\GetUpdates;
use EugeneErg\TelegramBotApiClient\Domain\Method\SendLocation;
use EugeneErg\TelegramBotApiClient\Domain\Method\SendMessage;
use EugeneErg\TelegramBotApiClient\Domain\Method\SendPhoto;
use EugeneErg\TelegramBotApiClient\Domain\Type\InputFile;
use EugeneErg\TelegramBotApiClient\Domain\Type\ReplyParameters;
use EugeneErg\TelegramBotApiClient\Domain\ValueObject\BotToken;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\ApiEndpoint;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\RequestFactory;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\SerializationException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Schema;
use PHPUnit\Framework\TestCase;

final class RequestFactoryTest extends TestCase
{
    private RequestFactory $factory;

    protected function setUp(): void
    {
        $this->factory = new RequestFactory(
            new ApiEndpoint(BotToken::fromString('1:abc')),
            new Normalizer(Schema::bundled()),
        );
    }

    public function testJsonRequest(): void
    {
        $request = $this->factory->create(new SendMessage(text: 'Привет / hi', chatId: 42, replyParameters: new ReplyParameters(7)));

        self::assertSame('POST', $request->method);
        self::assertSame('https://api.telegram.org/bot1:abc/sendMessage', $request->url);
        self::assertSame('application/json', $request->headers['Content-Type']);
        self::assertSame('{"chat_id":42,"text":"Привет / hi","reply_parameters":{"message_id":7}}', $request->body);
        self::assertNull($request->timeout);
    }

    public function testFloatsKeepFraction(): void
    {
        $request = $this->factory->create(new SendLocation(latitude: 55.0, longitude: 37.5, chatId: 1));

        self::assertStringContainsString('"latitude":55.0', $request->body);
    }

    public function testEmptyParametersAreSentAsObject(): void
    {
        self::assertSame('{}', $this->factory->create(new GetMe())->body);
    }

    public function testLongPollingExtendsTimeout(): void
    {
        self::assertSame(40.0, $this->factory->create(new GetUpdates(timeout: 30))->timeout);
        self::assertNull($this->factory->create(new GetUpdates())->timeout);
    }

    public function testMultipartRequestWithFile(): void
    {
        $request = $this->factory->create(new SendPhoto(
            InputFile::fromContents('JPEG', 'cat.jpg', 'image/jpeg'),
            chatId: 42,
            caption: 'Cat',
            hasSpoiler: true,
            replyParameters: new ReplyParameters(7),
        ));

        self::assertStringStartsWith('multipart/form-data; boundary=', $request->headers['Content-Type']);
        self::assertStringContainsString("name=\"chat_id\"\r\n\r\n42\r\n", $request->body);
        self::assertStringContainsString("name=\"caption\"\r\n\r\nCat\r\n", $request->body);
        self::assertStringContainsString("name=\"has_spoiler\"\r\n\r\ntrue\r\n", $request->body);
        self::assertStringContainsString("name=\"reply_parameters\"\r\n\r\n{\"message_id\":7}\r\n", $request->body);
        self::assertStringContainsString("name=\"photo\"; filename=\"cat.jpg\"\r\nContent-Type: image/jpeg\r\n\r\nJPEG\r\n", $request->body);
    }

    public function testUnreadableFileIsReported(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'tg');
        self::assertIsString($path);
        $file = InputFile::fromPath($path);
        unlink($path);

        $this->expectException(SerializationException::class);
        $this->expectExceptionMessage('Unable to read file for upload');

        $this->factory->create(new SendPhoto($file, chatId: 1));
    }

    public function testInvalidUtf8IsReported(): void
    {
        $this->expectException(SerializationException::class);

        $this->factory->create(new SendMessage(text: "\xB1\x31", chatId: 1));
    }
}
