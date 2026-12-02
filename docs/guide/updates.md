[← Оглавление](../../README.md#документация)

# Получение обновлений

## Long polling и события (PSR-14)

```php
use EugeneErg\TelegramBotApiClient\Application\Update\UpdateDispatcher;
use EugeneErg\TelegramBotApiClient\Domain\Update\{MessageReceived, CallbackQueryReceived, MessageEvent};
use EugeneErg\TelegramBotApiClient\Infrastructure\Event\{EventDispatcher, ListenerProvider};

$telegram = Telegram::create($token);
$bot = $telegram->bot();

$listeners = (new ListenerProvider())
    ->listen(MessageReceived::class, function (MessageReceived $event) use ($bot): void {
        $message = $event->message;

        $command = $message->command();

        if ($command?->is('start')) {
            $bot->reply($message, new TextMessage('Привет! Аргументы: ' . $command->arguments));
        }
    })
    ->listen(CallbackQueryReceived::class, fn(CallbackQueryReceived $event) => $bot->answerCallback($event->query, 'Готово'));

(new UpdateDispatcher(new EventDispatcher($listeners)))->dispatchAll($telegram->longPolling()->listen());
```

Встроенные `ListenerProvider`/`EventDispatcher` — минимальная реализация PSR-14; в фреймворке передайте его диспетчер. Подписываться можно на интерфейсы: `MessageEvent` ловит и новые, и отредактированные сообщения и посты.

`LongPolling::listen()` подтверждает update только после обработки (при падении он придёт снова), выжидает флуд-контроль и временные ошибки; `poll()` возвращает одну пачку.

## Webhook

```php
use EugeneErg\TelegramBotApiClient\Application\Update\WebhookRequestParser;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\{WebhookSecret, WebhookSettings};

$secret = WebhookSecret::generate();
$bot->setWebhook(new WebhookSettings(new Url('https://example.com/telegram'), $secret));

$update = $telegram->webhookParser($secret)->parse(
    file_get_contents('php://input'),
    $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? null,
);
```
