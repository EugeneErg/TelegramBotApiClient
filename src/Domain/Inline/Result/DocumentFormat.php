<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline\Result;

/**
 * Files Telegram can send by URL as a document in inline mode.
 */
enum DocumentFormat: string
{
    case Pdf = 'application/pdf';
    case Zip = 'application/zip';
}
