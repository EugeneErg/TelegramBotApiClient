<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Bot;

/**
 * The button next to the message field in a private chat with the bot:
 * {@see CommandsMenuButton}, {@see WebAppMenuButton} or {@see DefaultMenuButton}.
 *
 * @phpstan-sealed CommandsMenuButton|DefaultMenuButton|WebAppMenuButton
 */
interface MenuButton {}
