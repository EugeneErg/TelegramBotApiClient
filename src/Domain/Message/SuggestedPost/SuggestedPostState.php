<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\SuggestedPost;

enum SuggestedPostState: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Declined = 'declined';
}
