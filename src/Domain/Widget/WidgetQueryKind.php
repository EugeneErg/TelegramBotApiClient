<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Widget;

/**
 * What a widget query carries: plain data, data signed by the user's TON wallet, or a sent transaction.
 *
 * @phpstan-sealed DataQuery|SentTransactionQuery|SignedDataQuery|UnsupportedWidgetQueryKind
 */
interface WidgetQueryKind {}
