<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

/**
 * What happened. Dispatched to listeners by its class (PSR-14).
 *
 * @phpstan-sealed BotMembershipChanged|BusinessConnectionChanged|BusinessMessagesDeleted|CallbackQueryReceived|ChatBoostRemoved|ChatBoosted|GuestMessageReceived|InlineQueryReceived|InlineResultChosen|JoinRequestReceived|ManagedBotChanged|MembershipChanged|MessageEvent|MessageGenerationStopped|PaidMediaPurchased|PollAnswered|PollUpdated|PreCheckoutQueryReceived|ReactionChanged|ReactionCountsChanged|SharedWidgetQueryReceived|ShippingQueryReceived|SubscriptionChanged|UnsupportedUpdate|WidgetQueryReceived
 */
interface UpdateEvent {}
