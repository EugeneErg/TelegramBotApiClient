<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * The user allowed the bot to write to them.
 */
final readonly class WriteAccessAllowed implements ServiceEvent
{
    /**
     * @param bool $fromRequest in reply to Telegram.WebApp.requestWriteAccess()
     * @param ?string $webAppName by launching this Web App from a link
     * @param bool $fromAttachmentMenu by adding the bot to the attachment or side menu
     * @param ?User $inviter by being added to a group or channel by this user
     */
    public function __construct(
        public bool $fromRequest = false,
        public ?string $webAppName = null,
        public bool $fromAttachmentMenu = false,
        public ?User $inviter = null,
    ) {}
}
