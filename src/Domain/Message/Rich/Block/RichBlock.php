<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

/**
 * A block of a rich message: a paragraph, heading, list, table, media…
 *
 * @phpstan-sealed AnchorBlock|ButtonRow|Details|Divider|Footer|Gallery|Heading|ListBlock|MapBlock|MathBlock|MediaBlock|MediaEmbed|Paragraph|Preformatted|PullQuote|Quotation|Table|Thinking|UnsupportedBlock
 */
interface RichBlock {}
