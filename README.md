# Telegram Bot API Client

A typed PHP client for the Telegram Bot API with a domain model: the rules of the API live in the types, not in the docs.

**Documentation:** https://eugeneerg.github.io/docs/telegram/ covers messages, updates, chats, payments, inline mode, errors and the model.

```php
$bot = Telegram::create($token)->bot();

$bot->send(
    new PhotoMessage(LocalFile::fromPath('/tmp/cat.jpg'), MessageText::html('<b>Cat</b>'), spoiler: true),
    to: 42,
    markup: InlineKeyboard::singleButton(new CallbackButton('More', 'more')),
);
```

- **Invariants in the types.** A button does exactly one thing; pay and game buttons can only come first; callback data is 1–64 bytes; a video note cannot be sent by URL (`FileId|LocalFile`); an album has 2–10 items and audio goes only with audio; text is either markup or entities, never both.
- **A message is an envelope plus content.** `$message->content instanceof Text` guarantees text; every service event is a class of its own.
- **The whole Bot API.** All 194 methods and every field of Bot API 10.5. A coverage registry lists every field with its status, a test fails the build when Telegram adds one, and a daily workflow opens a pull request for each new API version.
- **Nothing is lost.** Whatever the model does not know yet arrives as `UnsupportedContent` or `UnsupportedUpdate` with its raw data.
- **Short, but never ambiguous.** A primitive is accepted only where it has one meaning: an `int` recipient is a chat id, a string in a text is plain text, a string in a button is a URL or callback data. A username, a file, markup or a duration needs its value object.
- **PSR:** HTTP on PSR-18/17/7 (any client; a built-in cURL one by default), PSR-3 logging, updates as PSR-14 events.
- **No hidden waiting:** nothing is retried unless you ask. With `maxAttempts` the client repeats only what is safe (a 429 after `retry_after`, 5xx and network errors for reading methods), so nothing is sent twice; `RequestNotSentException` tells you when your own retry is safe. The token never reaches logs or exceptions.
- PHP 8.2+, PHPStan at max with strict rules, PHP CS Fixer, about 500 tests including end-to-end ones with real cURL and live ones against Telegram.

## Install

```bash
composer require eugeneerg/telegram-bot-api-client nyholm/psr7
```

`nyholm/psr7` makes the requests. Leave it out if your project has another PSR-17 implementation, that of Guzzle or Laminas for example. Composer also offers to allow the plugin `php-http/discovery`: with it a missing implementation is installed by itself.

Needs `ext-json` and `ext-mbstring`. The built-in HTTP client needs `ext-curl`; otherwise any PSR-18 client works (Guzzle, Symfony HttpClient), found by `php-http/discovery`.

## A first bot

```php
use EugeneErg\TelegramBotApiClient\Telegram;
use EugeneErg\TelegramBotApiClient\Application\Update\UpdateDispatcher;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Update\{MessageReceived, Update};
use EugeneErg\TelegramBotApiClient\Infrastructure\Event\{EventDispatcher, ListenerProvider};

$telegram = Telegram::create(getenv('TELEGRAM_BOT_TOKEN'));
$bot = $telegram->bot();

$listeners = (new ListenerProvider())->listen(MessageReceived::class, function (MessageReceived $event) use ($bot): void {
    if ($event->message->isCommand('start')) {
        $bot->reply($event->message, TextMessage::plain('Hi!'));
    }
});

(new UpdateDispatcher(new EventDispatcher($listeners)))->dispatchAll(
    $telegram->longPolling()->listen(),
    fn(Throwable $error, Update $update) => error_log("Update {$update->id->value}: {$error->getMessage()}"),
);
```

A complete example with commands, inline buttons, files and error handling is [`examples/bot.php`](examples/bot.php).

## Documentation

- [Guide](https://eugeneerg.github.io/docs/telegram/getting-started): messages, updates, chats and users, inline mode, payments, business accounts, bot settings, stickers
- [Errors and retries](https://eugeneerg.github.io/docs/telegram/errors)
- [Model, architecture, public API](https://eugeneerg.github.io/docs/telegram/model)
- [Design decisions and rejected alternatives](docs/decisions.md)
- [Changelog](CHANGELOG.md)

## Versioning and compatibility

The project follows [semantic versioning](https://semver.org/): a minor or patch release never breaks code that uses the public API.

- **Public:** `Telegram`, everything in `Domain` and `Application` that is not marked `@internal`, the exceptions in `Exception`, `Infrastructure\Event`, `CurlHttpClient`, `WebhookReplyEncoder`, `SystemSleeper` and the `Testing` kit.
- **Internal** (`@internal`, PHPStan and IDEs warn): the ports in `Application\Port`, the constructors of the application classes (`Telegram` creates them), and Gateway, Mapping and Serialization. They may change in any release.
- **`Infrastructure\Raw`** mirrors the Bot API one to one and changes when Telegram changes it, in minor releases.
- **New Bot API versions** arrive in minor releases: new methods, new optional parameters at the end, new classes. Variants from a newer API than the library knows arrive as `Unknown*`, `UnsupportedContent` or `UnsupportedUpdate`, so an update from Telegram never breaks a running bot.

Every pull request is compared with the branch it goes into by [Roave BackwardCompatibilityCheck](https://github.com/Roave/BackwardCompatibilityCheck); a break fails the build unless the pull request is labelled `breaking-change`, which means the next release is a major one, with an upgrade section in the [changelog](CHANGELOG.md).

## Development

```bash
composer check      # php-cs-fixer + phpstan (level max, strict rules) + phpunit
composer generate   # regenerate the Raw layer from tools/spec/api.json
php tools/generate.php --update && composer cs-fix   # update the Bot API specification
php tools/coverage-report.php   # what the coverage registry is missing against the specification
```

Every day the `Bot API updates` workflow downloads the latest specification. If it changed, the workflow opens a pull request with the regenerated Raw layer and a list of new methods and fields. CI does not start on such a pull request by itself: close and reopen it.

Tests against the real Telegram live in `tests/Live` and are not part of `composer check`. They need a test bot and a chat where it can write (for example, a private chat after `/start`):

```bash
TELEGRAM_BOT_TOKEN=… TELEGRAM_TEST_CHAT_ID=… composer test-live
```

Without the variables the tests are skipped. The optional `TELEGRAM_TEST_GROUP_ID`, the id or `@username` of a group where the bot is an administrator, enables the ephemeral message tests. On GitHub they come from the repository secrets and run in the `Live Telegram` workflow: by hand, after a merge to master and once a week. The tests delete the messages they send and restore the bot settings they change.

## License

[MIT](LICENSE).
