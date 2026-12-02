<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline;

use EugeneErg\TelegramBotApiClient\Domain\Shared\StringIdentifier;

/**
 * Identifies a Web App session (query_id from Telegram.WebApp.initData); answer it with Bot::answerWebAppQuery().
 */
final readonly class WebAppQueryId extends StringIdentifier {}
