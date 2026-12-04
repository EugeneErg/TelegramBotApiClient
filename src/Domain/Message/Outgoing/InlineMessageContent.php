<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMessage;
use EugeneErg\TelegramBotApiClient\Domain\Widget\SharedWidgetMessage;
use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetMessage;

/**
 * Content an inline result can send: a text, location, venue, contact, invoice, rich or widget message.
 *
 * @phpstan-sealed ContactMessage|InvoiceMessage|LocationMessage|TextMessage|VenueMessage|RichMessage|SharedWidgetMessage|WidgetMessage
 */
interface InlineMessageContent {}
