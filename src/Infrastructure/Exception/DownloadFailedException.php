<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Exception;

/**
 * A file could not be read: the local file is missing or the file server answered with an error status.
 */
final class DownloadFailedException extends TransportException {}
