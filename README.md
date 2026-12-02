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
- PHP 8.2+, PHPStan level max + strict rules, PHP CS Fixer, 230+ тестов, включая сквозные с настоящим cURL.

## Установка

```bash
composer require eugeneerg/telegram-bot-api-client
```

Нужны ext-json, ext-mbstring и ext-bcmath (для `moneyphp/money`). Для встроенного HTTP-клиента — ext-curl; иначе подойдёт любой PSR-18 клиент (Guzzle, Symfony HttpClient), его найдёт `php-http/discovery`.

## Отправка

```php
use EugeneErg\TelegramBotApiClient\Telegram;
use EugeneErg\TelegramBotApiClient\Domain\Chat\{ChatId, ChatUsername};
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\{TextMessage, Album, PhotoMessage, VideoMessage, SendOptions, ReplyTo};
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;

$bot = Telegram::create('123456:ABC-DEF...')->bot();

$bot->send(new TextMessage('Простой текст, <b> не разметка'), 42);
$bot->send(TextMessage::html('<b>Привет</b>, ' . MessageText::escapeHtml($name)), 42);
$bot->send(new TextMessage('В канал'), new ChatUsername('@my_channel'), options: (new SendOptions())->silently());

$bot->sendAlbum(new Album(
    new PhotoMessage(LocalFile::fromPath('/tmp/1.jpg'), MessageText::plain('Подпись')),
    new VideoMessage(new FileId('BAACAgIAAxkBAAI...')),
), 42);
```

Ответ на полученное сообщение сохраняет тему форума и business-подключение автоматически:

```php
$bot->reply($message, TextMessage::plain('Принято'));
```

Правка, удаление, пересылка — по самому сообщению или по адресу `ChatMessage`; для inline-сообщений — по `InlineMessageId` (тогда Telegram не возвращает сообщение, и тип результата это отражает):

```php
$edited = $bot->editText($message, MessageText::plain('Новый текст'));   // Message
$bot->editText(new InlineMessageId($id), MessageText::plain('...'));     // null
$bot->deleteMany($chatId, ...$ids);  // любое количество, пачками по 100
```

### Реакции, правка медиа, живая геопозиция, пачки

```php
$bot->react($message, '👍');                        // строка — эмодзи; у бота одна реакция на сообщение
$bot->removeReaction($message);
$bot->editMedia($message, new PhotoMessage(new FileId($id), 'Новая подпись'));
$bot->updateLiveLocation($sent, new GeoPoint(55.75, 37.62));
$bot->stopLiveLocation($sent);
$bot->forwardMany($fromChat, [10, 11, 12], $toChat);  // до 100, порядок неважен, альбомы сохраняются
$bot->copyMany($fromChat, [10, 11], $toChat, removeCaptions: true);
```

События `ReactionChanged` (`$e->change->added()`, `removed()`) и `ReactionCountsChanged` требуют прав администратора и `message_reaction` / `message_reaction_count` в allowed updates.

## Получение обновлений

### Long polling и события (PSR-14)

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

### Webhook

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

### Текст и команды

`$message->text()` возвращает текст сообщения или подпись медиа (`FormattedText`, приводится к строке), `$message->command()` — команду в начале текста: для `/start@my_bot ref-42` это `name: 'start'`, `arguments: 'ref-42'`, `addressee: @my_bot`. Смещения сущностей считаются в UTF-16, как у Telegram: `$text->substring($entity)` корректен для эмодзи.

## Опросы

```php
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\{PollMessage, PollChoice, LinkAttachment};
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;

$bot->send(
    PollMessage::regular('Обед?', 'Пицца', new PollChoice('Суши', new LinkAttachment('https://example.com/menu')))
        ->notAnonymous()
        ->allowAddingOptions()
        ->closeAfter(Duration::minutes(30)),
    to: 42,
);

$bot->send(PollMessage::quiz('2 + 2 = ?', ['3', '4', '5'], 1)->withExplanation('Арифметика'), 42);

$results = $bot->stopPoll($pollMessage);   // Poll с итогами
```

Правила Bot API проверяются при создании: 1–12 вариантов, у квиза есть правильные ответы и только у него — пояснение, добавлять варианты можно лишь в неанонимном обычном опросе, срок закрытия — либо период, либо дата. Медиа описания и вариантов — разные наборы типов (`PollMedia`, `PollChoiceMedia`), стикер в описание опроса не положить. Входящие голоса — событие `PollAnswered` (`PollAnswer` с голосующим `User|Chat`), изменения опроса — `PollUpdated`.

## Платежи

Суммы — `Money` из `moneyphp/money` (Telegram передаёт суммы в минимальных единицах валюты — ровно то, что хранит `Money`). Звёзды — `Stars::amount(250)`.

```php
use EugeneErg\TelegramBotApiClient\Domain\Payment\{StarsInvoice, ProviderInvoice, LabeledPrice, ShippingOption};
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\InvoiceMessage;
use Money\Money;

// Цифровые товары за Telegram Stars
$bot->send(new InvoiceMessage(StarsInvoice::create('Premium', 'Месяц премиума', 'premium-42', 250)), 42);
$link = $bot->createSubscriptionLink(StarsInvoice::create('Клуб', 'Подписка', 'club-42', 100));

// Оплата через провайдера
$invoice = ProviderInvoice::create($providerToken, 'Футболка', 'Чёрная, M', 'order-42', new LabeledPrice('Футболка', Money::EUR(1990)))
    ->requestShippingAddress(flexiblePrice: true)
    ->withTips(Money::EUR(500), Money::EUR(100), Money::EUR(200));
$bot->send(new InvoiceMessage($invoice), 42);

// Ответы
$listeners
    ->listen(ShippingQueryReceived::class, fn($e) => $bot->answerShippingQuery($e->query, new ShippingOption('express', 'Курьер', new LabeledPrice('Доставка', Money::EUR(500)))))
    ->listen(PreCheckoutQueryReceived::class, fn($e) => $inStock ? $bot->approveCheckout($e->query) : $bot->rejectCheckout($e->query, 'Закончились'));
```

- `StarsInvoice` и `ProviderInvoice` — разные типы: у счёта в звёздах нет запроса контактов, доставки, чаевых и гибкой цены, потому что Telegram их для звёзд игнорирует.
- Пересланная копия `InvoiceMessage` сохраняет кнопку оплаты. Чтобы вместо неё была ссылка на бота и каждый получал свой счёт, — `new DeepLinkedInvoiceMessage($invoice, 'shirt-42')`; такой счёт отправляется только в чат, не через inline-режим.
- Ответ на запрос — пара методов `answer…/reject…`, `approve…/reject…`: отказать без причины или согласиться без вариантов доставки нельзя.
- Оплата — служебное событие `PaymentSucceeded` в сообщении; рекуррентная подписка — `$payment->subscription`. Возврат звёзд — `$bot->refundStarPayment($user, $payment)`.

## Inline-режим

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

## Управление чатом

Всё, что касается одного чата, — через `$bot->chat($chat)`: принимает `Chat` из сообщения, `ChatId`, `ChatUsername` или id.

```php
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\{ChatPermissions, ChatPermission, AdministratorRights, AdminRight};
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\NewInviteLink;

$chat = $bot->chat($message->chat);

$chat->restrict($message->from, ChatPermissions::of(ChatPermission::SendMessages), until: new DateTimeImmutable('+1 hour'));
$chat->ban($spammer);                 // навсегда, сообщения удаляются
$chat->kick($user);                   // удалить без бана: сможет вернуться
$chat->promote($user, AdministratorRights::of(AdminRight::DeleteMessages, AdminRight::PinMessages));
$chat->demote($user);

$link = $chat->createInviteLink(NewInviteLink::requiringApproval('Команда'));

$listeners
    ->listen(JoinRequestReceived::class, fn($e) => $bot->chat($e->request->chat)->approveJoinRequest($e->request->from))
    ->listen(MembershipChanged::class, fn($e) => $e->change->joined() ? $bot->send(new TextMessage('Привет!'), $e->change->chat->id) : null);
```

- Права и разрешения — множества: что не перечислено, то запрещено. `ChatPermissions` отправляются в режиме независимых разрешений, поэтому `SendOtherMessages` не включает молча `SendMessages`.
- Статус участника — отдельный класс: `Owner`, `Administrator`, `RegularMember`, `RestrictedMember`, `LeftMember`, `BannedMember`; `isPresent()` говорит, в чате ли он. `null` в сроке бана или ограничения — навсегда.
- События: `BotMembershipChanged` (бота добавили, удалили, заблокировали), `MembershipChanged` (статус участника; нужен `chat_member` в allowed updates), `JoinRequestReceived`.
- Полная информация о чате — `$bot->chat($id)->info()`.
- Темы форумов: `createTopic('Новости', TopicIconColor::Blue)`, `renameTopic()`, `setTopicIcon()`, `closeTopic()`, `reopenTopic()`, `deleteTopic()`; `null` вместо темы — тема General. Писать в тему — `SendOptions::inThread($topic->id)`.

## Настройки бота

```php
use EugeneErg\TelegramBotApiClient\Domain\Bot\{BotCommand, CommandScope, WebAppMenuButton, BotSettingsChange};

$settings = $bot->settings();
$settings->setCommands([new BotCommand('start', 'Начать'), new BotCommand('help', 'Помощь')], language: 'ru');
$settings->setCommands([new BotCommand('ban', 'Забанить')], CommandScope::chatAdministrators($groupId));
$settings->setDescription('Помогаю с заказами', 'ru');
$settings->setMenuButton(new WebAppMenuButton('Магазин', 'https://example.com/shop'));
$settings->change(new BotSettingsChange(supportsInlineQueries: true, canReadAllGroupMessages: false));
```

- Область видимости команд — `CommandScope::default()`, `allPrivateChats()`, `allGroupChats()`, `allChatAdministrators()`, `chat()`, `chatAdministrators()`, `chatMember()`; Telegram показывает список самой узкой подходящей области.
- Тексты локализуются двухбуквенным кодом языка; `null` вместо текста убирает вариант для этого языка.
- `BotSettingsChange` — то, что настраивается в @BotFather; `null` оставляет настройку как есть.

## Бизнес-аккаунты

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

## Наборы стикеров

```php
use EugeneErg\TelegramBotApiClient\Domain\Sticker\NewSticker;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerFormat;

$stickers = $bot->stickers();
$stickers->create($owner, 'cats_by_my_bot', 'Котики', [
    new NewSticker(LocalFile::fromPath('cat.webp'), StickerFormat::Static, ['🐱'], ['кот']),
]);
$stickers->add($owner, 'cats_by_my_bot', new NewSticker(new FileId($id), StickerFormat::Static, ['😺']));
$set = $stickers->get('cats_by_my_bot');
$stickers->move($set->stickers[1], 0);
```

## Игры

```php
$bot->send(new GameMessage('snake'), $chatId);           // игра из @BotFather; кнопка «Играть» добавится сама
$bot->setGameScore($gameMessage, $user, 120);            // таблица рекордов обновится в сообщении
$top = $bot->gameHighScores($gameMessage, $user);
```

Нажатие кнопки игры — `CallbackQuery` с `GameRequest` в `payload`; ответьте `answerCallback($query, url: $gameUrl)`.

## Подарки

```php
$gifts = $bot->gifts();
$cake = $gifts->available()[0];
$gifts->send($user, $cake, 'С днём рождения!', payForUpgrade: true);
$gifts->giftPremium($user, PremiumPeriod::ThreeMonths);       // цена фиксирована: 1000 звёзд
$page = $gifts->ofChat($channel, new GiftQuery(unique: false, sortByPrice: true));
```

Звёзды бота — `$bot->stars()`: `balance()`, `transactions()` (с партнёром-источником или получателем: `UserPartner`, `ChatPartner`, `FragmentPartner`…), `cancelSubscription()` / `allowSubscriptionRenewal()` для подписок пользователей.

Платный контент — `new PaidMediaMessage(50, [new PaidPhoto($file), new PaidVideo($video)], 'Подпись', payload: 'post-1')`; полученный — контент `PaidMedia` (до покупки — `PaidMediaPreview`), покупка — событие `PaidMediaPurchased`.

Чек-листы (только от имени бизнес-аккаунта) — `new ChecklistMessage('Покупки', [new ChecklistItem(1, 'Хлеб')])` с `SendOptions::forBusinessConnection()`, правка — `$bot->editChecklist($message, ...)`; отметки и новые задачи — служебные события `ChecklistTasksDone` и `ChecklistTasksAdded`.

Подарки бизнес-аккаунта — `$bot->business($connection)->gifts()`, `convertGiftToStars()`, `upgradeGift()`, `transferGift()`, `deleteGift()`. Полученный подарок — служебные события `GiftReceived` и `UniqueGiftReceived`.

## Пользователи и бусты

```php
$photos = $bot->user($message->from)->profilePhotos(limit: 1);
$boosts = $bot->user($userId)->boostsIn($channel);          // бусты пользователя в чате
$bot->user($userId)->setEmojiStatus($emojiId, until: new DateTimeImmutable('+1 day'));
$bot->user($userId)->verify('Сотрудник');                   // для ботов-организаций; чат — $bot->chat($id)->verify()
```

События `ChatBoosted` и `ChatBoostRemoved` — с источником буста: `PremiumBoost`, `GiftCodeBoost`, `GiveawayBoost`.

## Модель

| Понятие | Типы |
|---|---|
| Бот | `BotCommand`, `CommandScope`, `MenuButton` (`CommandsMenuButton`, `WebAppMenuButton`, `DefaultMenuButton`), `BotSettingsChange` |
| Чаты | `Chat` → `PrivateChat`, `Group`, `Supergroup`, `Channel`; адрес — `ChatReference` = `ChatId` \| `ChatUsername` |
| Сообщение | `Message` (конверт) + `MessageContent`: `Text`, `Photo`, `Video`, `Animation`, `Audio`, `Document`, `Voice`, `VideoNote`, `Sticker`, `Location`, `Venue`, `Contact`, `Dice`, `ServiceEvent`…, `UnsupportedContent` |
| Отправитель, пересылка, ответ | `UserSender` \| `ChatSender`; `Forward` с `UserOrigin`, `HiddenUserOrigin`, `ChatOrigin`, `ChannelOrigin`; `Reply` с `Quote` |
| Текст | `FormattedText` (входящий, корректные смещения UTF-16), `MessageText` (исходящий: HTML, MarkdownV2 или entities), 22 вида `MessageEntity` |
| Файлы | источник `FileSource` = `FileId` \| `RemoteFile` \| `LocalFile`; полученные — `PhotoSizes`, `VideoFile`, `AudioFile`… |
| Клавиатуры | `InlineKeyboard` из `UrlButton`, `CallbackButton`, `WebAppButton`, `LoginButton`, `SwitchInlineQueryButton`, `CopyTextButton`, `GameButton`, `PayButton`…; `ReplyKeyboard`, `RemoveKeyboard`, `ForceReply` |
| Обновления | `Update` = `UpdateId` + `UpdateEvent`: `MessageReceived`, `MessageEdited`, `ChannelPostPublished`, `ChannelPostEdited`, `CallbackQueryReceived`, `PollUpdated`, `PollAnswered`, `ShippingQueryReceived`, `PreCheckoutQueryReceived`, `InlineQueryReceived`, `InlineResultChosen`, `BotMembershipChanged`, `MembershipChanged`, `JoinRequestReceived`, `ReactionChanged`, `ReactionCountsChanged`, `BusinessConnectionChanged`, `BusinessMessageReceived`, `BusinessMessageEdited`, `BusinessMessagesDeleted`, `ChatBoosted`, `ChatBoostRemoved`, `PaidMediaPurchased`, `UnsupportedUpdate` |
| Опросы | `Poll`, `PollOption` (устойчивый `PollOptionId`), `PollAnswer`; отправка — `PollMessage`, `PollChoice` |
| Чаты | `ChatInfo`, `ChatPhoto`; участники — `ChatMember` и наследники, `ChatPermissions`, `AdministratorRights`, `MembershipChange`; приглашения — `InviteLink`, `NewInviteLink`, `JoinRequest` |
| Inline-режим | `InlineQuery`, `ChosenInlineResult`, `InlineAnswer`, `InlineResultsButton`, результаты в `Domain\Inline\Result` |
| Платежи | `StarsInvoice`, `ProviderInvoice`, `LabeledPrice`, `ShippingOption`; полученные — `InvoiceContent`, `SuccessfulPayment`, `RefundedPayment`, `ShippingQuery`, `PreCheckoutQuery` |
| Служебные события | `MembersJoined`, `MemberLeft`, `TitleChanged`, `MessagePinned`, `TopicCreated`, `TopicEdited`, `AutoDeleteTimerChanged`, `VideoChatStarted`, `WebAppDataReceived`, `UsersShared`, `ChatShared`, `WriteAccessAllowed`… — все реализуют `ServiceEvent` |
| Значения | `Duration`, `Url`, `GeoPoint`, идентификаторы-value objects (`MessageId`, `UserId`, `FileId`, …) |

## Что ещё не покрыто доменом

Работа идёт вертикалями (см. `docs/decisions.md`). Готовы **вертикаль 1** — ядро: сообщения, медиа, альбомы, клавиатуры, файлы, callback-запросы, webhook, long polling — и **вертикаль 2**: опросы, платежи, inline-режим. Из **вертикали 3** готовы управление чатами (3a), настройки бота (3b), операции с сообщениями (3c: реакции, правка медиа, живая геопозиция, пачки, темы форумов, служебные события, кнопки выбора пользователя и чата), бизнес-аккаунты (3d), наборы стикеров, игры, подарки, звёзды, пользователи и бусты, платный контент, чек-листы, истории и розыгрыши (3e); дальше истории и прочее редкое.

Точное состояние — в реестре `Infrastructure\Mapping\Coverage`. Всё, чего нет в домене, доступно через низкоуровневый API, сгенерированный 1:1 из спецификации Bot API 10.5:

```php
$telegram->raw()->sendPoll(question: 'Как дела?', options: [...], chatId: 42);
```

## Ошибки

Все исключения реализуют `Domain\Exception\TelegramExceptionInterface`; временные (их можно повторить) — ещё и `RetryableExceptionInterface`.

| Исключение | Когда |
|---|---|
| `BadRequestException`, `UnauthorizedException`, `ForbiddenException`, `NotFoundException`, `ConflictException` | API вернул ошибку с соответствующим кодом |
| `TooManyRequestsException` | флуд-контроль, `getRetryAfter(): DateInterval` |
| `ChatMigratedException` | группа стала супергруппой, `getMigrateToChatId(): ChatId` |
| `ServerErrorException`, `TransportException` | 5xx, сеть, таймаут |
| `MappingException`, `HydrationException` | ответ не соответствует модели |

## Настройка

```php
$telegram = Telegram::create(
    $token,
    httpClient: $anyPsr18Client,        // таймаут клиента должен быть больше таймаута long polling (25 с)
    logger: $psr3Logger,
    baseUrl: 'http://localhost:8081',   // свой Bot API сервер
    testEnvironment: true,
    allowLocalFiles: true,              // сервер запущен с --local
    maxAttempts: 3,
);
```

## Архитектура

```
src/
├── Domain/           модель предметной области; ни от чего не зависит
├── Application/      Bot (фасад), LongPolling, WebhookRequestParser, UpdateDispatcher, порты
├── Infrastructure/
│   ├── Raw/          типы и методы Bot API 1:1 со спецификацией   [генерируется]
│   ├── Mapping/      антикоррупционный слой: Inbound, Outbound, реестр покрытия
│   ├── Gateway/      адаптеры портов Application (по одному на порт)
│   ├── Api/          HTTP-клиент Bot API, повторы, скачивание файлов
│   ├── Http/         PSR-18 клиент на cURL, multipart
│   ├── Serialization/ гидратор и нормализатор по сгенерированной схеме
│   └── Event/        минимальная реализация PSR-14
└── Telegram.php      composition root
```

Правило зависимостей (Domain ← Application ← Infrastructure) проверяется тестом. Решения и отвергнутые альтернативы — в [`docs/decisions.md`](docs/decisions.md).

## Разработка

```bash
composer check      # php-cs-fixer + phpstan (level max, strict rules) + phpunit
composer generate   # перегенерировать нижний слой из tools/spec/api.json
php tools/generate.php --update && composer cs-fix   # обновить спецификацию Bot API
```

После обновления спецификации `CoverageTest` покажет новые поля Bot API, которым нужно назначить статус в реестре покрытия.
