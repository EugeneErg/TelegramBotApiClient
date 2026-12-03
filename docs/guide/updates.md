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

        if ($message->isCommand('start')) {
            $bot->reply($message, new TextMessage('Привет! Аргументы: ' . $message->command()?->arguments));
        }
    })
    ->listen(CallbackQueryReceived::class, function (CallbackQueryReceived $event) use ($bot): void {
        $bot->editText($event->query->message(), 'Нажато');   // сообщение с кнопкой — в чате или inline
        $bot->answerCallback($event->query);
    });

(new UpdateDispatcher(new EventDispatcher($listeners)))->dispatchAll(
    $telegram->longPolling()->listen(),
    fn(Throwable $error, Update $update) => $logger->error($error->getMessage(), ['update' => $update->id->value]),
);
```

Второй аргумент `dispatchAll()` — обработчик ошибок. Без него первое же исключение в слушателе (пользователь заблокировал бота, файл больше 20 МБ) останавливает цикл, а необработанный update приходит снова после перезапуска и снова роняет бота. С обработчиком ошибка передаётся ему, update считается обработанным, цикл идёт дальше; чтобы всё-таки остановиться, бросьте исключение из обработчика.

Полный пример — [`examples/bot.php`](../../examples/bot.php): команды, счётчик на inline-кнопках, отправка и скачивание файлов.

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
