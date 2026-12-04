<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

/**
 * Content an inline result can send: a text, location, venue, contact, invoice, rich or widget message.
 *
 * @phpstan-sealed ContactMessage|InvoiceMessage|LocationMessage|TextMessage|VenueMessage|\EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMessage|\EugeneErg\TelegramBotApiClient\Domain\Widget\SharedWidgetMessage|\EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetMessage
 */
interface InlineMessageContent {}
