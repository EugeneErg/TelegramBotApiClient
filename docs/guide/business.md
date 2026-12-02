[← Оглавление](../../README.md#документация)

# Бизнес-аккаунты

Бот, подключённый к бизнес-аккаунту, получает `BusinessMessageReceived`/`BusinessMessageEdited`/`BusinessMessagesDeleted` и `BusinessConnectionChanged`. `$bot->reply($e->message, ...)` отвечает от имени аккаунта сам. Управление аккаунтом — `$bot->business($connection)`: принимает подключение, его id или сообщение, полученное через него.

```php
$listeners->listen(BusinessMessageReceived::class, function ($e) use ($bot) {
    $bot->business($e->message)->markAsRead($e->message);
    $bot->reply($e->message, new TextMessage('Скоро ответим'));
});

$bot->business($connectionId)->setBio('Открыты с 9 до 21');
$balance = $bot->business($connectionId)->starBalance();
$bot->business($connectionId)->postStory(
    new NewStory(new StoryPhoto(LocalFile::fromPath('sale.jpg')), 'Скидки', [new StoryArea(new AreaPosition(50, 80, 40, 10), new LinkArea('https://example.com'))]),
    StoryPeriod::OneDay,
);
```

Права, выданные боту, — `BusinessConnection::$rights`; `$connection->allows(BusinessRight::Reply)` учитывает и то, что подключение может быть выключено.

## Подарки бизнес-аккаунта

Подарки бизнес-аккаунта — `$bot->business($connection)->gifts()`, `convertGiftToStars()`, `upgradeGift()`, `transferGift()`, `deleteGift()`. Полученный подарок — служебные события `GiftReceived` и `UniqueGiftReceived`.
