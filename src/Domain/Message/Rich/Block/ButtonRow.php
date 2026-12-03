<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichButton;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;

/**
 * Buttons shown in one row.
 */
final readonly class ButtonRow implements RichBlock
{
    /** @var list<RichButton> */
    public array $buttons;

    /**
     * @param array<mixed> $buttons
     */
    public function __construct(array $buttons, public ?HorizontalAlignment $align = null)
    {
        Elements::check($buttons, 'Rich message buttons', RichButton::class);
        /** @var list<RichButton> $buttons */
        $buttons = array_values($buttons);
        $this->buttons = $buttons;
    }
}
