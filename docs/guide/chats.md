[← Оглавление](../../README.md#документация)

# Чаты и пользователи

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

## Пользователи и бусты

```php
$photos = $bot->user($message->from)->profilePhotos(limit: 1);
$boosts = $bot->user($userId)->boostsIn($channel);          // бусты пользователя в чате
$bot->user($userId)->setEmojiStatus($emojiId, until: new DateTimeImmutable('+1 day'));
$bot->user($userId)->verify('Сотрудник');                   // для ботов-организаций; чат — $bot->chat($id)->verify()
```

События `ChatBoosted` и `ChatBoostRemoved` — с источником буста: `PremiumBoost`, `GiftCodeBoost`, `GiveawayBoost`.

## Личные сообщения канала и предложенные посты

В чате личных сообщений канала каждый пользователь — отдельная тема `DirectMessagesTopic` (`$message->directMessagesTopic`); `$bot->reply()` отвечает в неё сам, иначе — `SendOptions::inDirectMessagesTopic()`.

```php
use EugeneErg\TelegramBotApiClient\Domain\Message\SuggestedPost\SuggestedPost;
use EugeneErg\TelegramBotApiClient\Domain\Payment\{Stars, Ton};

// бот предлагает пост каналу: 50 звёзд, публикация в заданное время
$bot->send(TextMessage::plain('Текст поста'), $directMessagesChat, options: (new SendOptions())
    ->inDirectMessagesTopic($topic)
    ->suggestingPost(new SuggestedPost(Stars::amount(50), new DateTimeImmutable('+1 day'))));

// модерация предложенного поста (нужны права «публикация» / «управление личными сообщениями»)
if ($message->suggestedPost?->state === SuggestedPostState::Pending) {
    $bot->approveSuggestedPost($message, new DateTimeImmutable('+2 hours'));
    // или $bot->declineSuggestedPost($message, 'Не по теме');
}
```

Цена — 5–100000 звёзд (`Stars::amount()`) или 0.01–10000 TON (`Ton::nanotons()`); другие валюты и суммы вне пределов отклоняются при создании `SuggestedPost`. Ход сделки приходит служебными событиями `SuggestedPostApproved`, `SuggestedPostApprovalFailed`, `SuggestedPostDeclined`, `SuggestedPostPaid` (звёзды — `StarBalance`, TON — `Money`), `SuggestedPostRefunded`. Предлагать нельзя опросы, игры, чек-листы, альбомы и пачки сообщений; тему личных сообщений не поддерживают опросы, игры и чек-листы — такие опции отклоняются исключением.

## Заявки на вступление, назначенные боту

Если боту поручено обрабатывать заявки, у `JoinRequest` есть `$query`, и ответить нужно в течение 10 секунд — решением или Mini App, после которой решение принимается отдельно:

```php
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\JoinRequestDecision;

$request = $event->request;                       // JoinRequestReceived
if ($request->query !== null) {
    $bot->showJoinRequestWebApp($request, 'https://example.com/captcha');
    // … позже, по результату проверки:
    $bot->decideJoinRequest($request, JoinRequestDecision::Approve);   // Decline, Queue — оставить админам
}
```

Обычная заявка без `$query` обрабатывается как раньше — `$bot->chat($chat)->approveJoinRequest($user)`; передать её в `decideJoinRequest()` нельзя, исключение подскажет нужный метод.

## Прочее о пользователях

```php
$posts = $bot->user($user)->personalChatMessages(10);      // последние сообщения личного канала из профиля, 1-20
$backdrops = $bot->shareThemeBackdrops();                  // фоны для темы экрана «поделиться ссылкой»

// Telegram Passport: что исправить пользователю (до исправления он не сможет отправить данные снова)
use EugeneErg\TelegramBotApiClient\Domain\Passport\{DataFieldError, FrontSideError, PassportElementType};
$bot->user($user)->setPassportErrors([
    new DataFieldError(PassportElementType::Passport, 'expiry_date', $dataHash, 'Срок действия истёк'),
    new FrontSideError(PassportElementType::DriverLicense, $fileHash, 'Фото размыто'),
]);
```

Каждый вид ошибки Passport принимает только те разделы, которые для него разрешает Telegram (например, оборотная сторона — только у прав и ID-карты); остальное отклоняется при создании.

