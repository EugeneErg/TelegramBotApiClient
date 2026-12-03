<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\RichText;

/**
 * A quotation with centred text.
 */
final readonly class PullQuote implements RichBlock
{
    public function __construct(public RichText $text, public ?RichText $credit = null) {}
}
