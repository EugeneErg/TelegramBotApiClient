[← Оглавление](../../README.md#документация)

# Настройка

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
