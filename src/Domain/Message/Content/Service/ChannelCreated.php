<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

/**
 * The channel has been created. Bots never receive it, but it may appear in reply_to_message of a channel post.
 */
final readonly class ChannelCreated implements ServiceEvent {}
