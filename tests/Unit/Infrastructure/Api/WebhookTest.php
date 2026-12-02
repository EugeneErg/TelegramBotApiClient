<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Api;

use EugeneErg\TelegramBotApiClient\Application\Exception\InvalidWebhookRequestException;
use EugeneErg\TelegramBotApiClient\Domain\Method\SendMessage;
use EugeneErg\TelegramBotApiClient\Domain\Method\SendPhoto;
use EugeneErg\TelegramBotApiClient\Domain\Type\InputFile;
use EugeneErg\TelegramBotApiClient\Infrastructure\BotFactory;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\HydrationException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\SerializationException;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use PHPUnit\Framework\TestCase;

final class WebhookTest extends TestCase
{
    public function testParsesUpdate(): void
    {
        $update = BotFactory::createWebhookRequestParser()->parse($this->body());

        self::assertSame(100, $update->updateId);
        self::assertSame('hi', $update->message?->text);
    }

    public function testChecksSecretToken(): void
    {
        $parser = BotFactory::createWebhookRequestParser('s3cret');

        self::assertSame(100, $parser->parse($this->body(), 's3cret')->updateId);

        $this->expectException(InvalidWebhookRequestException::class);
        $parser->parse($this->body(), 'wrong');
    }

    public function testMissingSecretTokenHeader(): void
    {
        $this->expectException(InvalidWebhookRequestException::class);

        BotFactory::createWebhookRequestParser('s3cret')->parse($this->body());
    }

    public function testRejectsInvalidJson(): void
    {
        $this->expectException(HydrationException::class);

        BotFactory::createWebhookRequestParser()->parse('{not json');
    }

    public function testRejectsNonUpdate(): void
    {
        $this->expectException(HydrationException::class);

        BotFactory::createWebhookRequestParser()->parse('{"message": {}}');
    }

    public function testEncodesReply(): void
    {
        self::assertSame(
            '{"method":"sendMessage","chat_id":42,"text":"Привет"}',
            BotFactory::createWebhookReplyEncoder()->encode(new SendMessage(text: 'Привет', chatId: 42)),
        );
    }

    public function testReplyCannotUploadFiles(): void
    {
        $this->expectException(SerializationException::class);

        BotFactory::createWebhookReplyEncoder()->encode(new SendPhoto(InputFile::fromContents('x', 'a.jpg'), chatId: 1));
    }

    private function body(): string
    {
        return json_encode(Fixtures::update(100), JSON_THROW_ON_ERROR);
    }
}
