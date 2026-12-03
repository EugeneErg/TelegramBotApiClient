<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Widget;

use EugeneErg\TelegramBotApiClient\Domain\Shared\StringIdentifier;

/**
 * Identifier of a shared widget: send it again with SharedWidgetMessage, update its public data for everyone.
 */
final readonly class WidgetId extends StringIdentifier {}
