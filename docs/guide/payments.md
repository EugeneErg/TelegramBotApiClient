[← Оглавление](../../README.md#документация)

# Платежи, звёзды и подарки

Суммы — `Money` из `moneyphp/money` (Telegram передаёт суммы в минимальных единицах валюты — ровно то, что хранит `Money`). Звёзды — `Stars::amount(250)`.

```php
use EugeneErg\TelegramBotApiClient\Domain\Payment\{StarsInvoice, ProviderInvoice, LabeledPrice, ShippingOption};
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\InvoiceMessage;
use Money\Money;

// Цифровые товары за Telegram Stars
$bot->send(new InvoiceMessage(StarsInvoice::create('Premium', 'Месяц премиума', 'premium-42', 250)), 42);
$link = $bot->createSubscriptionLink(StarsInvoice::create('Клуб', 'Подписка', 'club-42', 100));

// Оплата через провайдера
$invoice = ProviderInvoice::create($providerToken, 'Футболка', 'Чёрная, M', 'order-42', new LabeledPrice('Футболка', Money::EUR(1990)))
    ->requestShippingAddress(flexiblePrice: true)
    ->withTips(Money::EUR(500), Money::EUR(100), Money::EUR(200));
$bot->send(new InvoiceMessage($invoice), 42);

// Ответы
$listeners
    ->listen(ShippingQueryReceived::class, fn($e) => $bot->answerShippingQuery($e->query, new ShippingOption('express', 'Курьер', new LabeledPrice('Доставка', Money::EUR(500)))))
    ->listen(PreCheckoutQueryReceived::class, fn($e) => $inStock ? $bot->approveCheckout($e->query) : $bot->rejectCheckout($e->query, 'Закончились'));
```

- `StarsInvoice` и `ProviderInvoice` — разные типы: у счёта в звёздах нет запроса контактов, доставки, чаевых и гибкой цены, потому что Telegram их для звёзд игнорирует.
- Пересланная копия `InvoiceMessage` сохраняет кнопку оплаты. Чтобы вместо неё была ссылка на бота и каждый получал свой счёт, — `new DeepLinkedInvoiceMessage($invoice, 'shirt-42')`; такой счёт отправляется только в чат, не через inline-режим.
- Ответ на запрос — пара методов `answer…/reject…`, `approve…/reject…`: отказать без причины или согласиться без вариантов доставки нельзя.
- Оплата — служебное событие `PaymentSucceeded` в сообщении; рекуррентная подписка — `$payment->subscription`. Возврат звёзд — `$bot->refundStarPayment($user, $payment)`.

## Звёзды бота

Звёзды бота — `$bot->stars()`: `balance()`, `transactions()` (с партнёром-источником или получателем: `UserPartner`, `ChatPartner`, `FragmentPartner`…), `cancelSubscription()` / `allowSubscriptionRenewal()` для подписок пользователей.

## Подарки

```php
$gifts = $bot->gifts();
$cake = $gifts->available()[0];
$gifts->send($user, $cake, 'С днём рождения!', payForUpgrade: true);
$gifts->giftPremium($user, PremiumPeriod::ThreeMonths);       // цена фиксирована: 1000 звёзд
$page = $gifts->ofChat($channel, new GiftQuery(unique: false, sortByPrice: true));
```
