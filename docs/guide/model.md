[← Оглавление](../../README.md#документация)

# Модель, ошибки, архитектура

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
| Управление чатом | `ChatInfo` (с `ChatAppearance`, `Birthdate`, `UserRating`, `BusinessProfile`, `ShareTheme`), `ChatPhoto`; участники — `ChatMember` и наследники, `ChatPermissions`, `AdministratorRights`, `MembershipChange`; приглашения — `InviteLink`, `NewInviteLink`, `JoinRequest` |
| Inline-режим | `InlineQuery`, `ChosenInlineResult`, `InlineAnswer`, `InlineResultsButton`, результаты в `Domain\Inline\Result` |
| Платежи | `StarsInvoice`, `ProviderInvoice`, `LabeledPrice`, `ShippingOption`; полученные — `InvoiceContent`, `SuccessfulPayment`, `RefundedPayment`, `ShippingQuery`, `PreCheckoutQuery` |
| Служебные события | `MembersJoined`, `MemberLeft`, `TitleChanged`, `MessagePinned`, `TopicCreated`, `TopicEdited`, `AutoDeleteTimerChanged`, `VideoChatStarted`, `WebAppDataReceived`, `UsersShared`, `ChatShared`, `WriteAccessAllowed`… — все реализуют `ServiceEvent` |
| Значения | `Duration`, `Url`, `GeoPoint`, идентификаторы-value objects (`MessageId`, `UserId`, `FileId`, …) |

## Покрытие Bot API

Почти весь Bot API 10.5 доступен через модель предметной области. Что ещё не перенесено (эфемерные сообщения, виджеты, предложенные посты, управляемые боты, гостевые сообщения, живые фото, Passport и несколько мелких методов), точно перечислено в реестре `Infrastructure\Mapping\Coverage`. Всё это доступно через низкоуровневый API, сгенерированный 1:1 из спецификации:

```php
$telegram->raw()->deleteEphemeralMessage(chatId: 42, receiverUserId: 7, ephemeralMessageId: 1);
```

## Ошибки

Все исключения реализуют `Domain\Exception\TelegramExceptionInterface`; временные (их можно повторить) — ещё и `RetryableExceptionInterface`.

| Исключение | Когда |
|---|---|
| `BadRequestException`, `UnauthorizedException`, `ForbiddenException`, `NotFoundException`, `ConflictException` | API вернул ошибку с соответствующим кодом |
| `TooManyRequestsException` | флуд-контроль, `getRetryAfter(): DateInterval` |
| `ChatMigratedException` | группа стала супергруппой, `getMigrateToChatId(): ChatId` |
| `ServerErrorException` | 5xx |
| `TransportException` → `RequestNotSentException` | запрос не ушёл (DNS, соединение, TLS): повтор безопасен |
| `TransportException` → `DeliveryUnknownException` | запрос ушёл или мог уйти, ответа нет (обрыв, таймаут): Telegram мог его выполнить, повтор отправки может дать дубль |
| `TransportException` → `DownloadFailedException` | файл не скачать: локального файла нет или сервер ответил ошибкой |
| `MappingException`, `HydrationException` | ответ не соответствует модели |

Различить «не ушёл» и «мог дойти» умеет только встроенный cURL-клиент. С другим PSR-18 клиентом сетевая ошибка всегда `DeliveryUnknownException`. Методы `get*` клиент сам повторяет при любой сетевой ошибке; остальные повторы — решение приложения.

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

## Публичный API и совместимость

Обещание совместимости ([SemVer](https://semver.org/lang/ru/)) распространяется на:

- `Telegram`, всё в `Domain` и `Application`;
- `Infrastructure\Exception` (исключения, которые вы ловите), `Infrastructure\Event` (PSR-14), `Infrastructure\Http\CurlHttpClient`, `Infrastructure\Api\WebhookReplyEncoder`, `Infrastructure\SystemSleeper`;
- `Infrastructure\Raw` — через `$telegram->raw()`; эти классы повторяют Bot API один в один и меняются вместе с ним.

Остальное помечено `@internal` и может меняться в любом релизе: Gateway, Mapping, Serialization, внутренние классы Api и Http. PHPStan и IDE предупреждают об их использовании. Публичные методы публичных классов не принимают и не возвращают внутренние типы — это проверяет архитектурный тест.

Порты в `Application\Port` публичны, но в них добавляются методы вместе с новыми возможностями Bot API. Если реализуете порт сами, учитывайте, что минорный релиз может потребовать дописать методы; через `Telegram::create()` это вас не касается.

