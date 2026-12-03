<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application;

use EugeneErg\TelegramBotApiClient\Application\Port\MessageGateway;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ReplyMarkup;
use EugeneErg\TelegramBotApiClient\Domain\Message\Draft\DraftId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Draft\GenerationStop;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageThreadId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\OutgoingContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\SendOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMessage;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use InvalidArgumentException;
use LogicException;

/**
 * A message being generated, shown to the user as an animated draft in a private chat.
 *
 *     $stream = $bot->draft($user, canStop: true);
 *     $stream->thinking();
 *     foreach ($chunks as $chunk) { $text .= $chunk; $stream->show($text); }
 *     $stream->finish($text);
 *
 * A draft is a 30-second preview, not a message: finish() sends the real message,
 * after which the stream cannot be used.
 */
final class DraftStream
{
    private bool $finished = false;

    /**
     * @internal created by Bot::draft()
     */
    public function __construct(
        private readonly MessageGateway $messages,
        private readonly ChatId $chat,
        private readonly DraftId $id,
        private readonly ?MessageThreadId $threadId,
        private readonly bool $canStop,
        private readonly bool $keepOnStop,
    ) {}

    public function id(): DraftId
    {
        return $this->id;
    }

    /**
     * Whether a stop request from the user belongs to this stream.
     */
    public function isStoppedBy(GenerationStop $stop): bool
    {
        return $stop->draftId->equals($this->id) && $stop->chat->id->equals($this->chat);
    }

    /**
     * Shows a "Thinking..." placeholder.
     *
     * @throws TelegramExceptionInterface
     */
    public function thinking(): void
    {
        $this->stream(null);
    }

    /**
     * Shows the text generated so far; pass the whole text each time, not the increment.
     * A rich draft may embed only files already on Telegram's servers (FileId).
     *
     * @throws TelegramExceptionInterface
     */
    public function show(MessageText|RichMessage|string $text): void
    {
        if (!$text instanceof RichMessage) {
            $this->stream(MessageText::of($text));

            return;
        }

        foreach ($text->media as $media) {
            if (!$media->isStoredOnTelegram()) {
                throw new InvalidArgumentException(sprintf('Rich media "%s" of a draft must refer to files already on Telegram by FileId: drafts cannot upload files or fetch URLs.', $media->id));
            }
        }

        $this->assertOpen();
        $this->messages->sendRichDraft($this->chat, $this->id, $text, $this->threadId, $this->canStop, $this->keepOnStop);
    }

    /**
     * Sends the final message to the chat (and the draft's thread) and closes the stream.
     *
     * @throws TelegramExceptionInterface
     */
    public function finish(
        OutgoingContent|MessageText|string $content,
        ?ReplyMarkup $markup = null,
        SendOptions $options = new SendOptions(),
    ): Message {
        $this->assertOpen();

        if ($options->threadId !== null && $this->threadId !== null && !$options->threadId->equals($this->threadId)) {
            throw new InvalidArgumentException('The final message must go to the thread the draft was streamed to.');
        }

        $this->finished = true;

        return $this->messages->send(
            $content instanceof OutgoingContent ? $content : new TextMessage($content),
            $this->chat,
            $markup,
            $options->threadId === null ? $options->withThreadId($this->threadId) : $options,
        );
    }

    private function stream(?MessageText $text): void
    {
        $this->assertOpen();
        $this->messages->sendDraft($this->chat, $this->id, $text, $this->threadId, $this->canStop, $this->keepOnStop);
    }

    private function assertOpen(): void
    {
        if ($this->finished) {
            throw new LogicException('The draft stream is finished; start a new one with Bot::draft().');
        }
    }
}
