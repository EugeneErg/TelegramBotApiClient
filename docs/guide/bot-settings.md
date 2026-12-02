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
