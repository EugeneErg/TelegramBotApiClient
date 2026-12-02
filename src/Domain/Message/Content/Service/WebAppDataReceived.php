<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

/**
 * A Web App opened by a reply keyboard button sent data with Telegram.WebApp.sendData().
 */
final readonly class WebAppDataReceived implements ServiceEvent
{
    /**
     * @param string $data arbitrary data; anyone can forge it, so treat it as user input
     * @param string $buttonText the button that opened the Web App
     */
    public function __construct(
        public string $data,
        public string $buttonText,
    ) {}
}
