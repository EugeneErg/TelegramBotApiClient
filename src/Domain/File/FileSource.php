<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

/**
 * Where Telegram takes a file to send from: a file already stored on Telegram servers ({@see FileId}),
 * a URL Telegram downloads itself ({@see RemoteFile}), or contents uploaded by the bot ({@see LocalFile}).
 *
 * @phpstan-sealed FileId|LocalFile|RemoteFile
 */
interface FileSource {}
