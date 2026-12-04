<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Application\Exception\FileDownloadException;
use EugeneErg\TelegramBotApiClient\Application\Port\BotGateway;
use EugeneErg\TelegramBotApiClient\Application\Port\BotSettingsGateway;
use EugeneErg\TelegramBotApiClient\Application\Port\BusinessGateway;
use EugeneErg\TelegramBotApiClient\Application\Port\CallbackGateway;
use EugeneErg\TelegramBotApiClient\Application\Port\ChatGateway;
use EugeneErg\TelegramBotApiClient\Application\Port\FileGateway;
use EugeneErg\TelegramBotApiClient\Application\Port\ForumGateway;
use EugeneErg\TelegramBotApiClient\Application\Port\GameGateway;
use EugeneErg\TelegramBotApiClient\Application\Port\GiftGateway;
use EugeneErg\TelegramBotApiClient\Application\Port\InlineGateway;
use EugeneErg\TelegramBotApiClient\Application\Port\ManagedBotGateway;
use EugeneErg\TelegramBotApiClient\Application\Port\MemberGateway;
use EugeneErg\TelegramBotApiClient\Application\Port\MessageGateway;
use EugeneErg\TelegramBotApiClient\Application\Port\PaymentGateway;
use EugeneErg\TelegramBotApiClient\Application\Port\StarGateway;
use EugeneErg\TelegramBotApiClient\Application\Port\StickerGateway;
use EugeneErg\TelegramBotApiClient\Application\Port\UserGateway;
use EugeneErg\TelegramBotApiClient\Application\Port\WebhookGateway;
use EugeneErg\TelegramBotApiClient\Application\Port\WidgetGateway;
use EugeneErg\TelegramBotApiClient\Domain\Business\BusinessConnection;
use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackQuery;
use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatAction;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\JoinRequest;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\JoinRequestDecision;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\JoinRequestQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\PrivateChat;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ShareTheme\ShareThemeBackdrop;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerFile;
use EugeneErg\TelegramBotApiClient\Domain\File\StoredFile;
use EugeneErg\TelegramBotApiClient\Domain\File\TelegramFile;
use EugeneErg\TelegramBotApiClient\Domain\Game\GameHighScore;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineAnswer;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineQuery;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\PreparedInlineMessage;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Result\InlineResult;
use EugeneErg\TelegramBotApiClient\Domain\Inline\WebAppQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ReplyMarkup;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Draft\DraftId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Ephemeral\Ephemeral;
use EugeneErg\TelegramBotApiClient\Domain\Message\Ephemeral\EphemeralMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\GuestQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\LinkPreviewOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageThreadId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\Album;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\AnimationMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\AudioMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ChecklistMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\DocumentMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\LiveLocationUpdate;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\LivePhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\OutgoingContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ReplyTo;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\SendOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VideoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Reaction\EmojiReaction;
use EugeneErg\TelegramBotApiClient\Domain\Message\Reaction\PaidReaction;
use EugeneErg\TelegramBotApiClient\Domain\Message\Reaction\Reaction;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMessage;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Invoice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\PreCheckoutQuery;
use EugeneErg\TelegramBotApiClient\Domain\Payment\PreCheckoutQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ShippingOption;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ShippingQuery;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ShippingQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarsInvoice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\SuccessfulPayment;
use EugeneErg\TelegramBotApiClient\Domain\Payment\TelegramPaymentChargeId;
use EugeneErg\TelegramBotApiClient\Domain\Poll\Poll;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSettings;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookStatus;
use EugeneErg\TelegramBotApiClient\Domain\User\BotProfile;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetData;
use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetId;
use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetQuery;
use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetQueryId;
use InvalidArgumentException;

/**
 * The bot: what it can do, expressed in the domain model.
 *
 * Methods that address an existing message accept the received {@see Message} itself;
 * then the business connection and the forum topic of that message are used automatically.
 *
 * Where a parameter has exactly one possible meaning, a primitive is accepted too:
 * an int recipient is a chat id, a string text is plain text. Anything that could be read
 * in several ways (a username, a file id or URL, markup) needs an explicit value object.
 */
final readonly class Bot
{
    /**
     * @internal created by Telegram; use Telegram::bot() and the methods that return this object
     */
    public function __construct(
        private BotGateway $bots,
        private MessageGateway $messages,
        private CallbackGateway $callbacks,
        private FileGateway $files,
        private WebhookGateway $webhooks,
        private PaymentGateway $payments,
        private InlineGateway $inline,
        private ChatGateway $chats,
        private MemberGateway $members,
        private BotSettingsGateway $settings,
        private ForumGateway $forum,
        private BusinessGateway $business,
        private StickerGateway $stickers,
        private GameGateway $games,
        private GiftGateway $gifts,
        private StarGateway $stars,
        private UserGateway $users,
        private WidgetGateway $widgets,
        private ManagedBotGateway $managedBots,
    ) {}

    /**
     * How the bot presents itself: commands, name, descriptions, menu button, photo, @BotFather settings.
     */
    public function settings(): BotSettings
    {
        return new BotSettings($this->settings);
    }

    /**
     * Logs the bot out of the cloud Bot API server, before moving it to a local one.
     * The bot cannot log in again for 10 minutes.
     *
     * @throws TelegramExceptionInterface
     */
    public function logOut(): void
    {
        $this->bots->logOut();
    }

    /**
     * Closes the bot instance before moving it from one local server to another.
     * Delete the webhook first; the method cannot be called for 10 minutes after the bot is launched.
     *
     * @throws TelegramExceptionInterface
     */
    public function closeInstance(): void
    {
        $this->bots->close();
    }

    /**
     * Administration of a chat: members, bans, permissions, settings, invite links.
     * E.g. $bot->chat($message->chat)->ban($message->from).
     */
    public function chat(Chat|ChatReference|int $chat): ChatActions
    {
        return new ChatActions($chat instanceof Chat ? $chat->id : self::chatReference($chat), $this->chats, $this->members, $this->forum, $this->users);
    }

    /**
     * Records a score; the game message shows the high score table unless $editMessage is false.
     *
     * @param int $score non-negative
     * @param bool $force allow the score to decrease, e.g. to fix mistakes or punish cheaters
     *
     * @throws TelegramExceptionInterface
     *
     * @return ($game is InlineMessageId ? null : Message)
     */
    public function setGameScore(ChatMessage|Message|InlineMessageId $game, User|UserId|int $user, int $score, bool $force = false, bool $editMessage = true): ?Message
    {
        if ($score < 0) {
            throw new InvalidArgumentException('Game score must be non-negative.');
        }

        return $this->games->setScore(self::target($game), self::userId($user), $score, $force, $editMessage);
    }

    /**
     * The user's score and those of several neighbors in the high score table.
     *
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<GameHighScore>
     */
    public function gameHighScores(ChatMessage|Message|InlineMessageId $game, User|UserId|int $user): array
    {
        return $this->games->highScores(self::target($game), self::userId($user));
    }

    /**
     * One user: profile photos, boosts, emoji status, verification.
     */
    /**
     * A bot created by a user to be managed by this bot: its token and access settings.
     */
    public function managedBot(User|UserId|int $bot): ManagedBotActions
    {
        return new ManagedBotActions(self::userId($bot), $this->managedBots);
    }

    public function user(User|UserId|int $user): UserActions
    {
        return new UserActions(self::userId($user), $this->users);
    }

    /**
     * The bot's Telegram Stars: balance, transactions, subscriptions of users.
     */
    public function stars(): Stars
    {
        return new Stars($this->stars);
    }

    /**
     * Gifts: the catalog, sending, gifts owned by users and chats.
     */
    public function gifts(): Gifts
    {
        return new Gifts($this->gifts);
    }

    /**
     * Sticker sets: create, edit and read them.
     */
    public function stickers(): StickerSets
    {
        return new StickerSets($this->stickers);
    }

    /**
     * Managing a connected business account; accepts the connection, its id or a message received through it.
     */
    public function business(BusinessConnection|BusinessConnectionId|Message $connection): BusinessActions
    {
        return new BusinessActions(match (true) {
            $connection instanceof BusinessConnection => $connection->id,
            $connection instanceof Message => $connection->businessConnectionId
                ?? throw new InvalidArgumentException('The message was not received through a business connection.'),
            default => $connection,
        }, $this->business);
    }

    /**
     * Stickers that can be used as forum topic icons; pass their custom emoji id to ChatActions::createTopic().
     *
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<StickerFile>
     */
    public function forumTopicIconStickers(): array
    {
        return $this->forum->iconStickers();
    }

    /**
     * @throws TelegramExceptionInterface
     */
    /**
     * Backgrounds available for the theme of the screen for sharing a link to a user or a chat.
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<ShareThemeBackdrop>
     */
    public function shareThemeBackdrops(): array
    {
        return $this->bots->shareThemeBackdrops();
    }

    public function me(): BotProfile
    {
        return $this->bots->me();
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function send(
        OutgoingContent $content,
        ChatReference|int $to,
        ?ReplyMarkup $markup = null,
        SendOptions $options = new SendOptions(),
    ): Message {
        return $this->messages->send($content, self::chatReference($to), $markup, $options);
    }

    /**
     * Replies to a message in its chat and forum topic.
     *
     * @throws TelegramExceptionInterface
     */
    public function reply(
        Message $to,
        OutgoingContent $content,
        ?ReplyMarkup $markup = null,
        SendOptions $options = new SendOptions(),
    ): Message {
        return $this->messages->send($content, $to->chat->id, $markup, $this->replyOptions($to, $options));
    }

    /**
     * @throws TelegramExceptionInterface
     *
     * @return non-empty-list<Message>
     */
    public function sendAlbum(Album $album, ChatReference|int $to, SendOptions $options = new SendOptions()): array
    {
        return $this->messages->sendAlbum($album, self::chatReference($to), $options);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    /**
     * @param ?Duration $videoStartAt where a forwarded video starts playing
     */
    public function forward(ChatMessage|Message $message, ChatReference|int $to, SendOptions $options = new SendOptions(), ?Duration $videoStartAt = null): Message
    {
        return $this->messages->forward(self::address($message), self::chatReference($to), $options, $videoStartAt);
    }

    /**
     * Sends a copy of a message without a link to the original.
     *
     * @param ?MessageText $caption new caption for media; the original one is kept when null
     * @param ?Duration $videoStartAt where a copied video starts playing
     *
     * @throws TelegramExceptionInterface
     */
    public function copy(
        ChatMessage|Message $message,
        ChatReference|int $to,
        MessageText|string|null $caption = null,
        ?ReplyMarkup $markup = null,
        SendOptions $options = new SendOptions(),
        ?Duration $videoStartAt = null,
    ): MessageId {
        return $this->messages->copy(self::address($message), self::chatReference($to), $caption === null ? null : MessageText::of($caption), $markup, $options, $videoStartAt);
    }

    /**
     * @throws TelegramExceptionInterface
     *
     * @return ($target is InlineMessageId|EphemeralMessage ? null : Message)
     */
    public function editText(
        ChatMessage|Message|InlineMessageId|EphemeralMessage $target,
        MessageText|RichMessage|string $text,
        ?InlineKeyboard $keyboard = null,
        ?LinkPreviewOptions $linkPreview = null,
    ): ?Message {
        return $this->messages->editText(self::editTarget($target), $text instanceof RichMessage ? $text : MessageText::of($text), $linkPreview, $keyboard, self::businessConnectionOf($target));
    }

    /**
     * @param ?MessageText $caption null removes the caption
     *
     * @throws TelegramExceptionInterface
     *
     * @return ($target is InlineMessageId|EphemeralMessage ? null : Message)
     */
    public function editCaption(
        ChatMessage|Message|InlineMessageId|EphemeralMessage $target,
        MessageText|string|null $caption,
        ?InlineKeyboard $keyboard = null,
        bool $captionAboveMedia = false,
    ): ?Message {
        return $this->messages->editCaption(self::editTarget($target), $caption === null ? null : MessageText::of($caption), $captionAboveMedia, $keyboard, self::businessConnectionOf($target));
    }

    /**
     * @param ?InlineKeyboard $keyboard null removes the keyboard
     *
     * @throws TelegramExceptionInterface
     *
     * @return ($target is InlineMessageId|EphemeralMessage ? null : Message)
     */
    public function editKeyboard(ChatMessage|Message|InlineMessageId|EphemeralMessage $target, ?InlineKeyboard $keyboard): ?Message
    {
        return $this->messages->editKeyboard(self::editTarget($target), $keyboard, self::businessConnectionOf($target));
    }

    /**
     * Replaces the photo, video, animation, audio or document of a message. An album item can only be replaced
     * by media of the same kind; a document by a document or audio by audio.
     *
     * @throws TelegramExceptionInterface
     *
     * @return ($target is InlineMessageId|EphemeralMessage ? null : Message)
     */
    public function editMedia(
        ChatMessage|Message|InlineMessageId|EphemeralMessage $target,
        PhotoMessage|VideoMessage|LivePhotoMessage|AnimationMessage|AudioMessage|DocumentMessage $media,
        ?InlineKeyboard $keyboard = null,
    ): ?Message {
        return $this->messages->editMedia(self::editTarget($target), $media, $keyboard, self::businessConnectionOf($target));
    }

    /**
     * Replaces the title and tasks of a checklist sent on behalf of a business account.
     *
     * @throws TelegramExceptionInterface
     */
    public function editChecklist(Message $message, ChecklistMessage $checklist, ?InlineKeyboard $keyboard = null): Message
    {
        return $this->messages->editChecklist(
            self::address($message),
            $checklist,
            $keyboard,
            $message->businessConnectionId ?? throw new InvalidArgumentException('Only checklists of business accounts can be edited.'),
        );
    }

    /**
     * Moves a live location sent by the bot.
     *
     * @throws TelegramExceptionInterface
     *
     * @return ($target is InlineMessageId|EphemeralMessage ? null : Message)
     */
    public function updateLiveLocation(ChatMessage|Message|InlineMessageId $target, LiveLocationUpdate|GeoPoint $location, ?InlineKeyboard $keyboard = null): ?Message
    {
        return $this->messages->editLiveLocation(
            self::target($target),
            $location instanceof GeoPoint ? new LiveLocationUpdate($location) : $location,
            $keyboard,
            self::businessConnectionOf($target),
        );
    }

    /**
     * Stops updating a live location before its period ends.
     *
     * @throws TelegramExceptionInterface
     *
     * @return ($target is InlineMessageId|EphemeralMessage ? null : Message)
     */
    public function stopLiveLocation(ChatMessage|Message|InlineMessageId $target, ?InlineKeyboard $keyboard = null): ?Message
    {
        return $this->messages->stopLiveLocation(self::target($target), $keyboard, self::businessConnectionOf($target));
    }

    /**
     * Sets the bot's reaction; bots can set one reaction per message. A string is an emoji.
     *
     * @param bool $big show the reaction with a big animation
     *
     * @throws TelegramExceptionInterface
     */
    public function react(ChatMessage|Message $message, Reaction|string $reaction, bool $big = false): void
    {
        if ($reaction instanceof PaidReaction) {
            throw new InvalidArgumentException('Bots cannot set paid reactions.');
        }

        $this->messages->react(self::address($message), is_string($reaction) ? new EmojiReaction($reaction) : $reaction, $big);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function removeReaction(ChatMessage|Message $message): void
    {
        $this->messages->react(self::address($message), null, false);
    }

    /**
     * Forwards up to 100 messages of one chat at once; albums stay albums. Messages that cannot be found
     * or forwarded are skipped.
     *
     * @param non-empty-list<MessageId|int> $messages
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<MessageId> identifiers of the sent messages
     */
    public function forwardMany(ChatReference|int $from, array $messages, ChatReference|int $to, SendOptions $options = new SendOptions()): array
    {
        return $this->messages->forwardMany(self::chatReference($from), self::messageIds($messages), self::chatReference($to), $options);
    }

    /**
     * Copies up to 100 messages of one chat at once, without a link to the originals; albums stay albums.
     * Messages that cannot be found or copied are skipped.
     *
     * @param non-empty-list<MessageId|int> $messages
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<MessageId> identifiers of the sent messages
     */
    public function copyMany(
        ChatReference|int $from,
        array $messages,
        ChatReference|int $to,
        bool $removeCaptions = false,
        SendOptions $options = new SendOptions(),
    ): array {
        return $this->messages->copyMany(self::chatReference($from), self::messageIds($messages), self::chatReference($to), $removeCaptions, $options);
    }

    /**
     * Closes a poll sent by the bot; returns the final results.
     *
     * @throws TelegramExceptionInterface
     */
    public function stopPoll(ChatMessage|Message $message, ?InlineKeyboard $keyboard = null): Poll
    {
        return $this->messages->stopPoll(self::address($message), $keyboard, self::businessConnectionOf($message));
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function delete(ChatMessage|Message|EphemeralMessage $message): void
    {
        if ($message instanceof EphemeralMessage) {
            $this->messages->deleteEphemeral($message);

            return;
        }

        $address = self::address($message);
        $this->messages->delete($address->chat, [$address->messageId]);
    }

    /**
     * Deletes several messages of one chat; any number, sent in batches of 100.
     *
     * @throws TelegramExceptionInterface
     */
    public function deleteMany(ChatReference|int $chat, MessageId|int $first, MessageId|int ...$others): void
    {
        $this->messages->delete(self::chatReference($chat), array_map(
            static fn(MessageId|int $id): MessageId => is_int($id) ? new MessageId($id) : $id,
            [$first, ...array_values($others)],
        ));
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function pin(ChatMessage|Message $message, bool $silent = false): void
    {
        $this->messages->pin(self::address($message), $silent, self::businessConnectionOf($message));
    }

    /**
     * Unpins the message, or the most recently pinned message when null.
     *
     * @throws TelegramExceptionInterface
     */
    public function unpin(ChatReference|int $chat, MessageId|int|null $message = null): void
    {
        $this->messages->unpin(self::chatReference($chat), is_int($message) ? new MessageId($message) : $message, null);
    }

    /**
     * Starts streaming a message being generated (e.g. by an LLM) as an animated draft in a private chat.
     *
     * @param PrivateChat|User|ChatId|int $chat a private chat; a user means the private chat with them
     * @param bool $canStop show the user a stop button; pressing it sends a MessageGenerationStopped update
     * @param bool $keepOnStop keep the draft visible for a while after the stop button is pressed
     * @param DraftId|int|null $id a fixed identifier; a random one by default
     */
    public function draft(
        PrivateChat|User|ChatId|int $chat,
        ?MessageThreadId $threadId = null,
        bool $canStop = false,
        bool $keepOnStop = false,
        DraftId|int|null $id = null,
    ): DraftStream {
        if ($keepOnStop && !$canStop) {
            throw new InvalidArgumentException('keepOnStop needs canStop: without the stop button there is nothing to keep the draft on.');
        }

        return new DraftStream(
            $this->messages,
            match (true) {
                $chat instanceof PrivateChat => $chat->id,
                // The private chat with a user has the user's id.
                $chat instanceof User => new ChatId($chat->id->value),
                is_int($chat) => new ChatId($chat),
                default => $chat,
            },
            match (true) {
                $id === null => DraftId::random(),
                is_int($id) => new DraftId($id),
                default => $id,
            },
            $threadId,
            $canStop,
            $keepOnStop,
        );
    }

    /**
     * Answers a widget query within 15 seconds; only the asking widget receives $data,
     * and the widget's stored data does not change (use editWidgetData for that).
     *
     * @param ?string $data up to 1024 bytes
     *
     * @throws TelegramExceptionInterface
     */
    public function answerWidgetQuery(WidgetQuery|WidgetQueryId $query, ?string $data = null): void
    {
        $this->widgets->answer($query instanceof WidgetQuery ? $query->id : $query, WidgetData::check($data, 'Widget query answer'));
    }

    /**
     * Changes the data of a widget in a message sent by or via the bot.
     * Public data of a shared widget changes for all its messages, at most once per second.
     *
     * @param ?string $publicData up to 1024 bytes; null keeps it, '' removes it
     * @param ?string $chatData up to 1024 bytes; null keeps it, '' removes it
     *
     * @throws TelegramExceptionInterface
     */
    public function editWidgetData(ChatMessage|Message|InlineMessageId $message, ?string $publicData = null, ?string $chatData = null): void
    {
        if ($publicData === null && $chatData === null) {
            throw new InvalidArgumentException('Pass public data, chat data or both: there is nothing to change.');
        }

        $this->widgets->editData(self::target($message), WidgetData::check($publicData, 'Widget public data'), WidgetData::check($chatData, 'Widget chat data'));
    }

    /**
     * Changes the public data of a shared widget everywhere; at most once per second.
     *
     * @param string $publicData up to 1024 bytes; '' removes it
     * @param ?Duration $cacheTime how long clients may cache it, 5 seconds to 1 hour; null keeps the current value
     *
     * @throws TelegramExceptionInterface
     */
    public function editSharedWidgetData(WidgetId $widget, string $publicData, ?Duration $cacheTime = null): void
    {
        if ($cacheTime !== null && ($cacheTime->seconds < 5 || $cacheTime->seconds > 3600)) {
            throw new InvalidArgumentException('Shared widget cache time must be 5-3600 seconds.');
        }

        $this->widgets->editSharedData($widget, WidgetData::check($publicData, 'Widget public data') ?? '', $cacheTime);
    }

    /**
     * Publishes a post suggested in the channel's direct messages chat; needs the "post messages" right.
     *
     * @param ?DateTimeImmutable $publishAt up to 30 days ahead; null if the suggestion already has a date
     *
     * @throws TelegramExceptionInterface
     */
    public function approveSuggestedPost(ChatMessage|Message $post, ?DateTimeImmutable $publishAt = null): void
    {
        $this->messages->approveSuggestedPost(self::address($post), $publishAt);
    }

    /**
     * Declines a post suggested in the channel's direct messages chat; needs the "manage direct messages" right.
     *
     * @param ?string $comment for the author, 0-128 characters
     *
     * @throws TelegramExceptionInterface
     */
    public function declineSuggestedPost(ChatMessage|Message $post, ?string $comment = null): void
    {
        if ($comment !== null && mb_strlen($comment) > 128) {
            throw new InvalidArgumentException('A decline comment must be at most 128 characters.');
        }

        $this->messages->declineSuggestedPost(self::address($post), $comment);
    }

    /**
     * Answers a join request assigned to the bot (JoinRequest::$query) within 10 seconds of receiving it.
     *
     * @throws TelegramExceptionInterface
     */
    public function decideJoinRequest(JoinRequest|JoinRequestQueryId $request, JoinRequestDecision $decision): void
    {
        $this->members->answerJoinRequestQuery(self::joinQuery($request), $decision);
    }

    /**
     * Shows the user a Mini App before deciding on a join request assigned to the bot;
     * decide afterwards with decideJoinRequest().
     *
     * @throws TelegramExceptionInterface
     */
    public function showJoinRequestWebApp(JoinRequest|JoinRequestQueryId $request, Url|string $url): void
    {
        $url = is_string($url) ? new Url($url) : $url;

        if (!$url->isHttps()) {
            throw new InvalidArgumentException('A Mini App URL must use HTTPS.');
        }

        $this->members->showJoinRequestWebApp(self::joinQuery($request), $url);
    }

    /**
     * Shows "typing…" or another action in the chat for 5 seconds or until a message is sent.
     *
     * @throws TelegramExceptionInterface
     */
    public function showAction(ChatReference|int $chat, ChatAction $action = ChatAction::Typing, ?MessageThreadId $threadId = null): void
    {
        $this->messages->showAction(self::chatReference($chat), $action, $threadId, null);
    }

    /**
     * Every callback query must be answered, even without a text, or the button keeps spinning.
     *
     * @param ?string $text notification text, 0-200 characters
     * @param bool $alert show an alert instead of a notification at the top of the chat
     *
     * @throws TelegramExceptionInterface
     */
    public function answerCallback(
        CallbackQuery|CallbackQueryId $query,
        ?string $text = null,
        bool $alert = false,
        Url|string|null $url = null,
        ?Duration $cacheTime = null,
    ): void {
        $this->callbacks->answer($query instanceof CallbackQuery ? $query->id : $query, $text, $alert, is_string($url) ? new Url($url) : $url, $cacheTime);
    }

    /**
     * A link to pay the invoice, e.g. to put on a website or in a Web App.
     *
     * @throws TelegramExceptionInterface
     */
    public function createInvoiceLink(Invoice $invoice): Url
    {
        return $this->payments->createInvoiceLink($invoice, null, false);
    }

    /**
     * A link to subscribe for Telegram Stars, charged again every 30 days (the only period Telegram supports).
     *
     * @param ?BusinessConnectionId $businessConnectionId create the link on behalf of a business account
     *
     * @throws TelegramExceptionInterface
     */
    public function createSubscriptionLink(StarsInvoice $invoice, ?BusinessConnectionId $businessConnectionId = null): Url
    {
        return $this->payments->createInvoiceLink($invoice, $businessConnectionId, true);
    }

    /**
     * Delivery to the address is possible; offers the shipping options.
     *
     * @throws TelegramExceptionInterface
     */
    public function answerShippingQuery(ShippingQuery|ShippingQueryId $query, ShippingOption $first, ShippingOption ...$others): void
    {
        $this->payments->answerShippingQuery($query instanceof ShippingQuery ? $query->id : $query, [$first, ...array_values($others)]);
    }

    /**
     * Delivery to the address is not possible; Telegram shows the reason to the user.
     *
     * @throws TelegramExceptionInterface
     */
    public function rejectShippingQuery(ShippingQuery|ShippingQueryId $query, string $reason): void
    {
        $this->payments->rejectShippingQuery($query instanceof ShippingQuery ? $query->id : $query, self::reason($reason));
    }

    /**
     * Confirms that the order can be fulfilled; must be called within 10 seconds of the query.
     *
     * @throws TelegramExceptionInterface
     */
    public function approveCheckout(PreCheckoutQuery|PreCheckoutQueryId $query): void
    {
        $this->payments->approveCheckout($query instanceof PreCheckoutQuery ? $query->id : $query);
    }

    /**
     * Cancels the payment, e.g. when the goods are out of stock; Telegram shows the reason to the user.
     *
     * @throws TelegramExceptionInterface
     */
    public function rejectCheckout(PreCheckoutQuery|PreCheckoutQueryId $query, string $reason): void
    {
        $this->payments->rejectCheckout($query instanceof PreCheckoutQuery ? $query->id : $query, self::reason($reason));
    }

    /**
     * Returns Telegram Stars paid by the user.
     *
     * @throws TelegramExceptionInterface
     */
    public function refundStarPayment(User|UserId|int $user, SuccessfulPayment|TelegramPaymentChargeId $payment): void
    {
        $this->payments->refundStarPayment(self::userId($user), $payment instanceof SuccessfulPayment ? $payment->telegramChargeId : $payment);
    }

    /**
     * Shows the results of an inline query, e.g. answerInlineQuery($query, InlineAnswer::of($article)->personal()).
     *
     * @throws TelegramExceptionInterface
     */
    public function answerInlineQuery(InlineQuery|InlineQueryId $query, InlineAnswer $answer): void
    {
        $this->inline->answerInlineQuery($query instanceof InlineQuery ? $query->id : $query, $answer);
    }

    /**
     * Answers a guest message (GuestMessageReceived) with an inline result posted into the chat
     * where the bot was summoned.
     *
     * @throws TelegramExceptionInterface
     */
    public function answerGuestQuery(Message|GuestQueryId $query, InlineResult $result): InlineMessageId
    {
        return $this->inline->answerGuestQuery($query instanceof Message
            ? ($query->guestQuery ?? throw new InvalidArgumentException('The message is not a guest message: reply to it with Bot::reply().'))
            : $query, $result);
    }

    /**
     * Sends the result to the chat the Web App was opened from, on behalf of the user.
     *
     * @param WebAppQueryId|string $query query_id from Telegram.WebApp.initData
     *
     * @throws TelegramExceptionInterface
     *
     * @return ?InlineMessageId identifier of the sent message, if Telegram reports it
     */
    public function answerWebAppQuery(WebAppQueryId|string $query, InlineResult $result): ?InlineMessageId
    {
        return $this->inline->answerWebAppQuery(is_string($query) ? new WebAppQueryId($query) : $query, $result);
    }

    /**
     * Stores a message the user can share from a Mini App with Telegram.WebApp.shareMessage(),
     * to chats of the allowed kinds.
     *
     * @throws TelegramExceptionInterface
     */
    public function savePreparedInlineMessage(
        User|UserId|int $user,
        InlineResult $result,
        bool $allowUsers = false,
        bool $allowBots = false,
        bool $allowGroups = false,
        bool $allowChannels = false,
    ): PreparedInlineMessage {
        if (!$allowUsers && !$allowBots && !$allowGroups && !$allowChannels) {
            throw new InvalidArgumentException('Allow sharing to at least one kind of chat.');
        }

        return $this->inline->savePreparedInlineMessage(self::userId($user), $result, $allowUsers, $allowBots, $allowGroups, $allowChannels);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function prepareFile(FileId|TelegramFile $file): StoredFile
    {
        return $this->files->prepare($file instanceof TelegramFile ? $file->info()->id : $file);
    }

    /**
     * Downloads file contents (files up to 20 MB).
     *
     * @throws TelegramExceptionInterface
     */
    public function download(FileId|TelegramFile $file): string
    {
        $stored = $file instanceof StoredFile && $file->isDownloadable() ? $file : $this->prepareFile($file);

        if ($stored->path === null) {
            throw FileDownloadException::notAvailable($stored->file->id->value);
        }

        return $this->files->download($stored->path);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function downloadTo(FileId|TelegramFile $file, string $destination): void
    {
        $contents = $this->download($file);

        if (@file_put_contents($destination, $contents) === false) {
            throw FileDownloadException::unableToWrite($destination);
        }
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function setWebhook(WebhookSettings $settings): void
    {
        $this->webhooks->register($settings);
    }

    /**
     * Removes the webhook, e.g. to switch to long polling.
     *
     * @throws TelegramExceptionInterface
     */
    public function deleteWebhook(bool $dropPendingUpdates = false): void
    {
        $this->webhooks->unregister($dropPendingUpdates);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function webhookStatus(): WebhookStatus
    {
        return $this->webhooks->status();
    }

    private function replyOptions(Message $to, SendOptions $options): SendOptions
    {
        if ($to->guestQuery !== null) {
            throw new InvalidArgumentException('A guest message is answered with Bot::answerGuestQuery(): the bot is not a member of that chat.');
        }

        if ($to->ephemeralId !== null) {
            // A reply to an ephemeral message must itself be ephemeral; by default only its author sees it.
            $author = $to->author();
            $options = $options->ephemeral($options->ephemeral ?? ($author === null
                ? throw new InvalidArgumentException('Replying to an ephemeral message without an author: pass SendOptions::ephemeral().')
                : Ephemeral::for($author)));
        }

        $options = $options->withReplyTo($options->replyTo ?? new ReplyTo($to->ephemeralId ?? $to->id));

        if ($options->threadId === null && $to->isTopicMessage && $to->threadId !== null) {
            $options = $options->inThread($to->threadId);
        }

        if ($options->directMessagesTopic === null && $to->directMessagesTopic !== null) {
            $options = $options->inDirectMessagesTopic($to->directMessagesTopic);
        }

        if ($options->businessConnectionId === null && $to->businessConnectionId !== null) {
            $options = $options->forBusinessConnection($to->businessConnectionId);
        }

        return $options;
    }

    /**
     * An integer can only be a chat id; usernames must be given explicitly as ChatUsername.
     */
    private static function chatReference(ChatReference|int $chat): ChatReference
    {
        return is_int($chat) ? new ChatId($chat) : $chat;
    }

    private static function userId(User|UserId|int $user): UserId
    {
        return match (true) {
            $user instanceof User => $user->id,
            is_int($user) => new UserId($user),
            default => $user,
        };
    }

    /**
     * @param array<MessageId|int> $messages
     *
     * @return list<MessageId>
     */
    private static function messageIds(array $messages): array
    {
        Elements::check($messages, 'Messages', MessageId::class, 'int');

        if ($messages === [] || count($messages) > 100) {
            throw new InvalidArgumentException('Pass 1-100 messages.');
        }

        return array_values(array_map(static fn(MessageId|int $id): MessageId => is_int($id) ? new MessageId($id) : $id, $messages));
    }

    private static function reason(string $reason): string
    {
        return trim($reason) !== '' ? $reason : throw new InvalidArgumentException('The reason is shown to the user and must not be empty.');
    }

    private static function joinQuery(JoinRequest|JoinRequestQueryId $request): JoinRequestQueryId
    {
        return $request instanceof JoinRequestQueryId ? $request : ($request->query ?? throw new InvalidArgumentException(
            'The join request is not assigned to the bot: use $bot->chat($chat)->approveJoinRequest() or declineJoinRequest().',
        ));
    }

    private static function address(ChatMessage|Message $message): ChatMessage
    {
        return $message instanceof Message ? $message->reference() : $message;
    }

    private static function target(ChatMessage|Message|InlineMessageId $target): ChatMessage|InlineMessageId
    {
        return $target instanceof Message ? $target->reference() : $target;
    }

    private static function editTarget(ChatMessage|Message|InlineMessageId|EphemeralMessage $target): ChatMessage|InlineMessageId|EphemeralMessage
    {
        return $target instanceof Message ? $target->reference() : $target;
    }

    private static function businessConnectionOf(ChatMessage|Message|InlineMessageId|EphemeralMessage $target): ?BusinessConnectionId
    {
        return $target instanceof Message ? $target->businessConnectionId : null;
    }
}
