<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMessage;
use EugeneErg\TelegramBotApiClient\Domain\Widget\SharedWidgetMessage;
use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetMessage;

/**
 * Content of a message to send; mirrors the received {@see \EugeneErg\TelegramBotApiClient\Domain\Message\Content\MessageContent}.
 *
 * @phpstan-sealed AnimationMessage|AudioMessage|ChecklistMessage|ContactMessage|DeepLinkedInvoiceMessage|DiceMessage|DocumentMessage|GameMessage|InvoiceMessage|LivePhotoMessage|LocationMessage|PaidMediaMessage|PhotoMessage|PollMessage|StickerMessage|TextMessage|VenueMessage|VideoMessage|VideoNoteMessage|VoiceMessage|RichMessage|SharedWidgetMessage|WidgetMessage
 */
interface OutgoingContent {}
