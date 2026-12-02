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
