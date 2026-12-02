<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Gift;

/**
 * Gifts of chats and business accounts by whether they are shown on the profile.
 */
enum SavedFilter
{
    case All;
    case SavedOnly;
    case UnsavedOnly;
}
