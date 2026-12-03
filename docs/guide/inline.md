[← Оглавление](../../README.md#документация)

# Inline-режим

```php
use EugeneErg\TelegramBotApiClient\Domain\Inline\{InlineAnswer, InlineResultsButton};
use EugeneErg\TelegramBotApiClient\Domain\Inline\Result\{Article, Photo};
use EugeneErg\TelegramBotApiClient\Domain\Update\InlineQueryReceived;

$listeners->listen(InlineQueryReceived::class, function (InlineQueryReceived $e) use ($bot, $catalog) {
    $page = $catalog->search($e->query->query, offset: (int) $e->query->offset);

    $answer = InlineAnswer::of(...array_map(fn($item) => $item->photoFileId !== null
        ? Photo::cached($item->id, $item->photoFileId, caption: $item->name)
        : new Article($item->id, $item->name, TextMessage::html($item->html), description: $item->summary),
        $page->items,
    ))->personal();

    $bot->answerInlineQuery($e->query, $page->hasMore ? $answer->nextPage((string) $page->next) : $answer);
});
```

- Вид результата — отдельный класс: `Article`, `Photo`, `Gif`, `Mpeg4Gif`, `Video`, `Audio`, `Voice`, `Document`, `Sticker`, `Location`, `Venue`, `Contact`, `Game`.
- Откуда файл, видно по фабрике: `Photo::fromUrl(...)` — Telegram скачает по ссылке, `Photo::cached($fileId)` — файл уже на серверах Telegram. У каждой фабрики только свои параметры: у загрузки по ссылке обязательна миниатюра, у `Document::fromUrl()` — формат (Telegram принимает по ссылке только PDF и ZIP), `Video::embedded()` (страница с плеером) требует контент, который отправится вместо видео.
- Что отправится при выборе — тот же тип, что и для `send()`: `TextMessage`, `LocationMessage`, `VenueMessage`, `ContactMessage` или `InvoiceMessage`. Остальное (`PhotoMessage` и т. п.) сюда не передать: это проверяет тип параметра.
- `InlineAnswer` проверяет лимиты Telegram: не больше 50 результатов, уникальные id, смещение 1–64 байта.
- Выбранный результат — событие `InlineResultChosen` (нужно включить inline feedback в @BotFather).
- Mini Apps: `$bot->answerWebAppQuery($queryId, $result)` и `$bot->savePreparedInlineMessage($user, $result, allowUsers: true)`.

## Гостевые сообщения

Бота можно позвать «в гости» в чат, где его нет. Такое сообщение приходит отдельным событием `GuestMessageReceived` (не `MessageEvent`, чтобы общие обработчики не пытались ответить обычным сообщением), а ответ — inline-результат:

```php
$listeners->listen(GuestMessageReceived::class, function (GuestMessageReceived $event) use ($bot): void {
    $bot->answerGuestQuery($event->message, new Article('w', 'Погода', new TextMessage('+5 и солнце')));
});
```

`$message->guestCaller` — кто вызвал бота (пользователь или чат). `Bot::reply()` на гостевое сообщение бросает исключение с подсказкой: обычный ответ туда не дойдёт.

