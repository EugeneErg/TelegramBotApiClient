<?php

declare(strict_types=1);

/*
 * An example bot: commands, an inline keyboard with a counter, file upload and download.
 *
 *   TELEGRAM_BOT_TOKEN=123:abc php examples/bot.php
 *
 * Commands: /start — the counter with buttons; /file — get a generated file back.
 * Send any document — the bot answers with its size and SHA-1. Any other text is echoed back.
 */

use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Application\Update\UpdateDispatcher;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\CallbackButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Document;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Text;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\DocumentMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Update\CallbackQueryReceived;
use EugeneErg\TelegramBotApiClient\Domain\Update\MessageReceived;
use EugeneErg\TelegramBotApiClient\Domain\Update\Update;
use EugeneErg\TelegramBotApiClient\Exception\ForbiddenException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Event\EventDispatcher;
use EugeneErg\TelegramBotApiClient\Infrastructure\Event\ListenerProvider;
use EugeneErg\TelegramBotApiClient\Telegram;

require dirname(__DIR__) . '/vendor/autoload.php';

$token = getenv('TELEGRAM_BOT_TOKEN');

if ($token === false || $token === '') {
    fwrite(STDERR, "Set TELEGRAM_BOT_TOKEN.\n");

    exit(1);
}

$telegram = Telegram::create($token);
$bot = $telegram->bot();

$counter = static fn(int $value): InlineKeyboard => new InlineKeyboard([
    new CallbackButton('−1', 'count:' . ($value - 1)),
    new CallbackButton('+1', 'count:' . ($value + 1)),
]);

$onMessage = static function (MessageReceived $event) use ($bot, $counter): void {
    $message = $event->message;

    if ($message->isCommand('start')) {
        $bot->reply($message, TextMessage::plain('Счётчик: 0'), $counter(0));
    } elseif ($message->isCommand('file')) {
        $report = sprintf("chat: %d\ntime: %s\n", $message->chat->id->value, $message->sentAt->format(DATE_ATOM));
        $bot->reply($message, new DocumentMessage(LocalFile::fromContents($report, 'report.txt', 'text/plain')));
    } elseif ($message->content instanceof Document) {
        $contents = $bot->download($message->content->document);
        $bot->reply($message, TextMessage::plain(sprintf('%d байт, SHA-1 %s', strlen($contents), sha1($contents))));
    } elseif ($message->content instanceof Text) {
        $bot->reply($message, TextMessage::plain($message->content->text->value));
    }
};

$onCallback = static function (CallbackQueryReceived $event) use ($bot, $counter): void {
    $query = $event->query;
    $data = $query->data()->value ?? '';

    if (!str_starts_with($data, 'count:')) {
        $bot->answerCallbackQuery($query);

        return;
    }

    $value = (int) substr($data, strlen('count:'));
    $bot->editText($query->message(), 'Счётчик: ' . $value, $counter($value));
    $bot->answerCallbackQuery($query);
};

$listeners = (new ListenerProvider())
    ->listen(MessageReceived::class, $onMessage)
    ->listen(CallbackQueryReceived::class, $onCallback);

fwrite(STDOUT, sprintf("@%s is running.\n", $bot->me()->username->value ?? '?'));

(new UpdateDispatcher(new EventDispatcher($listeners)))->dispatchAll(
    $telegram->longPolling()->listen(),
    // One failing update must not stop the bot: report it and go on. A blocked bot (ForbiddenException) lands here too.
    static fn(Throwable $error, Update $update) => fwrite(STDERR, sprintf("Update %d: %s\n", $update->id->value, $error->getMessage())),
);
