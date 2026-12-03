# Telegram Bot API Client

PHP-клиент Telegram Bot API с моделью предметной области: правила API выражены в типах, а не в документации.

```php
$bot = Telegram::create($token)->bot();

$bot->send(
    new PhotoMessage(LocalFile::fromPath('/tmp/cat.jpg'), MessageText::html('<b>Кот</b>'), hasSpoiler: true),
    to: 42,
    markup: InlineKeyboard::singleButton(new CallbackButton('Ещё', 'more')),
);
```

- **Инварианты в типах.** Кнопка делает ровно одно действие; кнопки оплаты и игры — только первыми; callback-данные — 1–64 байта; видеосообщение нельзя отправить по URL (`FileId|LocalFile`); у альбома 2–10 элементов, аудио только с аудио; текст — либо разметка, либо entities, но не то и другое.
- **Сообщение = конверт + содержимое.** `$message->content instanceof Text` гарантирует текст; служебные события — отдельные классы.
- **Ничего не теряется.** То, что модель ещё не покрывает, приходит как `UnsupportedContent` / `UnsupportedUpdate` с исходными данными; варианты из новых версий API — как `Unknown*`.
- **Полнота под контролем.** Реестр покрытия перечисляет каждое поле каждого используемого типа и метода Bot API со статусом; новое поле в API валит сборку, пока ему не назначат статус.
- **PSR:** HTTP на PSR-18/17/7 (любой клиент; встроенный cURL-клиент по умолчанию), логирование PSR-3, события update'ов через PSR-14.
- **Надёжность:** повтор 429 всегда, а 5xx и сетевых ошибок — только для читающих методов (отправка не дублируется); токен не попадает в логи и исключения.
- **Коротко, но однозначно.** Примитив принимается только там, где у него одно значение: `int` получателя — id чата, строка в тексте — простой текст, строка в кнопке — URL или callback-данные. Username, файл, разметка, длительность — только явным value object.
- PHP 8.2+, PHPStan level max + strict rules, PHP CS Fixer, 400+ тестов, включая сквозные с настоящим cURL.

## Установка

```bash
composer require eugeneerg/telegram-bot-api-client
```

Нужны ext-json, ext-mbstring и ext-bcmath (для `moneyphp/money`). Для встроенного HTTP-клиента — ext-curl; иначе подойдёт любой PSR-18 клиент (Guzzle, Symfony HttpClient), его найдёт `php-http/discovery`.

## Первый бот

```php
use EugeneErg\TelegramBotApiClient\Telegram;
use EugeneErg\TelegramBotApiClient\Application\Update\UpdateDispatcher;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Update\MessageReceived;
use EugeneErg\TelegramBotApiClient\Infrastructure\Event\{EventDispatcher, ListenerProvider};

$telegram = Telegram::create(getenv('TELEGRAM_BOT_TOKEN'));
$bot = $telegram->bot();

$listeners = (new ListenerProvider())->listen(MessageReceived::class, function (MessageReceived $event) use ($bot): void {
    if ($event->message->command()?->is('start')) {
        $bot->reply($event->message, new TextMessage('Привет!'));
    }
});

(new UpdateDispatcher(new EventDispatcher($listeners)))->dispatchAll($telegram->longPolling()->listen());
```

## Документация

- [Сообщения](docs/guide/messages.md): отправка, ответ, правка, реакции, текст и команды, опросы, игры, чек-листы, платный контент
- [Получение обновлений](docs/guide/updates.md): long polling, webhook, события PSR-14
- [Чаты и пользователи](docs/guide/chats.md): участники, права, приглашения, темы форумов, бусты
- [Inline-режим](docs/guide/inline.md)
- [Платежи, звёзды и подарки](docs/guide/payments.md)
- [Бизнес-аккаунты](docs/guide/business.md): сообщения, профиль, истории, подарки
- [Настройки бота](docs/guide/bot-settings.md): команды, описания, кнопка меню
- [Наборы стикеров](docs/guide/stickers.md)
- [Настройка клиента](docs/guide/configuration.md): HTTP-клиент, логирование, свой сервер Bot API
- [Модель, ошибки, архитектура](docs/guide/model.md), в том числе что ещё не покрыто
- [Пример бота](examples/bot.php): команды, inline-кнопки, файлы, обработка ошибок
- [Решения и отвергнутые альтернативы](docs/decisions.md)
- [Изменения](CHANGELOG.md)

## Разработка

```bash
composer check      # php-cs-fixer + phpstan (level max, strict rules) + phpunit
composer generate   # перегенерировать нижний слой из tools/spec/api.json
php tools/generate.php --update && composer cs-fix   # обновить спецификацию Bot API
php tools/coverage-report.php   # что из спецификации ещё не учтено в реестре покрытия
```

Каждый день workflow `Bot API updates` скачивает свежую спецификацию. Если она изменилась, он открывает PR с перегенерированным нижним слоем и списком новых методов и полей. CI в таком PR сам не запускается: закрой и снова открой PR.

Тесты против настоящего Telegram лежат в `tests/Live` и в `composer check` не входят. Им нужен тестовый бот и чат, где он может писать (например, личка после `/start`):

```bash
TELEGRAM_BOT_TOKEN=… TELEGRAM_TEST_CHAT_ID=… composer test-live
```

Без переменных тесты пропускаются. Необязательный `TELEGRAM_TEST_GROUP_ID` — id или `@имя` группы, где бот администратор, — включает тесты эфемерных сообщений. В GitHub они берутся из секретов репозитория и запускаются workflow `Live Telegram`: вручную, после слияния в master и раз в неделю. Отправленные сообщения тесты удаляют, изменённые настройки бота возвращают.

После обновления спецификации `CoverageTest` покажет новые поля Bot API, которым нужно назначить статус в реестре покрытия.

## Лицензия

[MIT](LICENSE).
