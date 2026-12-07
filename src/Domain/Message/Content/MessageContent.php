<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service\ServiceEvent;

/**
 * What a message carries: exactly one kind of content or a service event.
 *
 * @phpstan-sealed Animation|Audio|Checklist|Contact|Dice|Document|ForwardedStory|Game|Giveaway|GiveawayWinners|InvoiceContent|LivePhoto|Location|PaidMedia|Photo|PollContent|RichContent|ServiceEvent|Sticker|Text|UnsupportedContent|Venue|Video|VideoNote|Voice|WidgetContent
 */
interface MessageContent {}
