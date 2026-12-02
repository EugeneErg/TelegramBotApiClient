<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\File\AnimationFile;
use EugeneErg\TelegramBotApiClient\Domain\File\PhotoSizes;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;

/**
 * A game; set up games in @BotFather.
 */
final readonly class Game implements MessageContent
{
    /**
     * @param ?FormattedText $text shown with the game, e.g. the high score table updated by Bot::setGameScore()
     */
    public function __construct(
        public string $title,
        public string $description,
        public PhotoSizes $photo,
        public ?FormattedText $text = null,
        public ?AnimationFile $animation = null,
    ) {}
}
