<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Application\Exception\FileDownloadException;
use EugeneErg\TelegramBotApiClient\Domain\Method\GetFile;
use EugeneErg\TelegramBotApiClient\Domain\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Domain\Method\SendMessage;
use EugeneErg\TelegramBotApiClient\Domain\Type\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Type\File;
use EugeneErg\TelegramBotApiClient\Domain\Type\Message;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeApiClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeFileDownloader;
use LogicException;
use PHPUnit\Framework\TestCase;

final class BotTest extends TestCase
{
    public function testFacadeBuildsMethodObject(): void
    {
        $sent = new Message(1, 1_700_000_000, new Chat(42, 'private'), text: 'Hi');
        $client = new FakeApiClient(static fn(MethodInterface $method): Message => $sent);

        $result = (new Bot($client, new FakeFileDownloader()))->sendMessage(text: 'Hi', chatId: 42, protectContent: true);

        self::assertSame($sent, $result);
        self::assertEquals([new SendMessage(text: 'Hi', chatId: 42, protectContent: true)], $client->calls);
    }

    public function testCallExecutesPreparedMethod(): void
    {
        $client = new FakeApiClient(static fn(MethodInterface $method): bool => true);
        $method = new GetFile('id');

        (new Bot($client, new FakeFileDownloader()))->call($method);

        self::assertSame([$method], $client->calls);
    }

    public function testDownloadsByFileId(): void
    {
        $client = new FakeApiClient(static fn(MethodInterface $method): File => $method instanceof GetFile
            ? new File($method->fileId, 'unique', filePath: 'documents/file_1.pdf')
            : throw new LogicException('Unexpected call'));
        $downloader = new FakeFileDownloader(['documents/file_1.pdf' => 'PDF']);

        self::assertSame('PDF', (new Bot($client, $downloader))->downloadFile('file-id'));
        self::assertEquals([new GetFile('file-id')], $client->calls);
    }

    public function testDownloadsKnownFileWithoutExtraCall(): void
    {
        $client = new FakeApiClient(static fn(): never => throw new LogicException('Unexpected call'));
        $downloader = new FakeFileDownloader(['a.jpg' => 'JPEG']);

        self::assertSame('JPEG', (new Bot($client, $downloader))->downloadFile(new File('id', 'u', filePath: 'a.jpg')));
    }

    public function testRefreshesFileWithoutPath(): void
    {
        $client = new FakeApiClient(static fn(): File => new File('id', 'u', filePath: 'b.jpg'));

        self::assertSame('B', (new Bot($client, new FakeFileDownloader(['b.jpg' => 'B'])))->downloadFile(new File('id', 'u')));
        self::assertCount(1, $client->calls);
    }

    public function testFailsWhenFileIsNotDownloadable(): void
    {
        $client = new FakeApiClient(static fn(): File => new File('id', 'u'));

        $this->expectException(FileDownloadException::class);
        $this->expectExceptionMessage('File "id" is not available for download.');

        (new Bot($client, new FakeFileDownloader()))->downloadFile('id');
    }

    public function testDownloadsToPath(): void
    {
        $client = new FakeApiClient(static fn(): never => throw new LogicException('Unexpected call'));
        $bot = new Bot($client, new FakeFileDownloader(['a.txt' => 'content']));
        $path = sys_get_temp_dir() . '/tg-' . bin2hex(random_bytes(4));

        try {
            $bot->downloadFileTo(new File('id', 'u', filePath: 'a.txt'), $path);
            self::assertSame('content', file_get_contents($path));
        } finally {
            @unlink($path);
        }
    }

    public function testDownloadToUnwritablePath(): void
    {
        $client = new FakeApiClient(static fn(): never => throw new LogicException('Unexpected call'));

        $this->expectException(FileDownloadException::class);

        (new Bot($client, new FakeFileDownloader(['a.txt' => 'x'])))->downloadFileTo(new File('id', 'u', filePath: 'a.txt'), '/missing-dir/x/y');
    }
}
