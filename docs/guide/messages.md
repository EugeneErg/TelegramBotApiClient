[← Оглавление](../../README.md#документация)

# Сообщения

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

Правка, удаление, пересылка — по самому сообщению или по адресу `ChatMessage`; `editText()` принимает и `RichMessage`; для inline-сообщений — по `InlineMessageId` (тогда Telegram не возвращает сообщение, и тип результата это отражает):

```php
$edited = $bot->editText($message, MessageText::plain('Новый текст'));   // Message
$bot->editText(new InlineMessageId($id), MessageText::plain('...'));     // null
$bot->deleteMany($chatId, ...$ids);  // любое количество, пачками по 100
```

Скачать можно любой файл из сообщения — документ, фото нужного размера, голосовое, стикер — без раскопок до `FileId`:

```php
if ($message->content instanceof Document) {
    $bytes = $bot->download($message->content->document);       // до 20 МБ
}
$bot->downloadTo($message->content->sizes->largest(), '/tmp/photo.jpg');
```

## Потоковые черновики

Пока ответ генерируется (например, LLM), его можно показывать в личном чате анимированным черновиком. Черновик — временный предпросмотр на 30 секунд, поэтому `finish()` отправляет настоящее сообщение и закрывает поток:

```php
$stream = $bot->draft($user, canStop: true);   // личный чат: PrivateChat, User, ChatId или int
$stream->thinking();                             // «Думаю…»
foreach ($llm->stream($prompt) as $chunk) {
    $text .= $chunk;
    $stream->show($text);                        // весь текст, а не приращение
}
$stream->finish(MessageText::markdownV2($text));
```

С `canStop: true` у пользователя есть кнопка «стоп»; нажатие приходит событием `MessageGenerationStopped`, а `$stream->isStoppedBy($event->stop)` говорит, к какому потоку оно относится. `keepOnStop` без `canStop` бессмыслен и отклоняется исключением.

Событие остановки — обычный update: при однопоточном long polling оно будет обработано только после того, как текущий обработчик закончит генерацию. Чтобы реально прерывать генерацию, обрабатывайте updates отдельно от генерации (webhook, очередь, воркеры) и передавайте генератору сигнал отмены по `draftId`.

## Rich-сообщения

Заголовки, списки, таблицы и встроенные медиа описываются rich-разметкой Telegram (HTML или Markdown — это отдельные диалекты, не `parse_mode` обычных сообщений). Отправляются как любой другой контент:

```php
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\{RichMessage, RichMedia};

$bot->send(RichMessage::html(
    '<h1>Отчёт</h1><p>Продажи выросли</p><img src="tg://photo?id=chart">',
    [new RichMedia('chart', new PhotoMessage(LocalFile::fromPath('/tmp/chart.png')))],
), $chat);

$bot->send(RichMessage::markdown("# Итоги\n\n- раз\n- два", rightToLeft: false, detectEntities: true), $chat);
```

Медиа подключаются ссылками `tg://photo?id=…`, `tg://video?id=…`, `tg://document?id=…`, `tg://audio?id=…`. Подпись у самого медиа запрещена (Telegram её бы молча выбросил) — текст пишется в разметке. В черновике (`$stream->show(RichMessage …)`) допустимы только файлы, уже лежащие на серверах Telegram (`FileId`).

Полученное rich-сообщение приходит как `RichContent` — дерево блоков (`Paragraph`, `Heading`, `ListBlock`, `Table`, `Quotation`, `Gallery`, `Details`, `MapBlock`, `ButtonRow`, `MediaBlock`…) с форматированным текстом (`Styled`, `Linked`, `UserMention`, `FormattedDate`…). У любого текста есть `plainText()`:

```php
if ($message->content instanceof RichContent) {
    foreach ($message->content->blocks as $block) {
        if ($block instanceof Heading) {
            echo str_repeat('#', $block->level), ' ', $block->text->plainText(), "\n";
        }
    }
}
```

Неизвестные новые виды блоков и текста приходят как `UnsupportedBlock` / `UnsupportedRichText` с исходными данными, не ломая всё сообщение.

### Из блоков

Те же классы собирают сообщение без разметки и экранирования:

```php
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\{Heading, Paragraph, ListBlock, ListItem, MediaEmbed, Caption, ButtonRow};
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\{PlainText, Fragments, Styled, TextStyle};
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichButton;

$bot->send(RichMessage::blocks([
    new Heading(new PlainText('Отчёт'), 2),
    new Paragraph(new Fragments(new PlainText('Рост '), new Styled(TextStyle::Bold, new PlainText($growth)))),
    new ListBlock([new ListItem([new Paragraph(new PlainText('готово'))], checked: true)]),
    new MediaEmbed(new PhotoMessage(LocalFile::fromPath('/tmp/chart.png')), new Caption(new PlainText('График'))),
    new ButtonRow([new RichButton(new PlainText('Подробнее'), new CallbackButton('Подробнее', 'details'))]),
]), $chat);
```

Полученный `RichContent` можно отправить обратно: `RichMessage::blocks($content->blocks)` — медиа уйдут по их `FileId`. Что Telegram не примет или молча проигнорирует, отклоняется до запроса: неизвестные блоки, подпись у самого медиа, метка пункта списка из полученного сообщения, иконка/стиль/`disabled` у действия кнопки (вид задаёт `RichButton`), игровая и платёжная кнопки, блок `Thinking` вне черновика. `Thinking` — плейсхолдер «Думаю…» для `$stream->show(RichMessage::blocks([...]))`.

## Эфемерные сообщения

Сообщение, которое видит только один пользователь. Работает в группах, где бот — администратор (в личном чате Telegram отвечает `BOT_NOT_ADMIN`); доставка не гарантирована, особенно тем, кто не в сети.

```php
use EugeneErg\TelegramBotApiClient\Domain\Message\Ephemeral\{Ephemeral, EphemeralMessage};

$sent = $bot->send(TextMessage::plain('Только для тебя'), $groupId, options: (new SendOptions())->ephemeral(Ephemeral::for($user)));

// ответ на нажатие кнопки, видимый только нажавшему (на запрос всё равно нужно answerCallback)
$bot->send(TextMessage::plain('Принято'), $groupId, options: (new SendOptions())->ephemeral(Ephemeral::answering($query, replaceMessage: true)));

$target = EphemeralMessage::of($sent, $user);   // Telegram не возвращает получателя — укажите его
$bot->editText($target, 'Обновлено');           // editCaption, editMedia, editKeyboard — так же
$bot->delete($target);
```

Эфемерными бывают текст, медиа (кроме альбомов), стикер, геопозиция, место, контакт и rich-сообщение; для опроса, кубика, счёта, игры, чек-листа, альбома, пересылки и копирования опция отклоняется исключением. `$bot->reply()` на полученное эфемерное сообщение сам делает ответ эфемерным для автора — иначе Telegram его не примет.

## Виджеты

HTML-виджет внутри сообщения: свой код, данные и запросы к боту. Сейчас Telegram разрешает виджеты не всем ботам (иначе — `INPUT_MEDIA_WIDGET_NOT_ALLOWED`), в продакшене — только в личных чатах, и такие сообщения всегда защищены от пересылки.

```php
use EugeneErg\TelegramBotApiClient\Domain\Widget\{WidgetMessage, SharedWidgetMessage};

$sent = $bot->send(new WidgetMessage($html, height: 200, publicData: '{"votes":0}', allowQueries: true, shared: true), $user);
$widgetId = $sent->content->widget->id;                // WidgetContent; id есть у общего (shared) виджета

$bot->send(new SharedWidgetMessage($widgetId, chatData: '{"seat":5}'), $otherUser);
$bot->editSharedWidgetData($widgetId, '{"votes":1}');  // для всех сообщений сразу, не чаще раза в секунду
$bot->editWidgetData($sent, chatData: '{"seat":6}');   // null — не менять, '' — удалить

// запросы от виджета: WidgetQueryReceived / SharedWidgetQueryReceived, ответ — в течение 15 секунд
$bot->answerWidgetQuery($event->query, '{"ok":true}');
```

Ограничения Telegram проверяются при создании: HTML — до 32768 байт и до 4096 байт после сжатия zlib, данные — до 1024 байт. Запрос несёт `DataQuery` (с карточкой TON-кошелька, если пользователь её приложил), `SignedDataQuery` (данные, подписанные кошельком — проверьте подпись) или `SentTransactionQuery`. Виджеты и rich-сообщения можно отдавать и как inline-результаты (без загрузки новых файлов).

## Живые фото

Короткое видео (до 10 секунд и 10 МБ) вместе со статичным кадром:

```php
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\{LivePhotoMessage, PaidLivePhoto};

$bot->send(new LivePhotoMessage(LocalFile::fromPath('/tmp/live.mp4'), LocalFile::fromPath('/tmp/still.jpg'), 'Подпись'), $chat);
```

`LivePhotoMessage` годится везде, где фото и видео: в альбомах, в `editMedia()`, в медиа опроса и вариантов ответа; в платном контенте — `PaidLivePhoto`. Полученное приходит как `LivePhoto` (`$content->livePhoto`: видео, размеры, длительность и кадр `photo`).

## Реакции, правка медиа, живая геопозиция, пачки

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

## Текст и команды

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

## Игры

```php
$bot->send(new GameMessage('snake'), $chatId);           // игра из @BotFather; кнопка «Играть» добавится сама
$bot->setGameScore($gameMessage, $user, 120);            // таблица рекордов обновится в сообщении
$top = $bot->gameHighScores($gameMessage, $user);
```

Нажатие кнопки игры — `CallbackQuery` с `GameRequest` в `payload`; ответьте `answerCallback($query, url: $gameUrl)`.

## Чек-листы

Чек-листы (только от имени бизнес-аккаунта) — `new ChecklistMessage('Покупки', [new ChecklistItem(1, 'Хлеб')])` с `SendOptions::forBusinessConnection()`, правка — `$bot->editChecklist($message, ...)`; отметки и новые задачи — служебные события `ChecklistTasksDone` и `ChecklistTasksAdded`.

## Платный контент

Платный контент — `new PaidMediaMessage(50, [new PaidPhoto($file), new PaidVideo($video)], 'Подпись', payload: 'post-1')`; полученный — контент `PaidMedia` (до покупки — `PaidMediaPreview`), покупка — событие `PaidMediaPurchased`.
