# Changelog

Формат — [Keep a Changelog](https://keepachangelog.com/ru/1.1.0/), версии — [SemVer](https://semver.org/lang/ru/).
С 1.0.0 обратную совместимость публичного API ломает только мажорная версия; до 1.0.0 её могла ломать минорная, такие изменения помечены в разделе «Изменено».

## [Unreleased]

## [1.0.1] — 2026-12-24

### Исправлено

- В проекте без реализации PSR-17 клиент падал при создании: `No PSR-17 request factory found`. Пакет требует `psr/http-factory-implementation`: если в проекте разрешён плагин `php-http/discovery`, он сам ставит `nyholm/psr7`. README ставит `nyholm/psr7` явно.

## [1.0.0] — 2026-12-11

Первая стабильная версия. Публичный API тот же, что в 0.13.0; с этой версии он меняется несовместимо только в мажорных релизах, что проверяет Roave BackwardCompatibilityCheck на каждом pull request. Что входит в публичный API — в README, раздел «Versioning and compatibility».

## [0.13.0] — 2026-12-11

Последний пересмотр имён перед 1.0: после 1.0 публичные имена меняются только в мажорной версии.

### Изменено (ломает совместимость)

- Все исключения, которые ловит пользователь, — в одном пространстве имён `EugeneErg\TelegramBotApiClient\Exception` вместо трёх (`Domain\Exception`, `Application\Exception`, `Infrastructure\Exception`).
- `FileDownloadException` разделён по смыслу: `FileNotAvailableException` (Telegram не дал пути к файлу) и `FileWriteException` (не удалось записать скачанное). Сбой самой загрузки — по-прежнему `DownloadFailedException`.
- `TransportException::fromClient()` убран из публичного API: разбор ошибки PSR-18 — дело транспорта.
- `MappingException::unknown()` принимает дискриминатор (`int|string`) вместо сырого объекта.
- Моменты времени везде называются `*At`: `Message::$date` и `ForwardOrigin::$date` → `$sentAt`, `InitData::$authDate` → `$authenticatedAt`.
- У булевых свойств нет префиксов `is`/`has` (одно понятие писалось двумя способами: `anonymous` и `isAnonymous`): `isAnonymous` → `anonymous`, `isBot` → `bot`, `isClosed` → `closed`, `hasCustomCertificate` → `customCertificate`, `isDirectMessages` → `directMessages`, `isFirstPayment` → `firstPayment`, `isFlexible` → `flexible`, `isForum` → `forum`, `isFromOffline` → `fromOffline`, `hasMainWebApp` → `mainWebApp`, `isMember` → `member`, `isPremium` → `premium`, `isPrimary` → `primary`, `isRevoked` → `revoked`, `hasSpoiler` → `spoiler`, `isTopicMessage` → `topicMessage`, `hasTopicSidebar` → `topicSidebar`, `hasTopicsEnabled` → `topicsEnabled`, `hasUsername` → `withUsername`. Права `can*` и методы `is*()` не менялись.
- `Bot::answerCallback()` → `answerCallbackQuery()`, `rejectCheckout()` → `declineCheckout()`, `rejectShippingQuery()` → `declineShippingQuery()`.

### Как обновиться

- `use EugeneErg\TelegramBotApiClient\Domain\Exception\…`, `…\Application\Exception\…`, `…\Infrastructure\Exception\…` → `use EugeneErg\TelegramBotApiClient\Exception\…`.
- `catch (FileDownloadException)` → `catch (FileNotAvailableException | FileWriteException)`.
- `$message->date` → `$message->sentAt`, `$origin->date` → `$origin->sentAt`, `$initData->authDate` → `$initData->authenticatedAt`.
- `$user->isBot` → `$user->bot`, `hasSpoiler: true` → `spoiler: true` и так далее по списку выше; в именованных аргументах конструкторов — так же.
- `answerCallback(` → `answerCallbackQuery(`, `reject` → `decline` у платежей.

## [0.12.0] — 2026-12-07

### Добавлено

- Мутационное тестирование на 100%: Infection не находит ни одного выжившего мутанта (было 89% покрытого кода). Порог в CI поднят до 100; мутант, который не может изменить поведение, помечен на месте `@infection-ignore-all` с причиной.
- `UserId::of()`, `ChatId::of()`, `ChatId::reference()` и `ChatId::privateWith()` — один способ получить идентификатор из объекта или числа вместо частных помощников в каждом классе.
- `WireFaker` заполняет объекты данными, которые принимает доменная модель: валюта, payload, значение кубика, непустые списки вариантов, чатов, пользователей и кнопок, текст кнопок, URL в полях `*_url`, одно из необязательных полей там, где Telegram всегда присылает хотя бы одно. Тесты на `FakeTelegram` получают пригодные объекты без ручного заполнения.
- `FakeTelegram` отвечает на копирование и пересылку нескольких сообщений по одному id на сообщение (раньше — пустой список).
- Все закрытые иерархии домена помечены `@phpstan-sealed`: чаты, участники, содержимое и служебные события сообщений, источники пересылки, фоны, бусты, счета, события обновлений и другие. PHPStan проверяет `match` по ним на полноту без `default`.

### Изменено

- Конструкторы полученных объектов проверяют элементы своих списков так же, как объекты, которые заполняет пользователь: неверный элемент — `InvalidArgumentException` в месте передачи, а не ошибка позже.
- `Stars::transactions()` без смещения не передаёт `offset=0`, как и остальные постраничные вызовы.

## [0.11.0] — 2026-12-07

### Добавлено

- Тест, что библиотека не блокирует при асинхронном PSR-18 клиенте на fibers (AMPHP, ReactPHP): запросы из разных fibers идут параллельно, `LongPolling` пережидает 429 через подменяемый `Sleeper`, не останавливая цикл событий. Пример с AMPHP — в документации.
- Обещание совместимости в README (раздел «Versioning and compatibility»): что публично, что `@internal`, как приходят новые версии Bot API.
- Проверка совместимости в CI: каждый PR сравнивается с последним релизом через Roave BackwardCompatibilityCheck; ломающее изменение допускается только с меткой `breaking-change`.

### Изменено (ломает совместимость)

- Свои `Money` и `Currency` (`Domain\Payment`) вместо `moneyphp/money`: сумма в минимальных единицах валюты (`int`), как её передаёт Telegram. Зависимость `moneyphp/money` и требование `ext-bcmath` убраны; в runtime остались только PSR-интерфейсы и `php-http/discovery`.

### Как обновиться

- `use Money\Money` → `use EugeneErg\TelegramBotApiClient\Domain\Payment\Money`, то же для `Currency`.
- `Money::EUR(1990)` → `Money::of(1990, 'EUR')`.
- `$money->getAmount()` (строка) → `$money->amount` (`int`); `$money->getCurrency()->getCode()` → `$money->currency->code`.
- `equals()`, `greaterThan()`, `add()`, `isPositive()` остались; суммы разных валют не складываются и не сравниваются (исключение).

## [0.10.0] — 2026-12-04

Последняя версия перед 1.0: публичный API приведён в порядок, с 1.0 он меняется только в мажорных версиях.

### Изменено (ломает совместимость)

- Порты `Application\Port\*` (кроме `Sleeper`) и конструкторы `Bot`, `ChatActions`, `BusinessActions`, `BotSettings`, `Gifts`, `Stars`, `StickerSets`, `UserActions`, `LongPolling`, `WebhookRequestParser` помечены `@internal`. Порты получают методы с каждой новой версией Bot API; будь они публичными, каждое обновление Telegram было бы мажорным релизом. Объекты по-прежнему создаёт `Telegram`, для тестов есть `FakeTelegram`.
- `TooManyRequestsException`: вместо `getRetryAfter(): DateInterval` и `getRetryAfterSeconds(): int` один `getRetryAfter(): Duration` — как всё время в библиотеке.
- `BotToken` переехал из `Domain\ValueObject` в `Domain\Bot`.
- `Message::$hasProtectedContent` переименован в `$protectedContent`, как в `ChatInfo`.

### Как обновиться

- `$e->getRetryAfterSeconds()` → `$e->getRetryAfter()->seconds`; `$e->getRetryAfter()` там, где нужен `DateInterval` → `$e->getRetryAfter()->toInterval()`.
- `use ...\Domain\ValueObject\BotToken` → `use ...\Domain\Bot\BotToken`.
- `$message->hasProtectedContent` → `$message->protectedContent`.
- Если вы создавали `Bot` или реализовывали порт сами — используйте `Telegram::create()` (свой HTTP-клиент передаётся в `httpClient`) и `FakeTelegram` в тестах.

## [0.9.0] — 2026-12-04

### Изменено

- Тесты лимитов прикладного слоя: каждое документированное ограничение вызова (длины имён и описаний, число сообщений, цены в звёздах, эмодзи и ключевые слова стикеров) проверяется по обе стороны границы, и неверное значение не доходит до Telegram. Пойманных мутаций — 89,3%, порог поднят до 89%.
- Тест «ничего не теряется»: для каждого объекта, который читают маперы, каждое необязательное поле добавляется по очереди, и результат отображения обязан измениться. Поле, прочитанное не под тем именем, проигнорированное или с неверным значением по умолчанию, называется по имени; новое поле из спецификации нужно отобразить или явно отметить как неприменимое. Пойманных мутаций — 88%, порог поднят до 88%.
- Доменные иерархии, которые уходят в Bot API (`OutgoingContent`, `InlineButton`, `KeyboardButton`, `RichBlock`, `RichText`, `MessageEntity`, `InlineResult`, `Reaction` и др.), помечены `@phpstan-sealed`: свой подкласс отправить нельзя, и теперь phpstan скажет об этом сразу, а не исключение при отправке. Маперы разбирают их без ветки `default`.
- Тесты для того, что решает только сторона отправки: какие виды сообщений принимают эфемерные параметры, кнопки и блоки, которые нельзя положить в расширенное сообщение, чек-листы, необязательные поля inline-результатов и счетов. Пойманных мутаций — 86,7%, порог поднят до 86%.

### Исправлено

- `FakeTelegram::callbackQuery()`: сообщение с кнопкой теперь от бота, как в Telegram (раньше `from` оказывался обычным пользователем).
- `FakeTelegram::textMessage()` с отрицательным `chatId` создаёт сообщение в группе, а не в «личном чате» с отрицательным id.
- `FakeTelegram`: строковые поля `id` в ответах заполняются, поэтому `savePreparedInlineMessage()` и подобные методы больше не падают на пустом id.

## [0.8.0] — 2026-12-04

### Изменено

- Мутационное тестирование (Infection) каждую ночь; порог — достигнутые 82% пойманных мутаций, он не должен снижаться. Первый прогон нашёл пробелы в тестах проверки данных Mini App — они закрыты.
- Граничные тесты доменных правил: каждый лимит (длины текстов опроса, точность и радиус геолокации, цены в звёздах и TON, эмодзи стикера и т.д.) проверяется по обе стороны границы. Пойманных мутаций — 84% (было 82%), порог поднят до 83%.
- Тесты «туда и обратно» для маперов: JSON каждого вида расширенного блока и текста, сущности, inline-кнопки и реакции проходит путь Telegram → модель → Telegram и сравнивается с исходным. Пойманных мутаций — 85,5%, порог поднят до 85%.
- Неизвестный вариант (статус участника, реакция, подарок, источник буста, тема, фон из более новой версии Bot API) теперь называется в `MappingException`: `Unknown chat member status "ghost".` Полноту разбора вариантов проверяет phpstan (`@phpstan-sealed` в сгенерированных интерфейсах).
- `InitDataValidator` сравнивает хеш точно (без приведения к нижнему регистру) и больше не открывает тестовый метод `withPublicKey()`.

### Исправлено

- Обновление, которое не удаётся отобразить в модель (например, новый статус участника чата), больше не останавливает получение обновлений: раньше исключение вылетало на весь пакет `getUpdates`, offset не сдвигался и бот застревал на этом пакете. Теперь такое обновление приходит как `UnsupportedUpdate` с исходными данными и причиной в новом поле `reason`.

## [0.7.0] — 2026-12-04

### Добавлено

- Инструменты для тестирования ботов: `Testing\FakeTelegram` — Telegram без сети на месте HTTP-клиента. Отвечает на любой из 194 методов правдоподобным результатом (ответы генерируются из схемы API, отправленные значения подставляются), записывает вызовы с параметрами и загруженными файлами (`calls()`, `lastCall()`, `FakeCall::upload()`), умеет отвечать заданным (`willReturn()`) и падать как Telegram (`willFail()`), отдаёт файлы (`withFile()`) и собирает входящие обновления из частичных данных (`update()`, `textMessage()`, `callbackQuery()`).

## [0.6.0] — 2026-12-04

### Добавлено

- Проверка данных Mini App (`Telegram.WebApp.initData`): `$telegram->initDataValidator()->validate($initData, maxAge: Duration::minutes(60))` проверяет подпись токеном бота, а `InitDataValidator::forThirdParty($botId)` — публичным ключом Telegram, без токена. Возраст данных задаётся явно (`null` — не проверять); результат — `InitData` с `WebAppUser`, `WebAppChat` и всеми полями как есть. Проверено на данных, подписанных Telegram.

## [0.5.0] — 2026-12-04

### Изменено

- **Несовместимо:** `Telegram::create()` по умолчанию больше не повторяет запросы и не ждёт (`maxAttempts` теперь 1 вместо 3). Ошибка выбрасывается сразу; прежнее поведение — `maxAttempts: 3`. `LongPolling::listen()` по-прежнему пережидает 429 и временные ошибки сам.
- README на английском; руководство переехало на сайт https://eugeneerg.github.io/telegram-bot-api-client-docs/ (тоже на английском), папка `docs/guide` удалена.

## [0.4.0] — 2026-12-03

### Добавлено

- `UpdateDispatcher::dispatchAll($updates, $onError)`: ошибка в слушателе передаётся обработчику, update подтверждается, цикл идёт дальше — один сбойный update больше не роняет бота навсегда.
- `Bot::download()`, `downloadTo()` и `prepareFile()` принимают любой файл (`TelegramFile`: документ, фото, видео, голосовое, стикер…), а не только `FileInfo`.
- `Message::isCommand('start', ...)` — `bool` вместо `$message->command()?->is(...)`.
- `CallbackQuery::message()` — сообщение с нажатой кнопкой для `editText()` и `editKeyboard()`, в чате или inline.
- Пример бота: `examples/bot.php`.
- Ежедневная проверка новых версий Bot API (workflow `Bot API updates`): PR с перегенерированным нижним слоем и отчётом `tools/coverage-report.php`.
- Тест покрытия проверяет и обратное: каждый метод и поле спецификации учтены в `Coverage`.

### Изменено

- Граница публичного API описана в руководстве («Публичный API и совместимость»). Классы Gateway, Mapping, Serialization и внутренние классы Api и Http помечены `@internal`: на них больше не распространяется обещание совместимости. Архитектурный тест следит, чтобы публичные сигнатуры их не раскрывали.

## [0.3.0] — 2026-12-03

Покрывает Bot API 10.5 полностью: все 194 метода и все поля типов доступны через доменную модель.

### Добавлено

- Живые фото: `LivePhotoMessage` (`sendLivePhoto`, альбомы, `editMedia()`, медиа опросов), `PaidLivePhoto`, полученные — `LivePhoto`, `PaidMediaLivePhoto`.
- Заявки на вступление через бота: `Bot::decideJoinRequest()`, `Bot::showJoinRequestWebApp()`.
- Управляемые боты: `RequestManagedBotButton`, `Bot::managedBot()`, `UserActions::prepareKeyboardButton()`, событие `ManagedBotCreated`, обновление `ManagedBotChanged`.
- Гостевые сообщения: обновление `GuestMessageReceived`, `Bot::answerGuestQuery()`; поля сообщения `guestQuery`, `guestCaller`, `receiver`, `senderTag`.
- Фоны экрана «поделиться»: `Bot::shareThemeBackdrops()`; личный канал пользователя: `UserActions::personalChatMessages()`; ошибки Telegram Passport: `UserActions::setPassportErrors()`.
- Подарки: оформление, варианты уникальных, цвета и редкость частей, цена последней перепродажи; качества видео (`VideoFile::$qualities`); партнёрские транзакции; обновление `SubscriptionChanged`; `videoStartAt` у `forward()` и `copy()`.
- Полная информация о чате: `ChatInfo` с `ChatAppearance`, `Birthdate`, `UserRating`, `BusinessProfile`, `Community`, `ShareTheme`, кошельком TON, ценой сообщений и другими полями.
- Ответы: `Reply::$external` (сообщение из другого чата), ответы на истории, задачи чек-листа и варианты опроса; цитаты из rich-сообщений — входящие и исходящие (`ReplyTo` с `RichText`).
- Служебные события: `ChatBackgroundSet`, `CommunityChat{Added,Joined,Removed}`, `DirectMessagePriceChanged`, `PaidMessagePriceChanged`, `PaidMessagesWaived`, `TonWalletTransferred`, `WebsiteConnected`, `PassportDataReceived`; поля сообщения `paidPost` и `paidPrice`.

### Изменено

- `TransportException` стал абстрактным; сетевые ошибки делятся на `RequestNotSentException` (запрос не ушёл, повтор безопасен) и `DeliveryUnknownException` (запрос мог дойти), ошибки скачивания — `DownloadFailedException`. Код с `catch (TransportException)` работает как прежде.
- Неизвестные виды обновлений и содержимого сохраняют исходные данные, включая поля, которых нет в схеме.
- `Bot::__construct()` принимает ещё `ManagedBotGateway`, порты `MessageGateway`, `UserGateway` и др. получили новые методы: затрагивает только тех, кто собирает `Bot` или реализует порты сам; `Telegram::create()` не изменился.

## [0.2.0] — 2026-12-03

Покрывает Bot API 10.5: 182 из 194 методов доступны через доменную модель, остальные — через `raw()`.

### Добавлено

- Потоковые черновики: `Bot::draft()` → `DraftStream` (`thinking()`, `show()`, `finish()`), событие `MessageGenerationStopped` (`sendMessageDraft`, `stopped_message_generation`).
- `SendOptions::withThreadId()`.
- Rich-сообщения в HTML и Markdown со встроенными медиа: `RichMessage::html()` / `::markdown()`, `RichMedia`; отправка через `Bot::send()`, rich-черновики через `DraftStream::show()` (`sendRichMessage`, `sendRichMessageDraft`).
- Чтение полученных rich-сообщений: `RichContent` с блоками (`Domain\Message\Rich\Block`) и форматированным текстом (`Domain\Message\Rich\Text`), `plainText()`; неизвестное — `UnsupportedBlock` / `UnsupportedRichText`.
- Rich-сообщения из блоков: `RichMessage::blocks()` на той же модели, `MediaEmbed` для отправляемых медиа, `Thinking` в черновиках; полученный `RichContent` отправляется обратно по `FileId`.
- Эфемерные сообщения: `SendOptions::ephemeral(Ephemeral::for($user) | Ephemeral::answering($query))`, `Message::$ephemeralId`, правка и удаление через `EphemeralMessage` в `editText/editCaption/editMedia/editKeyboard/delete`, ответ на эфемерное сообщение через `ReplyTo(EphemeralMessageId)` и `Bot::reply()`.
- `Bot::editText()` принимает `RichMessage`.
- HTML-виджеты: `WidgetMessage`, `SharedWidgetMessage`, `WidgetContent`, события `WidgetQueryReceived` / `SharedWidgetQueryReceived`, `Bot::answerWidgetQuery()`, `editWidgetData()`, `editSharedWidgetData()`; виджеты и `RichMessage` как контент inline-результатов.
- Необязательный секрет `TELEGRAM_TEST_GROUP_ID` (id или `@имя` группы) для живых тестов, которым нужна группа с ботом-администратором.
- Личные сообщения каналов и предложенные посты: `Message::$directMessagesTopic`, `SendOptions::inDirectMessagesTopic()` (и автоматически в `Bot::reply()`), `SendOptions::suggestingPost(SuggestedPost)`, `Message::$suggestedPost`, `Bot::approveSuggestedPost()` / `declineSuggestedPost()`, служебные события `SuggestedPost*`, валюта `Ton`.

### Изменено

- `Bot::__construct()` принимает ещё `WidgetGateway`, а порты `MessageGateway` и др. получили новые методы: затрагивает только тех, кто собирает `Bot` или реализует порты сам; `Telegram::create()` не изменился.
- `SendOptions::with*()` и другие производные методы строятся через один приватный `with()`; поведение прежнее.

### Известно по живому API

- Эфемерные сообщения работают только в группах, где бот администратор (в личном чате — `BOT_NOT_ADMIN`).
- Виджеты Telegram включает для бота отдельно (иначе — `INPUT_MEDIA_WIDGET_NOT_ALLOWED`).

## [0.1.0] — 2026-12-03

Покрывает Bot API 10.5: 167 из 194 методов доступны через доменную модель, остальные — через `raw()`.

### Добавлено

- Лицензия MIT.
- Тесты против настоящего Bot API (`composer test-live`, workflow `Live Telegram`).
- Два слоя: сгенерированный из спецификации Raw-клиент (`Infrastructure\Raw`) и доменная модель с анти-коррупционными мапперами; реестр покрытия `Coverage` проверяется тестом против спецификации.
- PSR-18/17 для HTTP, PSR-14 для диспетчеризации обновлений, PSR-3 для логов.
- Сообщения: текст с разметкой и командами, медиа и альбомы, опросы, игры, чек-листы, платный контент, реакции, редактирование, живая локация, пересылка и копирование пачкой.
- Обновления: long polling и webhook, типизированный разбор всех поддерживаемых видов.
- Чаты: управление участниками, права и администраторы, форумы, ссылки-приглашения, бусты, верификация.
- Inline-режим, платежи (moneyphp/money), Telegram Stars, подарки, истории и розыгрыши.
- Бизнес-аккаунты, наборы стикеров, настройки бота (команды, описания, меню).
- Объекты-области на фасаде: `$bot->chat()`, `settings()`, `business()`, `stickers()`, `gifts()`, `stars()`, `user()`.
- Строгие входные данные: элементы массивов проверяются при создании (`Elements::check`), несовместимые с методом опции отправки отклоняются исключением, а не теряются молча.

### Не реализовано в домене (доступно через `raw()`)

Черновики и rich-сообщения, виджеты, эфемерные сообщения, управляемые боты, предложенные посты, Telegram Passport и ряд новых методов 10.x — 27 методов, список в `Coverage`.

[Unreleased]: https://github.com/EugeneErg/TelegramBotApiClient/compare/1.0.1...HEAD
[1.0.1]: https://github.com/EugeneErg/TelegramBotApiClient/compare/1.0.0...1.0.1
[1.0.0]: https://github.com/EugeneErg/TelegramBotApiClient/compare/0.13.0...1.0.0
[0.13.0]: https://github.com/EugeneErg/TelegramBotApiClient/compare/0.12.0...0.13.0
[0.12.0]: https://github.com/EugeneErg/TelegramBotApiClient/compare/0.11.0...0.12.0
[0.11.0]: https://github.com/EugeneErg/TelegramBotApiClient/compare/0.10.0...0.11.0
[0.10.0]: https://github.com/EugeneErg/TelegramBotApiClient/compare/0.9.0...0.10.0
[0.9.0]: https://github.com/EugeneErg/TelegramBotApiClient/compare/0.8.0...0.9.0
[0.8.0]: https://github.com/EugeneErg/TelegramBotApiClient/compare/0.7.0...0.8.0
[0.7.0]: https://github.com/EugeneErg/TelegramBotApiClient/compare/0.6.0...0.7.0
[0.6.0]: https://github.com/EugeneErg/TelegramBotApiClient/compare/0.5.0...0.6.0
[0.5.0]: https://github.com/EugeneErg/TelegramBotApiClient/compare/0.4.0...0.5.0
[0.4.0]: https://github.com/EugeneErg/TelegramBotApiClient/compare/0.3.0...0.4.0
[0.3.0]: https://github.com/EugeneErg/TelegramBotApiClient/compare/0.2.0...0.3.0
[0.2.0]: https://github.com/EugeneErg/TelegramBotApiClient/compare/0.1.0...0.2.0
[0.1.0]: https://github.com/EugeneErg/TelegramBotApiClient/releases/tag/0.1.0
