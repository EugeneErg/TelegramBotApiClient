# Telegram Bot API Client

Полностью типизированный PHP-клиент для [Telegram Bot API](https://core.telegram.org/bots/api).
Все типы и методы API генерируются из машиночитаемой спецификации, поэтому покрытие полное
(сейчас **Bot API 10.5**: 426 типов, 194 метода), а обновление на новую версию API — одна команда.

- PHP 8.2+, неизменяемые `readonly`-объекты, именованные аргументы;
- результат каждого метода типизирован (`sendMessage(): Message`, `getUpdates(): list<Update>`), PHPStan выводит типы и для `call()` через generics;
- полиморфные типы (`ChatMember`, `MessageOrigin`, `ReactionType`, …) — интерфейсы с конкретными вариантами; неизвестные новой версии варианты не ломают разбор, а сохраняются как `Unknown*` с исходными данными;
- загрузка файлов (`InputFile`), в том числе вложенных (`InputMedia*` через `attach://`);
- long polling с корректным подтверждением offset, ожиданием flood-control и ошибок сервера;
- webhook: проверка `secret_token`, разбор `Update`, ответ методом прямо в теле webhook;
- типизированные исключения (`TooManyRequestsException::getRetryAfter()`, `ChatMigratedException::getMigrateToChatId()`, …);
- транспорт на ext-curl (keep-alive) или любой PSR-18 клиент; поддержка собственного Bot API сервера и тестового окружения;
- токен не попадает в сообщения об ошибках и в `var_dump`.

## Установка

```bash
composer require eugeneerg/telegram-bot-api-client
```

## Быстрый старт

```php
use EugeneErg\TelegramBotApiClient\Domain\Enum\ParseMode;
use EugeneErg\TelegramBotApiClient\Domain\Type\InlineKeyboardButton;
use EugeneErg\TelegramBotApiClient\Domain\Type\InlineKeyboardMarkup;
use EugeneErg\TelegramBotApiClient\Domain\Type\InputFile;
use EugeneErg\TelegramBotApiClient\Infrastructure\BotFactory;

$bot = BotFactory::create('123456:ABC-DEF...');

$me = $bot->getMe();

$message = $bot->sendMessage(
    text: '<b>Привет!</b>',
    chatId: 42,
    parseMode: ParseMode::Html->value,
    replyMarkup: new InlineKeyboardMarkup([
        [new InlineKeyboardButton('Документация', url: 'https://core.telegram.org/bots/api')],
    ]),
);

$bot->sendPhoto(InputFile::fromPath('/tmp/cat.jpg'), chatId: 42, caption: 'Кот');
```

Каждый метод API доступен и как объект — его можно собрать заранее, положить в очередь и выполнить позже:

```php
use EugeneErg\TelegramBotApiClient\Domain\Method\SendMessage;

$message = $bot->call(new SendMessage(text: 'Привет', chatId: 42)); // Message
```

### Альбомы и вложенные файлы

```php
use EugeneErg\TelegramBotApiClient\Domain\Type\InputMediaPhoto;

$bot->sendMediaGroup(42, [
    new InputMediaPhoto(InputFile::fromPath('/tmp/1.jpg'), caption: 'Новый файл'),
    new InputMediaPhoto('AgACAgIAAxkBAAIB...'), // file_id или URL
]);
```

### Скачивание файлов

```php
$contents = $bot->downloadFile($message->document->fileId); // getFile + загрузка
$bot->downloadFileTo($message->document->fileId, '/tmp/document.pdf');
```

## Получение обновлений

### Long polling

```php
use EugeneErg\TelegramBotApiClient\Application\Update\LongPolling;
use EugeneErg\TelegramBotApiClient\Domain\Enum\UpdateType;

$polling = new LongPolling($bot, timeout: 30, allowedUpdates: [UpdateType::Message->value]);

foreach ($polling->listen() as $update) {
    // offset подтверждается только после обработки: при падении обновление придёт снова
    if ($update->message?->text !== null) {
        $bot->sendMessage(text: $update->message->text, chatId: $update->message->chat->id);
    }
}
```

`listen()` сам выжидает `retry_after` при флуд-контроле и повторяет запрос при 5xx; `poll()` возвращает одну пачку.

### Webhook

```php
use EugeneErg\TelegramBotApiClient\Application\Update\WebhookRequestParser;

$bot->setWebhook('https://example.com/telegram', secretToken: 's3cret');

$parser = BotFactory::createWebhookRequestParser('s3cret');
$update = $parser->parse(
    file_get_contents('php://input'),
    $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? null,
);

// Можно ответить вызовом метода прямо в теле ответа webhook (без файлов):
header('Content-Type: application/json');
echo BotFactory::createWebhookReplyEncoder()->encode(new SendMessage(text: 'Принято', chatId: $update->message->chat->id));
```

## Полиморфные типы

```php
use EugeneErg\TelegramBotApiClient\Domain\Type\ChatMemberAdministrator;
use EugeneErg\TelegramBotApiClient\Domain\Type\UnknownVariantInterface;

$member = $bot->getChatMember(chatId: -100123, userId: 42);

match (true) {
    $member instanceof ChatMemberAdministrator => ...,
    $member instanceof UnknownVariantInterface => $member->getData(), // вариант из новой версии API
    default => ...,
};
```

## Ошибки

Все исключения библиотеки реализуют `Domain\Exception\TelegramExceptionInterface`.

| Исключение | Когда |
|---|---|
| `BadRequestException`, `UnauthorizedException`, `ForbiddenException`, `NotFoundException`, `ConflictException`, `ServerErrorException` | API вернул `ok: false` с соответствующим кодом |
| `TooManyRequestsException` | флуд-контроль, `getRetryAfter()` |
| `ChatMigratedException` | группа стала супергруппой, `getMigrateToChatId()` |
| `Infrastructure\Exception\TransportException` | сеть, таймаут, HTTP-ошибка при скачивании |
| `Infrastructure\Exception\InvalidResponseException` | ответ не является JSON Bot API |
| `Infrastructure\Exception\HydrationException` | данные не соответствуют схеме типа |

## Настройка

```php
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\CurlHttpTransport;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\Psr18HttpTransport;

// cURL с прокси и своими таймаутами
$bot = BotFactory::create($token, new CurlHttpTransport(timeout: 60, connectTimeout: 5, options: [
    CURLOPT_PROXY => 'socks5h://127.0.0.1:1080',
]));

// любой PSR-18 клиент
$bot = BotFactory::create($token, new Psr18HttpTransport($client, $requestFactory, $streamFactory));

// свой Bot API сервер (--local) и тестовое окружение
$bot = BotFactory::create($token, baseUrl: 'http://localhost:8081', testEnvironment: true, allowLocalFiles: true);
```

## Архитектура

Слои по DDD, зависимости направлены только внутрь (проверяется `tests/Unit/ArchitectureTest.php`):

```
src/
├── Domain/                 модель Bot API, без зависимостей
│   ├── Type/               426 типов (readonly VO) и интерфейсы полиморфных типов   [генерируется]
│   ├── Method/             194 метода-запроса, MethodInterface<TResult>              [генерируется]
│   ├── Enum/               ParseMode, ChatAction, UpdateType                          [UpdateType генерируется]
│   ├── ValueObject/        BotToken
│   └── Exception/          ApiException и его подтипы
├── Application/            сценарии: Bot (фасад), LongPolling, WebhookRequestParser
│   └── Port/               ApiClientInterface, FileDownloaderInterface, UpdateDeserializerInterface
└── Infrastructure/         реализации портов
    ├── Api/                HttpApiClient, RequestFactory, ResponseDecoder, HttpFileDownloader, webhook
    ├── Http/               HttpTransportInterface, CurlHttpTransport, Psr18HttpTransport, multipart
    ├── Serialization/      Schema (+ GeneratedSchema), Hydrator, Normalizer
    └── BotFactory.php      composition root
```

Доменные объекты не знают о JSON: соответствие полей (`message_id` ↔ `$messageId`), типы полей и правила
выбора варианта полиморфного типа описаны в сгенерированной схеме `GeneratedSchema`, по которой работают
универсальные `Hydrator` и `Normalizer`. Каждая зависимость передаётся через конструктор и заменяема.

## Генерация кода

Спецификация лежит в `tools/spec/api.json` (формат [telegram-bot-api-spec](https://github.com/PaulSonOfLars/telegram-bot-api-spec)).

```bash
composer generate              # перегенерировать из tools/spec/api.json
php tools/generate.php --update && composer cs-fix   # скачать свежую спецификацию и перегенерировать
```

Генератор перезаписывает и удаляет только файлы со своей пометкой; рукописные файлы (`InputFile`,
`MethodInterface`, …) он не трогает. Тест `GeneratedCodeIsUpToDateTest` падает, если код в `src/`
не соответствует спецификации.

## Разработка

```bash
composer check      # php-cs-fixer + phpstan (level max, strict rules) + phpunit
composer cs-fix
composer phpstan
composer test
```
