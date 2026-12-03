# Changelog

Формат — [Keep a Changelog](https://keepachangelog.com/ru/1.1.0/), версии — [SemVer](https://semver.org/lang/ru/).
До 1.0.0 минорная версия может ломать обратную совместимость; такие изменения помечаются в разделе «Изменено».

## [Unreleased]

### Добавлено

- Потоковые черновики: `Bot::draft()` → `DraftStream` (`thinking()`, `show()`, `finish()`), событие `MessageGenerationStopped` (`sendMessageDraft`, `stopped_message_generation`).
- `SendOptions::withThreadId()`.
- Rich-сообщения в HTML и Markdown со встроенными медиа: `RichMessage::html()` / `::markdown()`, `RichMedia`; отправка через `Bot::send()`, rich-черновики через `DraftStream::show()` (`sendRichMessage`, `sendRichMessageDraft`).
- Чтение полученных rich-сообщений: `RichContent` с блоками (`Domain\Message\Rich\Block`) и форматированным текстом (`Domain\Message\Rich\Text`), `plainText()`; неизвестное — `UnsupportedBlock` / `UnsupportedRichText`.
- Rich-сообщения из блоков: `RichMessage::blocks()` на той же модели, `MediaEmbed` для отправляемых медиа, `Thinking` в черновиках; полученный `RichContent` отправляется обратно по `FileId`.
- Эфемерные сообщения: `SendOptions::ephemeral(Ephemeral::for($user) | Ephemeral::answering($query))`, `Message::$ephemeralId`, правка и удаление через `EphemeralMessage` в `editText/editCaption/editMedia/editKeyboard/delete`, ответ на эфемерное сообщение через `ReplyTo(EphemeralMessageId)` и `Bot::reply()`.
- `Bot::editText()` принимает `RichMessage`.
- HTML-виджеты: `WidgetMessage`, `SharedWidgetMessage`, `WidgetContent`, события `WidgetQueryReceived` / `SharedWidgetQueryReceived`, `Bot::answerWidgetQuery()`, `editWidgetData()`, `editSharedWidgetData()`; виджеты и `RichMessage` как контент inline-результатов.
- Личные сообщения каналов и предложенные посты: `Message::$directMessagesTopic`, `SendOptions::inDirectMessagesTopic()` (и автоматически в `Bot::reply()`), `SendOptions::suggestingPost(SuggestedPost)`, `Message::$suggestedPost`, `Bot::approveSuggestedPost()` / `declineSuggestedPost()`, служебные события `SuggestedPost*`, валюта `Ton`.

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

[Unreleased]: https://github.com/EugeneErg/TelegramBotApiClient/compare/0.1.0...HEAD
[0.1.0]: https://github.com/EugeneErg/TelegramBotApiClient/releases/tag/0.1.0
