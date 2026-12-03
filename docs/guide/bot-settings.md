[← Оглавление](../../README.md#документация)

# Настройки бота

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

## Управляемые боты

Если в @BotFather включено управление другими ботами, бот может попросить пользователя создать бота и затем управлять им:

```php
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\{ReplyKeyboard, RequestManagedBotButton};
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service\ManagedBotCreated;

$bot->send(TextMessage::plain('Создайте помощника'), $user,
    new ReplyKeyboard([[new RequestManagedBotButton('Создать бота', requestId: 1, suggestedUsername: 'shop_helper_bot')]]));

// пришло ManagedBotCreated (сообщение) или ManagedBotChanged (update: создание, смена токена или владельца)
$managed = $bot->managedBot($created->bot);
$helper = Telegram::create($managed->token());    // токен — BotToken, сразу годится для клиента
$managed->restrictAccess([$user, 123456]);        // владелец + до 10 пользователей; openAccess() — для всех
$managed->replaceToken();                         // отозвать текущий токен
```

Кнопки запроса пользователей, чата и управляемого бота можно сохранить для Mini App: `$bot->user($user)->prepareKeyboardButton($button)` вернёт `PreparedKeyboardButtonId`.

