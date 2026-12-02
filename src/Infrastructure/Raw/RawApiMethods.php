<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Raw;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\AddStickerToSet;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\AnswerCallbackQuery;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\AnswerChatJoinRequestQuery;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\AnswerGuestQuery;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\AnswerInlineQuery;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\AnswerPreCheckoutQuery;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\AnswerShippingQuery;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\AnswerWebAppQuery;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\AnswerWidgetQuery;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\ApproveChatJoinRequest;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\ApproveSuggestedPost;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\BanChatMember;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\BanChatSenderChat;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\Close;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\CloseForumTopic;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\CloseGeneralForumTopic;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\ConvertGiftToStars;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\CopyMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\CopyMessages;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\CreateChatInviteLink;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\CreateChatSubscriptionInviteLink;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\CreateForumTopic;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\CreateInvoiceLink;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\CreateNewStickerSet;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\DeclineChatJoinRequest;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\DeclineSuggestedPost;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\DeleteAllMessageReactions;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\DeleteBusinessAccountGift;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\DeleteBusinessMessages;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\DeleteChatPhoto;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\DeleteChatStickerSet;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\DeleteEphemeralMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\DeleteForumTopic;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\DeleteMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\DeleteMessageReaction;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\DeleteMessages;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\DeleteMyCommands;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\DeleteStickerFromSet;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\DeleteStickerSet;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\DeleteStory;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\DeleteWebhook;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\EditChatInviteLink;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\EditChatSubscriptionInviteLink;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\EditEphemeralMessageCaption;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\EditEphemeralMessageMedia;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\EditEphemeralMessageReplyMarkup;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\EditEphemeralMessageText;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\EditForumTopic;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\EditGeneralForumTopic;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\EditMessageCaption;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\EditMessageChecklist;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\EditMessageLiveLocation;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\EditMessageMedia;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\EditMessageReplyMarkup;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\EditMessageText;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\EditMessageWidgetData;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\EditSharedWidgetData;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\EditStory;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\EditUserStarSubscription;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\ExportChatInviteLink;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\ForwardMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\ForwardMessages;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetAvailableGifts;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetBusinessAccountGifts;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetBusinessAccountStarBalance;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetBusinessConnection;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetChat;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetChatAdministrators;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetChatGifts;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetChatMember;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetChatMemberCount;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetChatMenuButton;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetChatShareThemeBackdrops;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetCustomEmojiStickers;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetFile;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetForumTopicIconStickers;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetGameHighScores;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetManagedBotAccessSettings;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetManagedBotToken;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetMe;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetMyCommands;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetMyDefaultAdministratorRights;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetMyDescription;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetMyName;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetMyShortDescription;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetMyStarBalance;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetStarTransactions;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetStickerSet;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetUniqueGift;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetUpdates;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetUserChatBoosts;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetUserGifts;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetUserPersonalChatMessages;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetUserProfileAudios;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetUserProfilePhotos;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetWebhookInfo;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GiftPremiumSubscription;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\HideGeneralForumTopic;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\LeaveChat;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\LogOut;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\PinChatMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\PostStory;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\PromoteChatMember;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\ReadBusinessMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\RefundStarPayment;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\RemoveBusinessAccountProfilePhoto;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\RemoveChatVerification;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\RemoveMyProfilePhoto;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\RemoveUserVerification;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\ReopenForumTopic;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\ReopenGeneralForumTopic;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\ReplaceManagedBotToken;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\ReplaceStickerInSet;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\RepostStory;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\RestrictChatMember;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\RevokeChatInviteLink;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SavePreparedInlineMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SavePreparedKeyboardButton;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendAnimation;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendAudio;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendChatAction;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendChatJoinRequestWebApp;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendChecklist;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendContact;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendDice;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendDocument;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendGame;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendGift;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendInvoice;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendLivePhoto;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendLocation;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendMediaGroup;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendMessageDraft;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendPaidMedia;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendPhoto;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendPoll;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendRichMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendRichMessageDraft;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendSharedWidget;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendSticker;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendVenue;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendVideo;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendVideoNote;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendVoice;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendWidget;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetBusinessAccountBio;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetBusinessAccountGiftSettings;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetBusinessAccountName;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetBusinessAccountProfilePhoto;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetBusinessAccountUsername;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetChatAdministratorCustomTitle;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetChatDescription;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetChatMemberTag;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetChatMenuButton;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetChatPermissions;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetChatPhoto;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetChatStickerSet;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetChatTitle;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetCustomEmojiStickerSetThumbnail;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetGameScore;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetManagedBotAccessSettings;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetMessageReaction;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetMyCommands;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetMyDefaultAdministratorRights;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetMyDescription;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetMyName;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetMyProfilePhoto;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetMySettings;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetMyShortDescription;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetPassportDataErrors;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetStickerEmojiList;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetStickerKeywords;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetStickerMaskPosition;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetStickerPositionInSet;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetStickerSetThumbnail;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetStickerSetTitle;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetUserEmojiStatus;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetWebhook;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\StopMessageLiveLocation;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\StopPoll;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\TransferBusinessAccountStars;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\TransferGift;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\UnbanChatMember;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\UnbanChatSenderChat;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\UnhideGeneralForumTopic;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\UnpinAllChatMessages;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\UnpinAllForumTopicMessages;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\UnpinAllGeneralForumTopicMessages;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\UnpinChatMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\UpgradeGift;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\UploadStickerFile;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\VerifyChat;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\VerifyUser;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\AcceptedGiftTypes;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\BotAccessSettings;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\BotCommand;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\BotCommandScope;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\BotDescription;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\BotFullInfo;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\BotName;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\BotShortDescription;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\BusinessConnection;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\ChatAdministratorRights;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\ChatFullInfo;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\ChatInviteLink;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\ChatMember;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\ChatPermissions;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\ChatShareThemeBackdrops;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\EphemeralMessageParameters;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\File;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\ForceReply;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\ForumTopic;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\GameHighScore;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\Gifts;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InlineKeyboardMarkup;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InlineQueryResult;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InlineQueryResultsButton;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputChecklist;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputFile;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputMedia;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputMediaAudio;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputMediaDocument;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputMediaLivePhoto;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputMediaPhoto;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputMediaVideo;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputPaidMedia;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputPollMedia;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputPollOption;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputProfilePhoto;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputRichMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputSticker;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputStoryContent;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\KeyboardButton;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\LabeledPrice;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\LinkPreviewOptions;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\MaskPosition;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\MenuButton;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\Message;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\MessageEntity;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\MessageId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\OwnedGifts;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\PassportElementError;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\Poll;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\PreparedInlineMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\PreparedKeyboardButton;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\ReactionType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\ReplyKeyboardMarkup;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\ReplyKeyboardRemove;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\ReplyParameters;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\SentGuestMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\SentWebAppMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\ShippingOption;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\StarAmount;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\StarTransactions;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\Sticker;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\StickerSet;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\Story;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\StoryArea;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\SuggestedPostParameters;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\UniqueGift;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\Update;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\UserChatBoosts;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\UserProfileAudios;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\UserProfilePhotos;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\WebhookInfo;

/**
 * Typed shortcuts for every Bot API method (wire-level, see RawApi).
 *
 * This file is generated by tools/generate.php from Bot API 10.5. Do not edit it manually.
 */
trait RawApiMethods
{
    /**
     * Use this method to receive incoming updates using long polling (wiki). Returns an Array of Update objects.
     *
     * @param int|null $offset Identifier of the first update to be returned. Must be greater by one than the highest among the identifiers of previously received updates. By default, updates starting with the earliest unconfirmed update are returned. An update is considered confirmed as soon as getUpdates is called with an offset higher than its update_id. The negative offset can be specified to retrieve updates starting from -offset update from the end of the updates queue. All previous updates will be forgotten.
     * @param int|null $limit Limits the number of updates to be retrieved. Values between 1-100 are accepted. Defaults to 100.
     * @param int|null $timeout Timeout in seconds for long polling. Defaults to 0, i.e. usual short polling. Should be positive, short polling should be used for testing purposes only.
     * @param list<string>|null $allowedUpdates A JSON-serialized list of the update types you want your bot to receive. For example, specify ["message", "edited_channel_post", "callback_query"] to only receive updates of these types. See Update for a complete list of available update types. Specify an empty list to receive all update types except chat_member, message_reaction, and message_reaction_count (default). If not specified, the previous setting will be used. Please note that this parameter doesn't affect updates created before the call to getUpdates, so unwanted updates may be received for a short period of time.
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<Update>
     *
     * @see https://core.telegram.org/bots/api#getupdates
     */
    public function getUpdates(
        ?int $offset = null,
        ?int $limit = null,
        ?int $timeout = null,
        ?array $allowedUpdates = null,
    ): array {
        return $this->call(new GetUpdates(
            offset: $offset,
            limit: $limit,
            timeout: $timeout,
            allowedUpdates: $allowedUpdates,
        ));
    }

    /**
     * Use this method to specify a URL and receive incoming updates via an outgoing webhook. Whenever there is an update for the bot, we will send an HTTPS POST request to the specified URL, containing a JSON-serialized Update. In case of an unsuccessful request (a request with response HTTP status code different from 2XY), we will repeat the request and give up after a reasonable amount of attempts. Returns True on success.
     * If you'd like to make sure that the webhook was set by you, you can specify secret data in the parameter secret_token. If specified, the request will contain a header "X-Telegram-Bot-Api-Secret-Token" with the secret token as content.
     *
     * @param string $url HTTPS URL to send updates to. Use an empty string to remove webhook integration.
     * @param InputFile|null $certificate Upload your public key certificate so that the root certificate in use can be checked. See our self-signed guide for details.
     * @param string|null $ipAddress The fixed IP address which will be used to send webhook requests instead of the IP address resolved through DNS
     * @param int|null $maxConnections The maximum allowed number of simultaneous HTTPS connections to the webhook for update delivery, 1-100. Defaults to 40. Use lower values to limit the load on your bot's server, and higher values to increase your bot's throughput.
     * @param list<string>|null $allowedUpdates A JSON-serialized list of the update types you want your bot to receive. For example, specify ["message", "edited_channel_post", "callback_query"] to only receive updates of these types. See Update for a complete list of available update types. Specify an empty list to receive all update types except chat_member, message_reaction, and message_reaction_count (default). If not specified, the previous setting will be used. Please note that this parameter doesn't affect updates created before the call to the setWebhook, so unwanted updates may be received for a short period of time.
     * @param bool|null $dropPendingUpdates Pass True to drop all pending updates
     * @param string|null $secretToken A secret token to be sent in a header "X-Telegram-Bot-Api-Secret-Token" in every webhook request, 1-256 characters. Only characters A-Z, a-z, 0-9, _ and - are allowed. The header is useful to ensure that the request comes from a webhook set by you.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setwebhook
     */
    public function setWebhook(
        string $url,
        ?InputFile $certificate = null,
        ?string $ipAddress = null,
        ?int $maxConnections = null,
        ?array $allowedUpdates = null,
        ?bool $dropPendingUpdates = null,
        ?string $secretToken = null,
    ): bool {
        return $this->call(new SetWebhook(
            url: $url,
            certificate: $certificate,
            ipAddress: $ipAddress,
            maxConnections: $maxConnections,
            allowedUpdates: $allowedUpdates,
            dropPendingUpdates: $dropPendingUpdates,
            secretToken: $secretToken,
        ));
    }

    /**
     * Use this method to remove webhook integration if you decide to switch back to getUpdates. Returns True on success.
     *
     * @param bool|null $dropPendingUpdates Pass True to drop all pending updates
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#deletewebhook
     */
    public function deleteWebhook(
        ?bool $dropPendingUpdates = null,
    ): bool {
        return $this->call(new DeleteWebhook(
            dropPendingUpdates: $dropPendingUpdates,
        ));
    }

    /**
     * Use this method to get current webhook status. Requires no parameters. On success, returns a WebhookInfo object. If the bot is using getUpdates, will return an object with the url field empty.
     *
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getwebhookinfo
     */
    public function getWebhookInfo(): WebhookInfo
    {
        return $this->call(new GetWebhookInfo());
    }

    /**
     * A simple method for testing your bot's authentication token. Requires no parameters. Returns information about the bot in form of a BotFullInfo object.
     *
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getme
     */
    public function getMe(): BotFullInfo
    {
        return $this->call(new GetMe());
    }

    /**
     * Use this method to log out from the cloud Bot API server before launching the bot locally. You must log out the bot before running it locally, otherwise there is no guarantee that the bot will receive updates. After a successful call, you can immediately log in on a local server, but will not be able to log in back to the cloud Bot API server for 10 minutes. Returns True on success. Requires no parameters.
     *
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#logout
     */
    public function logOut(): bool
    {
        return $this->call(new LogOut());
    }

    /**
     * Use this method to close the bot instance before moving it from one local server to another. You need to delete the webhook before calling this method to ensure that the bot isn't launched again after server restart. The method will return error 429 in the first 10 minutes after the bot is launched. Returns True on success. Requires no parameters.
     *
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#close
     */
    public function close(): bool
    {
        return $this->call(new Close());
    }

    /**
     * Use this method to send text messages. On success, the sent Message is returned.
     *
     * @param string $text Text of the message to be sent, 1-4096 characters after entities parsing
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message will be sent
     * @param int|string|null $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username; required unless the message is sent as an ephemeral reply to a callback query
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the message will be sent; required if the message is sent to a direct messages chat
     * @param EphemeralMessageParameters|null $ephemeralMessageParameters A JSON-serialized object containing the parameters of the ephemeral message to send
     * @param string|null $parseMode Mode for parsing entities in the message text. See formatting options for more details.
     * @param list<MessageEntity>|null $entities A JSON-serialized list of special entities that appear in message text, which can be specified instead of parse_mode
     * @param LinkPreviewOptions|null $linkPreviewOptions Link preview generation options for the message
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; for private chats only
     * @param SuggestedPostParameters|null $suggestedPostParameters A JSON-serialized object containing the parameters of the suggested post to send; for direct messages chats only. If the message is sent as a reply to another suggested post, then that suggested post is automatically declined.
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove a reply keyboard or to force a reply from the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendmessage
     */
    public function sendMessage(
        string $text,
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
        ?string $parseMode = null,
        ?array $entities = null,
        ?LinkPreviewOptions $linkPreviewOptions = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?ReplyParameters $replyParameters = null,
        InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): Message {
        return $this->call(new SendMessage(
            text: $text,
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            ephemeralMessageParameters: $ephemeralMessageParameters,
            parseMode: $parseMode,
            entities: $entities,
            linkPreviewOptions: $linkPreviewOptions,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            suggestedPostParameters: $suggestedPostParameters,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to forward messages of any kind. Service messages and messages with protected content can't be forwarded. On success, the sent Message is returned.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username
     * @param int|string $fromChatId Unique identifier for the chat where the original message was sent (or username of the target bot, supergroup, or channel in the format @username)
     * @param int $messageId Message identifier in the chat specified in from_chat_id
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the message will be forwarded; required if the message is forwarded to a direct messages chat
     * @param int|null $videoStartTimestamp New start timestamp for the forwarded video in the message
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the forwarded message from forwarding and saving
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; only available when forwarding to private chats
     * @param SuggestedPostParameters|null $suggestedPostParameters A JSON-serialized object containing the parameters of the suggested post to send; for direct messages chats only
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#forwardmessage
     */
    public function forwardMessage(
        int|string $chatId,
        int|string $fromChatId,
        int $messageId,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?int $videoStartTimestamp = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?string $messageEffectId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
    ): Message {
        return $this->call(new ForwardMessage(
            chatId: $chatId,
            fromChatId: $fromChatId,
            messageId: $messageId,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            videoStartTimestamp: $videoStartTimestamp,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            messageEffectId: $messageEffectId,
            suggestedPostParameters: $suggestedPostParameters,
        ));
    }

    /**
     * Use this method to forward multiple messages of any kind. If some of the specified messages can't be found or forwarded, they are skipped. Service messages and messages with protected content can't be forwarded. Album grouping is kept for forwarded messages. On success, an Array of MessageId of the sent messages is returned.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username
     * @param int|string $fromChatId Unique identifier for the chat where the original messages were sent (or username of the target bot, supergroup, or channel in the format @username)
     * @param list<int> $messageIds A JSON-serialized list of 1-100 identifiers of messages in the chat from_chat_id to forward. The identifiers must be specified in a strictly increasing order.
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the messages will be forwarded; required if the messages are forwarded to a direct messages chat
     * @param bool|null $disableNotification Sends the messages silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the forwarded messages from forwarding and saving
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<MessageId>
     *
     * @see https://core.telegram.org/bots/api#forwardmessages
     */
    public function forwardMessages(
        int|string $chatId,
        int|string $fromChatId,
        array $messageIds,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
    ): array {
        return $this->call(new ForwardMessages(
            chatId: $chatId,
            fromChatId: $fromChatId,
            messageIds: $messageIds,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
        ));
    }

    /**
     * Use this method to copy messages of any kind. Service messages, paid media messages, giveaway messages, giveaway winners messages, invoice messages, and widget messages can't be copied. A quiz poll can be copied only if the value of the field correct_option_ids is known to the bot. The method is analogous to the method forwardMessage, but the copied message doesn't have a link to the original message. Returns the MessageId of the sent message on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username
     * @param int|string $fromChatId Unique identifier for the chat where the original message was sent (or username of the target bot, supergroup, or channel in the format @username)
     * @param int $messageId Message identifier in the chat specified in from_chat_id
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the message will be sent; required if the message is sent to a direct messages chat
     * @param int|null $videoStartTimestamp New start timestamp for the copied video in the message
     * @param string|null $caption New caption for media, 0-1024 characters after entities parsing. If not specified, the original caption is kept.
     * @param string|null $parseMode Mode for parsing entities in the new caption. See formatting options for more details.
     * @param list<MessageEntity>|null $captionEntities A JSON-serialized list of special entities that appear in the new caption, which can be specified instead of parse_mode
     * @param bool|null $showCaptionAboveMedia Pass True if the caption must be shown above the message media. Ignored if a new caption isn't specified.
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; only available when copying to private chats
     * @param SuggestedPostParameters|null $suggestedPostParameters A JSON-serialized object containing the parameters of the suggested post to send; for direct messages chats only. If the message is sent as a reply to another suggested post, then that suggested post is automatically declined.
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove a reply keyboard or to force a reply from the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#copymessage
     */
    public function copyMessage(
        int|string $chatId,
        int|string $fromChatId,
        int $messageId,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?int $videoStartTimestamp = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?bool $showCaptionAboveMedia = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?ReplyParameters $replyParameters = null,
        InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): MessageId {
        return $this->call(new CopyMessage(
            chatId: $chatId,
            fromChatId: $fromChatId,
            messageId: $messageId,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            videoStartTimestamp: $videoStartTimestamp,
            caption: $caption,
            parseMode: $parseMode,
            captionEntities: $captionEntities,
            showCaptionAboveMedia: $showCaptionAboveMedia,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            suggestedPostParameters: $suggestedPostParameters,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to copy messages of any kind. If some of the specified messages can't be found or copied, they are skipped. Service messages, paid media messages, giveaway messages, giveaway winners messages, invoice messages, and widget messages can't be copied. A quiz poll can be copied only if the value of the field correct_option_ids is known to the bot. The method is analogous to the method forwardMessages, but the copied messages don't have a link to the original message. Album grouping is kept for copied messages. On success, an Array of MessageId of the sent messages is returned.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username
     * @param int|string $fromChatId Unique identifier for the chat where the original messages were sent (or username of the target bot, supergroup, or channel in the format @username)
     * @param list<int> $messageIds A JSON-serialized list of 1-100 identifiers of messages in the chat from_chat_id to copy. The identifiers must be specified in a strictly increasing order.
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the messages will be sent; required if the messages are sent to a direct messages chat
     * @param bool|null $disableNotification Sends the messages silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent messages from forwarding and saving
     * @param bool|null $removeCaption Pass True to copy the messages without their captions
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<MessageId>
     *
     * @see https://core.telegram.org/bots/api#copymessages
     */
    public function copyMessages(
        int|string $chatId,
        int|string $fromChatId,
        array $messageIds,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $removeCaption = null,
    ): array {
        return $this->call(new CopyMessages(
            chatId: $chatId,
            fromChatId: $fromChatId,
            messageIds: $messageIds,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            removeCaption: $removeCaption,
        ));
    }

    /**
     * Use this method to send photos. On success, the sent Message is returned.
     *
     * @param InputFile|string $photo Photo to send. Pass a file_id as String to send a photo that exists on the Telegram servers (recommended), pass an HTTP URL as a String for Telegram to get a photo from the Internet, or upload a new photo using multipart/form-data. The photo must be at most 10 MB in size. The photo's width and height must not exceed 10000 in total. Width and height ratio must be at most 20. More information on Sending Files: https://core.telegram.org/bots/api#sending-files
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message will be sent
     * @param int|string|null $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username; required unless the message is sent as an ephemeral reply to a callback query
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the message will be sent; required if the message is sent to a direct messages chat
     * @param EphemeralMessageParameters|null $ephemeralMessageParameters A JSON-serialized object containing the parameters of the ephemeral message to send
     * @param string|null $caption Photo caption (may also be used when resending photos by file_id), 0-1024 characters after entities parsing
     * @param string|null $parseMode Mode for parsing entities in the photo caption. See formatting options for more details.
     * @param list<MessageEntity>|null $captionEntities A JSON-serialized list of special entities that appear in the caption, which can be specified instead of parse_mode
     * @param bool|null $showCaptionAboveMedia Pass True if the caption must be shown above the message media
     * @param bool|null $hasSpoiler Pass True if the photo needs to be covered with a spoiler animation
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; for private chats only
     * @param SuggestedPostParameters|null $suggestedPostParameters A JSON-serialized object containing the parameters of the suggested post to send; for direct messages chats only. If the message is sent as a reply to another suggested post, then that suggested post is automatically declined.
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove a reply keyboard or to force a reply from the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendphoto
     */
    public function sendPhoto(
        InputFile|string $photo,
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?bool $showCaptionAboveMedia = null,
        ?bool $hasSpoiler = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?ReplyParameters $replyParameters = null,
        InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): Message {
        return $this->call(new SendPhoto(
            photo: $photo,
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            ephemeralMessageParameters: $ephemeralMessageParameters,
            caption: $caption,
            parseMode: $parseMode,
            captionEntities: $captionEntities,
            showCaptionAboveMedia: $showCaptionAboveMedia,
            hasSpoiler: $hasSpoiler,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            suggestedPostParameters: $suggestedPostParameters,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to send live photos. On success, the sent Message is returned.
     *
     * @param InputFile|string $livePhoto Live photo video to send. The video must be no longer than 10 seconds and must not exceed 10 MB in size. Pass a file_id as String to send a video that exists on the Telegram servers (recommended) or upload a new video using multipart/form-data. More information on Sending Files: https://core.telegram.org/bots/api#sending-files. Sending live photos by a URL is currently unsupported.
     * @param InputFile|string $photo The static photo to send. Pass a file_id as String to send a photo that exists on the Telegram servers (recommended) or upload a new video using multipart/form-data. More information on Sending Files: https://core.telegram.org/bots/api#sending-files. Sending live photos by a URL is currently unsupported.
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message will be sent
     * @param int|string|null $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username; required unless the message is sent as an ephemeral reply to a callback query
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the message will be sent; required if the message is sent to a direct messages chat
     * @param EphemeralMessageParameters|null $ephemeralMessageParameters A JSON-serialized object containing the parameters of the ephemeral message to send
     * @param string|null $caption Video caption (may also be used when resending videos by file_id), 0-1024 characters after entities parsing
     * @param string|null $parseMode Mode for parsing entities in the video caption. See formatting options for more details.
     * @param list<MessageEntity>|null $captionEntities A JSON-serialized list of special entities that appear in the caption, which can be specified instead of parse_mode
     * @param bool|null $showCaptionAboveMedia Pass True if the caption must be shown above the message media
     * @param bool|null $hasSpoiler Pass True if the video needs to be covered with a spoiler animation
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; for private chats only
     * @param SuggestedPostParameters|null $suggestedPostParameters A JSON-serialized object containing the parameters of the suggested post to send; for direct messages chats only. If the message is sent as a reply to another suggested post, then that suggested post is automatically declined.
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove a reply keyboard or to force a reply from the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendlivephoto
     */
    public function sendLivePhoto(
        InputFile|string $livePhoto,
        InputFile|string $photo,
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?bool $showCaptionAboveMedia = null,
        ?bool $hasSpoiler = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?ReplyParameters $replyParameters = null,
        InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): Message {
        return $this->call(new SendLivePhoto(
            livePhoto: $livePhoto,
            photo: $photo,
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            ephemeralMessageParameters: $ephemeralMessageParameters,
            caption: $caption,
            parseMode: $parseMode,
            captionEntities: $captionEntities,
            showCaptionAboveMedia: $showCaptionAboveMedia,
            hasSpoiler: $hasSpoiler,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            suggestedPostParameters: $suggestedPostParameters,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to send audio files, if you want Telegram clients to display them in the music player. Your audio must be in the .MP3 or .M4A format. On success, the sent Message is returned. Bots can currently send audio files of up to 50 MB in size, this limit may be changed in the future.
     * For sending voice messages, use the sendVoice method instead.
     *
     * @param InputFile|string $audio Audio file to send. Pass a file_id as String to send an audio file that exists on the Telegram servers (recommended), pass an HTTP URL as a String for Telegram to get an audio file from the Internet, or upload a new one using multipart/form-data. More information on Sending Files: https://core.telegram.org/bots/api#sending-files
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message will be sent
     * @param int|string|null $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username; required unless the message is sent as an ephemeral reply to a callback query
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the message will be sent; required if the message is sent to a direct messages chat
     * @param EphemeralMessageParameters|null $ephemeralMessageParameters A JSON-serialized object containing the parameters of the ephemeral message to send
     * @param string|null $caption Audio caption, 0-1024 characters after entities parsing
     * @param string|null $parseMode Mode for parsing entities in the audio caption. See formatting options for more details.
     * @param list<MessageEntity>|null $captionEntities A JSON-serialized list of special entities that appear in the caption, which can be specified instead of parse_mode
     * @param int|null $duration Duration of the audio in seconds
     * @param string|null $performer Performer
     * @param string|null $title Track name
     * @param InputFile|string|null $thumbnail Thumbnail of the file sent; can be ignored if thumbnail generation for the file is supported server-side. The thumbnail should be in JPEG format and less than 200 kB in size. A thumbnail's width and height should not exceed 320. Ignored if the file is not uploaded using multipart/form-data. Thumbnails can't be reused and can be only uploaded as a new file, so you can pass "attach://<file_attach_name>" if the thumbnail was uploaded using multipart/form-data under <file_attach_name>. More information on Sending Files: https://core.telegram.org/bots/api#sending-files
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; for private chats only
     * @param SuggestedPostParameters|null $suggestedPostParameters A JSON-serialized object containing the parameters of the suggested post to send; for direct messages chats only. If the message is sent as a reply to another suggested post, then that suggested post is automatically declined.
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove a reply keyboard or to force a reply from the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendaudio
     */
    public function sendAudio(
        InputFile|string $audio,
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?int $duration = null,
        ?string $performer = null,
        ?string $title = null,
        InputFile|string|null $thumbnail = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?ReplyParameters $replyParameters = null,
        InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): Message {
        return $this->call(new SendAudio(
            audio: $audio,
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            ephemeralMessageParameters: $ephemeralMessageParameters,
            caption: $caption,
            parseMode: $parseMode,
            captionEntities: $captionEntities,
            duration: $duration,
            performer: $performer,
            title: $title,
            thumbnail: $thumbnail,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            suggestedPostParameters: $suggestedPostParameters,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to send general files. On success, the sent Message is returned. Bots can currently send files of any type of up to 50 MB in size, this limit may be changed in the future.
     *
     * @param InputFile|string $document File to send. Pass a file_id as String to send a file that exists on the Telegram servers (recommended), pass an HTTP URL as a String for Telegram to get a file from the Internet, or upload a new one using multipart/form-data. More information on Sending Files: https://core.telegram.org/bots/api#sending-files
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message will be sent
     * @param int|string|null $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username; required unless the message is sent as an ephemeral reply to a callback query
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the message will be sent; required if the message is sent to a direct messages chat
     * @param EphemeralMessageParameters|null $ephemeralMessageParameters A JSON-serialized object containing the parameters of the ephemeral message to send
     * @param InputFile|string|null $thumbnail Thumbnail of the file sent; can be ignored if thumbnail generation for the file is supported server-side. The thumbnail should be in JPEG format and less than 200 kB in size. A thumbnail's width and height should not exceed 320. Ignored if the file is not uploaded using multipart/form-data. Thumbnails can't be reused and can be only uploaded as a new file, so you can pass "attach://<file_attach_name>" if the thumbnail was uploaded using multipart/form-data under <file_attach_name>. More information on Sending Files: https://core.telegram.org/bots/api#sending-files
     * @param string|null $caption Document caption (may also be used when resending documents by file_id), 0-1024 characters after entities parsing
     * @param string|null $parseMode Mode for parsing entities in the document caption. See formatting options for more details.
     * @param list<MessageEntity>|null $captionEntities A JSON-serialized list of special entities that appear in the caption, which can be specified instead of parse_mode
     * @param bool|null $disableContentTypeDetection Disables automatic server-side content type detection for files uploaded using multipart/form-data
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; for private chats only
     * @param SuggestedPostParameters|null $suggestedPostParameters A JSON-serialized object containing the parameters of the suggested post to send; for direct messages chats only. If the message is sent as a reply to another suggested post, then that suggested post is automatically declined.
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove a reply keyboard or to force a reply from the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#senddocument
     */
    public function sendDocument(
        InputFile|string $document,
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
        InputFile|string|null $thumbnail = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?bool $disableContentTypeDetection = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?ReplyParameters $replyParameters = null,
        InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): Message {
        return $this->call(new SendDocument(
            document: $document,
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            ephemeralMessageParameters: $ephemeralMessageParameters,
            thumbnail: $thumbnail,
            caption: $caption,
            parseMode: $parseMode,
            captionEntities: $captionEntities,
            disableContentTypeDetection: $disableContentTypeDetection,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            suggestedPostParameters: $suggestedPostParameters,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to send video files, Telegram clients support MPEG4 videos (other formats may be sent as Document). On success, the sent Message is returned. Bots can currently send video files of up to 50 MB in size, this limit may be changed in the future.
     *
     * @param InputFile|string $video Video to send. Pass a file_id as String to send a video that exists on the Telegram servers (recommended), pass an HTTP URL as a String for Telegram to get a video from the Internet, or upload a new video using multipart/form-data. More information on Sending Files: https://core.telegram.org/bots/api#sending-files
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message will be sent
     * @param int|string|null $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username; required unless the message is sent as an ephemeral reply to a callback query
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the message will be sent; required if the message is sent to a direct messages chat
     * @param EphemeralMessageParameters|null $ephemeralMessageParameters A JSON-serialized object containing the parameters of the ephemeral message to send
     * @param int|null $duration Duration of sent video in seconds
     * @param int|null $width Video width
     * @param int|null $height Video height
     * @param InputFile|string|null $thumbnail Thumbnail of the file sent; can be ignored if thumbnail generation for the file is supported server-side. The thumbnail should be in JPEG format and less than 200 kB in size. A thumbnail's width and height should not exceed 320. Ignored if the file is not uploaded using multipart/form-data. Thumbnails can't be reused and can be only uploaded as a new file, so you can pass "attach://<file_attach_name>" if the thumbnail was uploaded using multipart/form-data under <file_attach_name>. More information on Sending Files: https://core.telegram.org/bots/api#sending-files
     * @param InputFile|string|null $cover Cover for the video in the message. Pass a file_id to send a file that exists on the Telegram servers (recommended), pass an HTTP URL for Telegram to get a file from the Internet, or pass "attach://<file_attach_name>" to upload a new one using multipart/form-data under <file_attach_name> name. More information on Sending Files: https://core.telegram.org/bots/api#sending-files
     * @param int|null $startTimestamp Start timestamp for the video in the message
     * @param string|null $caption Video caption (may also be used when resending videos by file_id), 0-1024 characters after entities parsing
     * @param string|null $parseMode Mode for parsing entities in the video caption. See formatting options for more details.
     * @param list<MessageEntity>|null $captionEntities A JSON-serialized list of special entities that appear in the caption, which can be specified instead of parse_mode
     * @param bool|null $showCaptionAboveMedia Pass True if the caption must be shown above the message media
     * @param bool|null $hasSpoiler Pass True if the video needs to be covered with a spoiler animation
     * @param bool|null $supportsStreaming Pass True if the uploaded video is suitable for streaming
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; for private chats only
     * @param SuggestedPostParameters|null $suggestedPostParameters A JSON-serialized object containing the parameters of the suggested post to send; for direct messages chats only. If the message is sent as a reply to another suggested post, then that suggested post is automatically declined.
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove a reply keyboard or to force a reply from the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendvideo
     */
    public function sendVideo(
        InputFile|string $video,
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
        ?int $duration = null,
        ?int $width = null,
        ?int $height = null,
        InputFile|string|null $thumbnail = null,
        InputFile|string|null $cover = null,
        ?int $startTimestamp = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?bool $showCaptionAboveMedia = null,
        ?bool $hasSpoiler = null,
        ?bool $supportsStreaming = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?ReplyParameters $replyParameters = null,
        InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): Message {
        return $this->call(new SendVideo(
            video: $video,
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            ephemeralMessageParameters: $ephemeralMessageParameters,
            duration: $duration,
            width: $width,
            height: $height,
            thumbnail: $thumbnail,
            cover: $cover,
            startTimestamp: $startTimestamp,
            caption: $caption,
            parseMode: $parseMode,
            captionEntities: $captionEntities,
            showCaptionAboveMedia: $showCaptionAboveMedia,
            hasSpoiler: $hasSpoiler,
            supportsStreaming: $supportsStreaming,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            suggestedPostParameters: $suggestedPostParameters,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to send animation files (GIF or H.264/MPEG-4 AVC video without sound). On success, the sent Message is returned. Bots can currently send animation files of up to 50 MB in size, this limit may be changed in the future.
     *
     * @param InputFile|string $animation Animation to send. Pass a file_id as String to send an animation that exists on the Telegram servers (recommended), pass an HTTP URL as a String for Telegram to get an animation from the Internet, or upload a new animation using multipart/form-data. More information on Sending Files: https://core.telegram.org/bots/api#sending-files
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message will be sent
     * @param int|string|null $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username; required unless the message is sent as an ephemeral reply to a callback query
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the message will be sent; required if the message is sent to a direct messages chat
     * @param EphemeralMessageParameters|null $ephemeralMessageParameters A JSON-serialized object containing the parameters of the ephemeral message to send
     * @param int|null $duration Duration of sent animation in seconds
     * @param int|null $width Animation width
     * @param int|null $height Animation height
     * @param InputFile|string|null $thumbnail Thumbnail of the file sent; can be ignored if thumbnail generation for the file is supported server-side. The thumbnail should be in JPEG format and less than 200 kB in size. A thumbnail's width and height should not exceed 320. Ignored if the file is not uploaded using multipart/form-data. Thumbnails can't be reused and can be only uploaded as a new file, so you can pass "attach://<file_attach_name>" if the thumbnail was uploaded using multipart/form-data under <file_attach_name>. More information on Sending Files: https://core.telegram.org/bots/api#sending-files
     * @param string|null $caption Animation caption (may also be used when resending animation by file_id), 0-1024 characters after entities parsing
     * @param string|null $parseMode Mode for parsing entities in the animation caption. See formatting options for more details.
     * @param list<MessageEntity>|null $captionEntities A JSON-serialized list of special entities that appear in the caption, which can be specified instead of parse_mode
     * @param bool|null $showCaptionAboveMedia Pass True if the caption must be shown above the message media
     * @param bool|null $hasSpoiler Pass True if the animation needs to be covered with a spoiler animation
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; for private chats only
     * @param SuggestedPostParameters|null $suggestedPostParameters A JSON-serialized object containing the parameters of the suggested post to send; for direct messages chats only. If the message is sent as a reply to another suggested post, then that suggested post is automatically declined.
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove a reply keyboard or to force a reply from the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendanimation
     */
    public function sendAnimation(
        InputFile|string $animation,
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
        ?int $duration = null,
        ?int $width = null,
        ?int $height = null,
        InputFile|string|null $thumbnail = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?bool $showCaptionAboveMedia = null,
        ?bool $hasSpoiler = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?ReplyParameters $replyParameters = null,
        InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): Message {
        return $this->call(new SendAnimation(
            animation: $animation,
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            ephemeralMessageParameters: $ephemeralMessageParameters,
            duration: $duration,
            width: $width,
            height: $height,
            thumbnail: $thumbnail,
            caption: $caption,
            parseMode: $parseMode,
            captionEntities: $captionEntities,
            showCaptionAboveMedia: $showCaptionAboveMedia,
            hasSpoiler: $hasSpoiler,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            suggestedPostParameters: $suggestedPostParameters,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to send audio files, if you want Telegram clients to display the file as a playable voice message. For this to work, your audio must be in an .OGG file encoded with OPUS, or in .MP3 format, or in .M4A format (other formats may be sent as Audio or Document). On success, the sent Message is returned. Bots can currently send voice messages of up to 50 MB in size, this limit may be changed in the future.
     *
     * @param InputFile|string $voice Audio file to send. Pass a file_id as String to send a file that exists on the Telegram servers (recommended), pass an HTTP URL as a String for Telegram to get a file from the Internet, or upload a new one using multipart/form-data. More information on Sending Files: https://core.telegram.org/bots/api#sending-files
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message will be sent
     * @param int|string|null $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username; required unless the message is sent as an ephemeral reply to a callback query
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the message will be sent; required if the message is sent to a direct messages chat
     * @param EphemeralMessageParameters|null $ephemeralMessageParameters A JSON-serialized object containing the parameters of the ephemeral message to send
     * @param string|null $caption Voice message caption, 0-1024 characters after entities parsing
     * @param string|null $parseMode Mode for parsing entities in the voice message caption. See formatting options for more details.
     * @param list<MessageEntity>|null $captionEntities A JSON-serialized list of special entities that appear in the caption, which can be specified instead of parse_mode
     * @param int|null $duration Duration of the voice message in seconds
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; for private chats only
     * @param SuggestedPostParameters|null $suggestedPostParameters A JSON-serialized object containing the parameters of the suggested post to send; for direct messages chats only. If the message is sent as a reply to another suggested post, then that suggested post is automatically declined.
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove a reply keyboard or to force a reply from the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendvoice
     */
    public function sendVoice(
        InputFile|string $voice,
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?int $duration = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?ReplyParameters $replyParameters = null,
        InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): Message {
        return $this->call(new SendVoice(
            voice: $voice,
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            ephemeralMessageParameters: $ephemeralMessageParameters,
            caption: $caption,
            parseMode: $parseMode,
            captionEntities: $captionEntities,
            duration: $duration,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            suggestedPostParameters: $suggestedPostParameters,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to send a rounded square MPEG4 video of up to 1 minute long. On success, the sent Message is returned.
     *
     * @param InputFile|string $videoNote Video note to send. Pass a file_id as String to send a video note that exists on the Telegram servers (recommended) or upload a new video using multipart/form-data. More information on Sending Files: https://core.telegram.org/bots/api#sending-files. Sending video notes by a URL is currently unsupported.
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message will be sent
     * @param int|string|null $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username; required unless the message is sent as an ephemeral reply to a callback query
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the message will be sent; required if the message is sent to a direct messages chat
     * @param EphemeralMessageParameters|null $ephemeralMessageParameters A JSON-serialized object containing the parameters of the ephemeral message to send
     * @param int|null $duration Duration of sent video in seconds
     * @param int|null $length Video width and height, i.e. diameter of the video message
     * @param InputFile|string|null $thumbnail Thumbnail of the file sent; can be ignored if thumbnail generation for the file is supported server-side. The thumbnail should be in JPEG format and less than 200 kB in size. A thumbnail's width and height should not exceed 320. Ignored if the file is not uploaded using multipart/form-data. Thumbnails can't be reused and can be only uploaded as a new file, so you can pass "attach://<file_attach_name>" if the thumbnail was uploaded using multipart/form-data under <file_attach_name>. More information on Sending Files: https://core.telegram.org/bots/api#sending-files
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; for private chats only
     * @param SuggestedPostParameters|null $suggestedPostParameters A JSON-serialized object containing the parameters of the suggested post to send; for direct messages chats only. If the message is sent as a reply to another suggested post, then that suggested post is automatically declined.
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove a reply keyboard or to force a reply from the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendvideonote
     */
    public function sendVideoNote(
        InputFile|string $videoNote,
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
        ?int $duration = null,
        ?int $length = null,
        InputFile|string|null $thumbnail = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?ReplyParameters $replyParameters = null,
        InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): Message {
        return $this->call(new SendVideoNote(
            videoNote: $videoNote,
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            ephemeralMessageParameters: $ephemeralMessageParameters,
            duration: $duration,
            length: $length,
            thumbnail: $thumbnail,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            suggestedPostParameters: $suggestedPostParameters,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to send a message with an HTML widget. Currently, in the production environment, widgets can be sent only to private chats, and sent widgets automatically have protected content and therefore can't be forwarded. On success, the sent Message is returned.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     * @param string $html HTML code of the widget, 1-32768 bytes. The code must not exceed 4096 bytes when compressed by zlib with the maximum compression level.
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $width Width of the widget in logical pixels; omit if the widget must occupy the whole width of the message bubble. The width is clamped by the app to the range from 200 to the maximum width of the message bubble.
     * @param int|null $height Height of the widget in logical pixels; omit if the height of the widget isn't fixed. The height is clamped by the app to the range 50-600.
     * @param string|null $publicData Public data of the widget, 0-1024 bytes, which will be available wherever the widget is shown. If the widget is shared, then all messages with it will have the same public data.
     * @param string|null $chatData Data of the widget, which is specific to the message, 0-1024 bytes
     * @param string|null $caption Widget caption, 0-1024 characters after entities parsing
     * @param string|null $parseMode Mode for parsing entities in the widget caption. See formatting options for more details.
     * @param list<MessageEntity>|null $captionEntities A JSON-serialized list of special entities that appear in the caption, which can be specified instead of parse_mode
     * @param bool|null $showCaptionAboveMedia Pass True if the caption must be shown above the widget
     * @param bool|null $allowQueries Pass True to allow the widget to send queries to the bot
     * @param bool|null $isShared Pass True to create a shared widget, which can be sent again using the method sendSharedWidget
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; for private chats only
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove a reply keyboard or to force a reply from the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendwidget
     */
    public function sendWidget(
        int|string $chatId,
        string $html,
        ?int $messageThreadId = null,
        ?int $width = null,
        ?int $height = null,
        ?string $publicData = null,
        ?string $chatData = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?bool $showCaptionAboveMedia = null,
        ?bool $allowQueries = null,
        ?bool $isShared = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): Message {
        return $this->call(new SendWidget(
            chatId: $chatId,
            html: $html,
            messageThreadId: $messageThreadId,
            width: $width,
            height: $height,
            publicData: $publicData,
            chatData: $chatData,
            caption: $caption,
            parseMode: $parseMode,
            captionEntities: $captionEntities,
            showCaptionAboveMedia: $showCaptionAboveMedia,
            allowQueries: $allowQueries,
            isShared: $isShared,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to send again a shared widget created by the bot. Currently, in the production environment, widgets can be sent only to private chats, and sent widgets automatically have protected content and therefore can't be forwarded. On success, the sent Message is returned.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     * @param string $widgetId Unique identifier of the shared widget
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param string|null $chatData Data of the widget, which is specific to the message, 0-1024 bytes
     * @param string|null $caption Widget caption, 0-1024 characters after entities parsing
     * @param string|null $parseMode Mode for parsing entities in the widget caption. See formatting options for more details.
     * @param list<MessageEntity>|null $captionEntities A JSON-serialized list of special entities that appear in the caption, which can be specified instead of parse_mode
     * @param bool|null $showCaptionAboveMedia Pass True if the caption must be shown above the widget
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; for private chats only
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove a reply keyboard or to force a reply from the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendsharedwidget
     */
    public function sendSharedWidget(
        int|string $chatId,
        string $widgetId,
        ?int $messageThreadId = null,
        ?string $chatData = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?bool $showCaptionAboveMedia = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): Message {
        return $this->call(new SendSharedWidget(
            chatId: $chatId,
            widgetId: $widgetId,
            messageThreadId: $messageThreadId,
            chatData: $chatData,
            caption: $caption,
            parseMode: $parseMode,
            captionEntities: $captionEntities,
            showCaptionAboveMedia: $showCaptionAboveMedia,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to send paid media. On success, the sent Message is returned.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username. If the chat is a channel, all Telegram Star proceeds from this media will be credited to the chat's balance. Otherwise, they will be credited to the bot's balance.
     * @param int $starCount The number of Telegram Stars that must be paid to buy access to the media; 1-25000
     * @param list<InputPaidMedia> $media A JSON-serialized Array describing the media to be sent; up to 10 items
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message will be sent
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the message will be sent; required if the message is sent to a direct messages chat
     * @param string|null $payload Bot-defined paid media payload, 0-128 bytes. This will not be displayed to the user, use it for your internal processes.
     * @param string|null $caption Media caption, 0-1024 characters after entities parsing
     * @param string|null $parseMode Mode for parsing entities in the media caption. See formatting options for more details.
     * @param list<MessageEntity>|null $captionEntities A JSON-serialized list of special entities that appear in the caption, which can be specified instead of parse_mode
     * @param bool|null $showCaptionAboveMedia Pass True if the caption must be shown above the message media
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param SuggestedPostParameters|null $suggestedPostParameters A JSON-serialized object containing the parameters of the suggested post to send; for direct messages chats only. If the message is sent as a reply to another suggested post, then that suggested post is automatically declined.
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove a reply keyboard or to force a reply from the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendpaidmedia
     */
    public function sendPaidMedia(
        int|string $chatId,
        int $starCount,
        array $media,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?string $payload = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?bool $showCaptionAboveMedia = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?ReplyParameters $replyParameters = null,
        InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): Message {
        return $this->call(new SendPaidMedia(
            chatId: $chatId,
            starCount: $starCount,
            media: $media,
            businessConnectionId: $businessConnectionId,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            payload: $payload,
            caption: $caption,
            parseMode: $parseMode,
            captionEntities: $captionEntities,
            showCaptionAboveMedia: $showCaptionAboveMedia,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            suggestedPostParameters: $suggestedPostParameters,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to send a group of photos, live photos, videos, documents or audios as an album. Documents and audio files can be only grouped in an album with messages of the same type. On success, an Array of Message objects that were sent is returned.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username
     * @param list<InputMediaAudio>|list<InputMediaDocument>|list<InputMediaLivePhoto>|list<InputMediaPhoto>|list<InputMediaVideo> $media A JSON-serialized Array describing messages to be sent, must include 2-10 items
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message will be sent
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the messages will be sent; required if the messages are sent to a direct messages chat
     * @param bool|null $disableNotification Sends messages silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent messages from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; for private chats only
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<Message>
     *
     * @see https://core.telegram.org/bots/api#sendmediagroup
     */
    public function sendMediaGroup(
        int|string $chatId,
        array $media,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
    ): array {
        return $this->call(new SendMediaGroup(
            chatId: $chatId,
            media: $media,
            businessConnectionId: $businessConnectionId,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            replyParameters: $replyParameters,
        ));
    }

    /**
     * Use this method to send point on the map. On success, the sent Message is returned.
     *
     * @param float $latitude Latitude of the location
     * @param float $longitude Longitude of the location
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message will be sent
     * @param int|string|null $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username; required unless the message is sent as an ephemeral reply to a callback query
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the message will be sent; required if the message is sent to a direct messages chat
     * @param EphemeralMessageParameters|null $ephemeralMessageParameters A JSON-serialized object containing the parameters of the ephemeral message to send
     * @param float|null $horizontalAccuracy The radius of uncertainty for the location, measured in meters; 0-1500
     * @param int|null $livePeriod Period in seconds during which the location will be updated (see Live Locations), must be between 60 and 86400, or 0x7FFFFFFF for live locations that can be edited indefinitely. Must be 0 for ephemeral messages.
     * @param int|null $heading For live locations, a direction in which the user is moving, in degrees. Must be between 1 and 360 if specified.
     * @param int|null $proximityAlertRadius For live locations, a maximum distance for proximity alerts about approaching another chat member, in meters. Must be between 1 and 100000 if specified.
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; for private chats only
     * @param SuggestedPostParameters|null $suggestedPostParameters A JSON-serialized object containing the parameters of the suggested post to send; for direct messages chats only. If the message is sent as a reply to another suggested post, then that suggested post is automatically declined.
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove a reply keyboard or to force a reply from the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendlocation
     */
    public function sendLocation(
        float $latitude,
        float $longitude,
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
        ?float $horizontalAccuracy = null,
        ?int $livePeriod = null,
        ?int $heading = null,
        ?int $proximityAlertRadius = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?ReplyParameters $replyParameters = null,
        InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): Message {
        return $this->call(new SendLocation(
            latitude: $latitude,
            longitude: $longitude,
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            ephemeralMessageParameters: $ephemeralMessageParameters,
            horizontalAccuracy: $horizontalAccuracy,
            livePeriod: $livePeriod,
            heading: $heading,
            proximityAlertRadius: $proximityAlertRadius,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            suggestedPostParameters: $suggestedPostParameters,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to send information about a venue. On success, the sent Message is returned.
     *
     * @param float $latitude Latitude of the venue
     * @param float $longitude Longitude of the venue
     * @param string $title Name of the venue
     * @param string $address Address of the venue
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message will be sent
     * @param int|string|null $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username; required unless the message is sent as an ephemeral reply to a callback query
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the message will be sent; required if the message is sent to a direct messages chat
     * @param EphemeralMessageParameters|null $ephemeralMessageParameters A JSON-serialized object containing the parameters of the ephemeral message to send
     * @param string|null $foursquareId Foursquare identifier of the venue
     * @param string|null $foursquareType Foursquare type of the venue, if known. (For example, "arts_entertainment/default", "arts_entertainment/aquarium" or "food/icecream".)
     * @param string|null $googlePlaceId Google Places identifier of the venue
     * @param string|null $googlePlaceType Google Places type of the venue. (See supported types.)
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; for private chats only
     * @param SuggestedPostParameters|null $suggestedPostParameters A JSON-serialized object containing the parameters of the suggested post to send; for direct messages chats only. If the message is sent as a reply to another suggested post, then that suggested post is automatically declined.
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove a reply keyboard or to force a reply from the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendvenue
     */
    public function sendVenue(
        float $latitude,
        float $longitude,
        string $title,
        string $address,
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
        ?string $foursquareId = null,
        ?string $foursquareType = null,
        ?string $googlePlaceId = null,
        ?string $googlePlaceType = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?ReplyParameters $replyParameters = null,
        InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): Message {
        return $this->call(new SendVenue(
            latitude: $latitude,
            longitude: $longitude,
            title: $title,
            address: $address,
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            ephemeralMessageParameters: $ephemeralMessageParameters,
            foursquareId: $foursquareId,
            foursquareType: $foursquareType,
            googlePlaceId: $googlePlaceId,
            googlePlaceType: $googlePlaceType,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            suggestedPostParameters: $suggestedPostParameters,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to send phone contacts. On success, the sent Message is returned.
     *
     * @param string $phoneNumber Contact's phone number
     * @param string $firstName Contact's first name
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message will be sent
     * @param int|string|null $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username; required unless the message is sent as an ephemeral reply to a callback query
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the message will be sent; required if the message is sent to a direct messages chat
     * @param EphemeralMessageParameters|null $ephemeralMessageParameters A JSON-serialized object containing the parameters of the ephemeral message to send
     * @param string|null $lastName Contact's last name
     * @param string|null $vcard Additional data about the contact in the form of a vCard, 0-2048 bytes
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; for private chats only
     * @param SuggestedPostParameters|null $suggestedPostParameters A JSON-serialized object containing the parameters of the suggested post to send; for direct messages chats only. If the message is sent as a reply to another suggested post, then that suggested post is automatically declined.
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove a reply keyboard or to force a reply from the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendcontact
     */
    public function sendContact(
        string $phoneNumber,
        string $firstName,
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
        ?string $lastName = null,
        ?string $vcard = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?ReplyParameters $replyParameters = null,
        InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): Message {
        return $this->call(new SendContact(
            phoneNumber: $phoneNumber,
            firstName: $firstName,
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            ephemeralMessageParameters: $ephemeralMessageParameters,
            lastName: $lastName,
            vcard: $vcard,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            suggestedPostParameters: $suggestedPostParameters,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to send a native poll. On success, the sent Message is returned.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username. Polls can't be sent to channel direct messages chats.
     * @param string $question Poll question, 1-300 characters
     * @param list<InputPollOption> $options A JSON-serialized list of 1-12 answer options
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message will be sent
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param string|null $questionParseMode Mode for parsing entities in the question. See formatting options for more details. Currently, only custom emoji entities are allowed.
     * @param list<MessageEntity>|null $questionEntities A JSON-serialized list of special entities that appear in the poll question. It can be specified instead of question_parse_mode.
     * @param bool|null $isAnonymous True, if the poll needs to be anonymous, defaults to True
     * @param string|null $type Poll type, "quiz" or "regular", defaults to "regular"
     * @param bool|null $allowsMultipleAnswers Pass True if the poll allows multiple answers, defaults to False
     * @param bool|null $allowsRevoting Pass True if the poll allows to change chosen answer options, defaults to False for quizzes and to True for regular polls
     * @param bool|null $shuffleOptions Pass True if the poll options must be shown in random order
     * @param bool|null $allowAddingOptions Pass True if answer options can be added to the poll after creation; not supported for anonymous polls and quizzes
     * @param bool|null $hideResultsUntilCloses Pass True if poll results must be shown only after the poll closes
     * @param bool|null $membersOnly Pass True if voting is limited to users who have been members of the chat where the poll is being sent for more than 24 hours; for channel chats only
     * @param list<string>|null $countryCodes A JSON-serialized list of 0-12 two-letter ISO 3166-1 alpha-2 country codes indicating the countries from which users can vote in the poll; for channel chats only. Use "FT" as a country code to allow users with anonymous numbers to vote. If omitted or empty, then users from any country can participate in the poll.
     * @param list<int>|null $correctOptionIds A JSON-serialized list of monotonically increasing 0-based identifiers of the correct answer options, required for polls in quiz mode
     * @param string|null $explanation Text that is shown when a user chooses an incorrect answer or taps on the lamp icon in a quiz-style poll, 0-200 characters with at most 2 line feeds after entities parsing
     * @param string|null $explanationParseMode Mode for parsing entities in the explanation. See formatting options for more details.
     * @param list<MessageEntity>|null $explanationEntities A JSON-serialized list of special entities that appear in the poll explanation. It can be specified instead of explanation_parse_mode.
     * @param InputPollMedia|null $explanationMedia Media added to the quiz explanation
     * @param int|null $openPeriod Amount of time in seconds the poll will be active after creation, 5-2628000. Can't be used together with close_date.
     * @param int|null $closeDate Point in time (Unix timestamp) when the poll will be automatically closed. Must be at least 5 and no more than 2628000 seconds in the future. Can't be used together with open_period.
     * @param bool|null $isClosed Pass True if the poll needs to be immediately closed. This can be useful for poll preview.
     * @param string|null $description Description of the poll to be sent, 0-1024 characters after entities parsing
     * @param string|null $descriptionParseMode Mode for parsing entities in the poll description. See formatting options for more details.
     * @param list<MessageEntity>|null $descriptionEntities A JSON-serialized list of special entities that appear in the poll description, which can be specified instead of description_parse_mode
     * @param InputPollMedia|null $media Media added to the poll description
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; for private chats only
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove a reply keyboard or to force a reply from the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendpoll
     */
    public function sendPoll(
        int|string $chatId,
        string $question,
        array $options,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?string $questionParseMode = null,
        ?array $questionEntities = null,
        ?bool $isAnonymous = null,
        ?string $type = null,
        ?bool $allowsMultipleAnswers = null,
        ?bool $allowsRevoting = null,
        ?bool $shuffleOptions = null,
        ?bool $allowAddingOptions = null,
        ?bool $hideResultsUntilCloses = null,
        ?bool $membersOnly = null,
        ?array $countryCodes = null,
        ?array $correctOptionIds = null,
        ?string $explanation = null,
        ?string $explanationParseMode = null,
        ?array $explanationEntities = null,
        ?InputPollMedia $explanationMedia = null,
        ?int $openPeriod = null,
        ?int $closeDate = null,
        ?bool $isClosed = null,
        ?string $description = null,
        ?string $descriptionParseMode = null,
        ?array $descriptionEntities = null,
        ?InputPollMedia $media = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): Message {
        return $this->call(new SendPoll(
            chatId: $chatId,
            question: $question,
            options: $options,
            businessConnectionId: $businessConnectionId,
            messageThreadId: $messageThreadId,
            questionParseMode: $questionParseMode,
            questionEntities: $questionEntities,
            isAnonymous: $isAnonymous,
            type: $type,
            allowsMultipleAnswers: $allowsMultipleAnswers,
            allowsRevoting: $allowsRevoting,
            shuffleOptions: $shuffleOptions,
            allowAddingOptions: $allowAddingOptions,
            hideResultsUntilCloses: $hideResultsUntilCloses,
            membersOnly: $membersOnly,
            countryCodes: $countryCodes,
            correctOptionIds: $correctOptionIds,
            explanation: $explanation,
            explanationParseMode: $explanationParseMode,
            explanationEntities: $explanationEntities,
            explanationMedia: $explanationMedia,
            openPeriod: $openPeriod,
            closeDate: $closeDate,
            isClosed: $isClosed,
            description: $description,
            descriptionParseMode: $descriptionParseMode,
            descriptionEntities: $descriptionEntities,
            media: $media,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to send a checklist on behalf of a connected business account. On success, the sent Message is returned.
     *
     * @param string $businessConnectionId Unique identifier of the business connection on behalf of which the message will be sent
     * @param int|string $chatId Unique identifier for the target chat or username of the target bot in the format @username
     * @param InputChecklist $checklist A JSON-serialized object for the checklist to send
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message
     * @param ReplyParameters|null $replyParameters A JSON-serialized object for description of the message to reply to
     * @param InlineKeyboardMarkup|null $replyMarkup A JSON-serialized object for an inline keyboard
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendchecklist
     */
    public function sendChecklist(
        string $businessConnectionId,
        int|string $chatId,
        InputChecklist $checklist,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        ?InlineKeyboardMarkup $replyMarkup = null,
    ): Message {
        return $this->call(new SendChecklist(
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            checklist: $checklist,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            messageEffectId: $messageEffectId,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to send an animated emoji that will display a random value. On success, the sent Message is returned.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message will be sent
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the message will be sent; required if the message is sent to a direct messages chat
     * @param string|null $emoji Emoji on which the dice throw animation is based. Currently, must be one of "🎲", "🎯", "🏀", "⚽", "🎳", or "🎰". Dice can have values 1-6 for "🎲", "🎯" and "🎳", values 1-5 for "🏀" and "⚽", and values 1-64 for "🎰". Defaults to "🎲".
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; for private chats only
     * @param SuggestedPostParameters|null $suggestedPostParameters A JSON-serialized object containing the parameters of the suggested post to send; for direct messages chats only. If the message is sent as a reply to another suggested post, then that suggested post is automatically declined.
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove a reply keyboard or to force a reply from the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#senddice
     */
    public function sendDice(
        int|string $chatId,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?string $emoji = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?ReplyParameters $replyParameters = null,
        InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): Message {
        return $this->call(new SendDice(
            chatId: $chatId,
            businessConnectionId: $businessConnectionId,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            emoji: $emoji,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            suggestedPostParameters: $suggestedPostParameters,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to stream a partial message to a user while the message is being generated. Note that the streamed draft is ephemeral and acts as a temporary 30-second preview - once the output is finalized, you must call sendMessage with the complete message to persist it in the user's chat. Returns True on success.
     *
     * @param int $chatId Unique identifier for the target private chat
     * @param int $draftId Unique identifier of the message draft; must be non-zero. Changes to drafts with the same identifier are animated. Otherwise, the draft is replaced without animation.
     * @param int|null $messageThreadId Unique identifier for the target message thread
     * @param string|null $text Text of the message to be sent, 0-4096 characters after entities parsing. Pass an empty text to show a "Thinking..." placeholder.
     * @param string|null $parseMode Mode for parsing entities in the message text. See formatting options for more details.
     * @param list<MessageEntity>|null $entities A JSON-serialized list of special entities that appear in message text, which can be specified instead of parse_mode
     * @param bool|null $canStop Pass True to show the user a button to stop further drafts. The bot will receive an Update "stopped_message_generation" if the user presses the button.
     * @param bool|null $keepOnStop Pass True to keep the draft in the chat when the button is pressed. The draft will still disappear after a short time or if the bot sends a message. To fully preserve the partial draft, the bot should send it as a new message.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendmessagedraft
     */
    public function sendMessageDraft(
        int $chatId,
        int $draftId,
        ?int $messageThreadId = null,
        ?string $text = null,
        ?string $parseMode = null,
        ?array $entities = null,
        ?bool $canStop = null,
        ?bool $keepOnStop = null,
    ): bool {
        return $this->call(new SendMessageDraft(
            chatId: $chatId,
            draftId: $draftId,
            messageThreadId: $messageThreadId,
            text: $text,
            parseMode: $parseMode,
            entities: $entities,
            canStop: $canStop,
            keepOnStop: $keepOnStop,
        ));
    }

    /**
     * Use this method when you need to tell the user that something is happening on the bot's side. The status is set for 5 seconds or less (when a message arrives from your bot, Telegram clients clear its typing status). Returns True on success.
     * We only recommend using this method when a response from the bot will take a noticeable amount of time to arrive.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target bot or supergroup in the format @username. Channel chats and channel direct messages chats aren't supported.
     * @param string $action Type of action to broadcast. Choose one, depending on what the user is about to receive: typing for text messages, upload_photo for photos, record_video or upload_video for videos, record_voice or upload_voice for voice notes, upload_document for general files, choose_sticker for stickers, find_location for location data, record_video_note or upload_video_note for video notes.
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the action will be sent
     * @param int|null $messageThreadId Unique identifier for the target message thread or topic of a forum; for supergroups and private chats of bots with forum topic mode enabled only
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendchataction
     */
    public function sendChatAction(
        int|string $chatId,
        string $action,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
    ): bool {
        return $this->call(new SendChatAction(
            chatId: $chatId,
            action: $action,
            businessConnectionId: $businessConnectionId,
            messageThreadId: $messageThreadId,
        ));
    }

    /**
     * Use this method to change the chosen reactions on a message. Service messages of some types can't be reacted to. Automatically forwarded messages from a channel to its discussion group have the same available reactions as messages in the channel. Bots can't use paid reactions. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username
     * @param int $messageId Identifier of the target message. If the message belongs to a media group, the reaction is set to the first non-deleted message in the group instead.
     * @param list<ReactionType>|null $reaction A JSON-serialized list of reaction types to set on the message. Currently, as non-premium users, bots can set up to one reaction per message. A custom emoji reaction can be used if it is either already present on the message or explicitly allowed by chat administrators. Paid reactions can't be used by bots.
     * @param bool|null $isBig Pass True to set the reaction with a big animation
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setmessagereaction
     */
    public function setMessageReaction(
        int|string $chatId,
        int $messageId,
        ?array $reaction = null,
        ?bool $isBig = null,
    ): bool {
        return $this->call(new SetMessageReaction(
            chatId: $chatId,
            messageId: $messageId,
            reaction: $reaction,
            isBig: $isBig,
        ));
    }

    /**
     * Use this method to get a list of profile pictures for a user. Returns a UserProfilePhotos object.
     *
     * @param int $userId Unique identifier of the target user
     * @param int|null $offset Sequential number of the first photo to be returned. By default, all photos are returned.
     * @param int|null $limit Limits the number of photos to be retrieved. Values between 1-100 are accepted. Defaults to 100.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getuserprofilephotos
     */
    public function getUserProfilePhotos(
        int $userId,
        ?int $offset = null,
        ?int $limit = null,
    ): UserProfilePhotos {
        return $this->call(new GetUserProfilePhotos(
            userId: $userId,
            offset: $offset,
            limit: $limit,
        ));
    }

    /**
     * Use this method to get a list of profile audios for a user. Returns a UserProfileAudios object.
     *
     * @param int $userId Unique identifier of the target user
     * @param int|null $offset Sequential number of the first audio to be returned. By default, all audios are returned.
     * @param int|null $limit Limits the number of audios to be retrieved. Values between 1-100 are accepted. Defaults to 100.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getuserprofileaudios
     */
    public function getUserProfileAudios(
        int $userId,
        ?int $offset = null,
        ?int $limit = null,
    ): UserProfileAudios {
        return $this->call(new GetUserProfileAudios(
            userId: $userId,
            offset: $offset,
            limit: $limit,
        ));
    }

    /**
     * Changes the emoji status for a given user that previously allowed the bot to manage their emoji status via the Mini App method requestEmojiStatusAccess. Returns True on success.
     *
     * @param int $userId Unique identifier of the target user
     * @param string|null $emojiStatusCustomEmojiId Custom emoji identifier of the emoji status to set. Pass an empty string to remove the status.
     * @param int|null $emojiStatusExpirationDate Expiration date of the emoji status, if any
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setuseremojistatus
     */
    public function setUserEmojiStatus(
        int $userId,
        ?string $emojiStatusCustomEmojiId = null,
        ?int $emojiStatusExpirationDate = null,
    ): bool {
        return $this->call(new SetUserEmojiStatus(
            userId: $userId,
            emojiStatusCustomEmojiId: $emojiStatusCustomEmojiId,
            emojiStatusExpirationDate: $emojiStatusExpirationDate,
        ));
    }

    /**
     * Use this method to get basic information about a file and prepare it for downloading. For the moment, bots can download files of up to 20MB in size. On success, a File object is returned. The file can then be downloaded via the link https://api.telegram.org/file/bot<token>/<file_path>, where <file_path> is taken from the response. It is guaranteed that the link will be valid for at least 1 hour. When the link expires, a new one can be requested by calling getFile again.
     * Note: This function may not preserve the original file name and MIME type. You should save the file's MIME type and name (if available) when the File object is received.
     *
     * @param string $fileId File identifier to get information about
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getfile
     */
    public function getFile(
        string $fileId,
    ): File {
        return $this->call(new GetFile(
            fileId: $fileId,
        ));
    }

    /**
     * Use this method to ban a user in a group, a supergroup or a channel. In the case of supergroups and channels, the user will not be able to return to the chat on their own using invite links, etc., unless unbanned first. The bot must be an administrator in the chat for this to work and must have the appropriate administrator rights. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target group or username of the target supergroup or channel in the format @username
     * @param int $userId Unique identifier of the target user
     * @param int|null $untilDate Date when the user will be unbanned; Unix time. If user is banned for more than 366 days or less than 30 seconds from the current time they are considered to be banned forever. Applied for supergroups and channels only.
     * @param bool|null $revokeMessages Pass True to delete all messages from the chat for the user that is being removed. If False, the user will be able to see messages in the group that were sent before the user was removed. Always True for supergroups and channels.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#banchatmember
     */
    public function banChatMember(
        int|string $chatId,
        int $userId,
        ?int $untilDate = null,
        ?bool $revokeMessages = null,
    ): bool {
        return $this->call(new BanChatMember(
            chatId: $chatId,
            userId: $userId,
            untilDate: $untilDate,
            revokeMessages: $revokeMessages,
        ));
    }

    /**
     * Use this method to unban a previously banned user in a supergroup or channel. The user will not return to the group or channel automatically, but will be able to join via link, etc. The bot must be an administrator for this to work. By default, this method guarantees that after the call the user is not a member of the chat, but will be able to join it. So if the user is a member of the chat they will also be removed from the chat. If you don't want this, use the parameter only_if_banned. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target group or username of the target supergroup or channel in the format @username
     * @param int $userId Unique identifier of the target user
     * @param bool|null $onlyIfBanned Do nothing if the user is not banned
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#unbanchatmember
     */
    public function unbanChatMember(
        int|string $chatId,
        int $userId,
        ?bool $onlyIfBanned = null,
    ): bool {
        return $this->call(new UnbanChatMember(
            chatId: $chatId,
            userId: $userId,
            onlyIfBanned: $onlyIfBanned,
        ));
    }

    /**
     * Use this method to restrict a user in a supergroup. The bot must be an administrator in the supergroup for this to work and must have the appropriate administrator rights. Pass True for all permissions to lift restrictions from a user. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     * @param int $userId Unique identifier of the target user
     * @param ChatPermissions $permissions A JSON-serialized object for new user permissions
     * @param bool|null $useIndependentChatPermissions Pass True if chat permissions are set independently. Otherwise, the can_send_other_messages and can_add_web_page_previews permissions will imply the can_send_messages, can_send_audios, can_send_documents, can_send_photos, can_send_videos, can_send_video_notes, and can_send_voice_notes permissions; the can_send_polls permission will imply the can_send_messages permission.
     * @param int|null $untilDate Date when restrictions will be lifted for the user; Unix time. If user is restricted for more than 366 days or less than 30 seconds from the current time, they are considered to be restricted forever.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#restrictchatmember
     */
    public function restrictChatMember(
        int|string $chatId,
        int $userId,
        ChatPermissions $permissions,
        ?bool $useIndependentChatPermissions = null,
        ?int $untilDate = null,
    ): bool {
        return $this->call(new RestrictChatMember(
            chatId: $chatId,
            userId: $userId,
            permissions: $permissions,
            useIndependentChatPermissions: $useIndependentChatPermissions,
            untilDate: $untilDate,
        ));
    }

    /**
     * Use this method to promote or demote a user in a supergroup or a channel. The bot must be an administrator in the chat for this to work and must have the appropriate administrator rights. Pass False for all boolean parameters to demote a user. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target channel in the format @username
     * @param int $userId Unique identifier of the target user
     * @param bool|null $isAnonymous Pass True if the administrator's presence in the chat is hidden
     * @param bool|null $canManageChat Pass True if the administrator can access the chat event log, get boost list, see hidden supergroup and channel members, report spam messages, ignore slow mode, and send messages to the chat without paying Telegram Stars. Implied by any other administrator privilege.
     * @param bool|null $canDeleteMessages Pass True if the administrator can delete messages of other users
     * @param bool|null $canManageVideoChats Pass True if the administrator can manage video chats
     * @param bool|null $canRestrictMembers Pass True if the administrator can restrict, ban or unban chat members, or access supergroup statistics. For backward compatibility, defaults to True for promotions of channel administrators.
     * @param bool|null $canPromoteMembers Pass True if the administrator can add new administrators with a subset of their own privileges or demote administrators that they have promoted, directly or indirectly (promoted by administrators that were appointed by him)
     * @param bool|null $canChangeInfo Pass True if the administrator can change chat title, photo and other settings
     * @param bool|null $canInviteUsers Pass True if the administrator can invite new users to the chat
     * @param bool|null $canPostStories Pass True if the administrator can post stories to the chat
     * @param bool|null $canEditStories Pass True if the administrator can edit stories posted by other users, post stories to the chat page, pin chat stories, and access the chat's story archive
     * @param bool|null $canDeleteStories Pass True if the administrator can delete stories posted by other users
     * @param bool|null $canPostMessages Pass True if the administrator can post messages in the channel, approve suggested posts, or access channel statistics; for channels only
     * @param bool|null $canEditMessages Pass True if the administrator can edit messages of other users and can pin messages; for channels only
     * @param bool|null $canPinMessages Pass True if the administrator can pin messages; for supergroups only
     * @param bool|null $canManageTopics Pass True if the user is allowed to create, rename, close, and reopen forum topics; for supergroups only
     * @param bool|null $canManageDirectMessages Pass True if the administrator can manage direct messages within the channel and decline suggested posts; for channels only
     * @param bool|null $canManageTags Pass True if the administrator can edit the tags of regular members; for groups and supergroups only
     * @param bool|null $canSendWelcomeMessages Pass True if the administrator can manage chat welcome messages or directly send them in the case of bots
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#promotechatmember
     */
    public function promoteChatMember(
        int|string $chatId,
        int $userId,
        ?bool $isAnonymous = null,
        ?bool $canManageChat = null,
        ?bool $canDeleteMessages = null,
        ?bool $canManageVideoChats = null,
        ?bool $canRestrictMembers = null,
        ?bool $canPromoteMembers = null,
        ?bool $canChangeInfo = null,
        ?bool $canInviteUsers = null,
        ?bool $canPostStories = null,
        ?bool $canEditStories = null,
        ?bool $canDeleteStories = null,
        ?bool $canPostMessages = null,
        ?bool $canEditMessages = null,
        ?bool $canPinMessages = null,
        ?bool $canManageTopics = null,
        ?bool $canManageDirectMessages = null,
        ?bool $canManageTags = null,
        ?bool $canSendWelcomeMessages = null,
    ): bool {
        return $this->call(new PromoteChatMember(
            chatId: $chatId,
            userId: $userId,
            isAnonymous: $isAnonymous,
            canManageChat: $canManageChat,
            canDeleteMessages: $canDeleteMessages,
            canManageVideoChats: $canManageVideoChats,
            canRestrictMembers: $canRestrictMembers,
            canPromoteMembers: $canPromoteMembers,
            canChangeInfo: $canChangeInfo,
            canInviteUsers: $canInviteUsers,
            canPostStories: $canPostStories,
            canEditStories: $canEditStories,
            canDeleteStories: $canDeleteStories,
            canPostMessages: $canPostMessages,
            canEditMessages: $canEditMessages,
            canPinMessages: $canPinMessages,
            canManageTopics: $canManageTopics,
            canManageDirectMessages: $canManageDirectMessages,
            canManageTags: $canManageTags,
            canSendWelcomeMessages: $canSendWelcomeMessages,
        ));
    }

    /**
     * Use this method to set a custom title for an administrator in a supergroup promoted by the bot. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     * @param int $userId Unique identifier of the target user
     * @param string $customTitle New custom title for the administrator; 0-16 characters, emoji are not allowed
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setchatadministratorcustomtitle
     */
    public function setChatAdministratorCustomTitle(
        int|string $chatId,
        int $userId,
        string $customTitle,
    ): bool {
        return $this->call(new SetChatAdministratorCustomTitle(
            chatId: $chatId,
            userId: $userId,
            customTitle: $customTitle,
        ));
    }

    /**
     * Use this method to set a tag for a regular member in a group or a supergroup. The bot must be an administrator in the chat for this to work and must have the can_manage_tags administrator right. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     * @param int $userId Unique identifier of the target user
     * @param string|null $tag New tag for the member; 0-16 characters, emoji are not allowed
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setchatmembertag
     */
    public function setChatMemberTag(
        int|string $chatId,
        int $userId,
        ?string $tag = null,
    ): bool {
        return $this->call(new SetChatMemberTag(
            chatId: $chatId,
            userId: $userId,
            tag: $tag,
        ));
    }

    /**
     * Use this method to ban a channel chat in a supergroup or a channel. Until the chat is unbanned, the owner of the banned chat won't be able to send messages on behalf of any of their channels. The bot must be an administrator in the supergroup or channel for this to work and must have the appropriate administrator rights. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target channel in the format @username
     * @param int $senderChatId Unique identifier of the target sender chat
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#banchatsenderchat
     */
    public function banChatSenderChat(
        int|string $chatId,
        int $senderChatId,
    ): bool {
        return $this->call(new BanChatSenderChat(
            chatId: $chatId,
            senderChatId: $senderChatId,
        ));
    }

    /**
     * Use this method to unban a previously banned channel chat in a supergroup or channel. The bot must be an administrator for this to work and must have the appropriate administrator rights. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target channel in the format @username
     * @param int $senderChatId Unique identifier of the target sender chat
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#unbanchatsenderchat
     */
    public function unbanChatSenderChat(
        int|string $chatId,
        int $senderChatId,
    ): bool {
        return $this->call(new UnbanChatSenderChat(
            chatId: $chatId,
            senderChatId: $senderChatId,
        ));
    }

    /**
     * Use this method to set default chat permissions for all members. The bot must be an administrator in the group or a supergroup for this to work and must have the can_restrict_members administrator rights. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     * @param ChatPermissions $permissions A JSON-serialized object for new default chat permissions
     * @param bool|null $useIndependentChatPermissions Pass True if chat permissions are set independently. Otherwise, the can_send_other_messages and can_add_web_page_previews permissions will imply the can_send_messages, can_send_audios, can_send_documents, can_send_photos, can_send_videos, can_send_video_notes, and can_send_voice_notes permissions; the can_send_polls permission will imply the can_send_messages permission.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setchatpermissions
     */
    public function setChatPermissions(
        int|string $chatId,
        ChatPermissions $permissions,
        ?bool $useIndependentChatPermissions = null,
    ): bool {
        return $this->call(new SetChatPermissions(
            chatId: $chatId,
            permissions: $permissions,
            useIndependentChatPermissions: $useIndependentChatPermissions,
        ));
    }

    /**
     * Use this method to generate a new primary invite link for a chat; any previously generated primary link is revoked. The bot must be an administrator in the chat for this to work and must have the appropriate administrator rights. Returns the new invite link as String on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target channel in the format @username
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#exportchatinvitelink
     */
    public function exportChatInviteLink(
        int|string $chatId,
    ): string {
        return $this->call(new ExportChatInviteLink(
            chatId: $chatId,
        ));
    }

    /**
     * Use this method to create an additional invite link for a chat. The bot must be an administrator in the chat for this to work and must have the appropriate administrator rights. The link can be revoked using the method revokeChatInviteLink. Returns the new invite link as ChatInviteLink object.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target channel in the format @username
     * @param string|null $name Invite link name; 0-32 characters
     * @param int|null $expireDate Point in time (Unix timestamp) when the link will expire
     * @param int|null $memberLimit The maximum number of users that can be members of the chat simultaneously after joining the chat via this invite link; 1-99999
     * @param bool|null $createsJoinRequest True, if users joining the chat via the link need to be approved by chat administrators. If True, member_limit can't be specified.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#createchatinvitelink
     */
    public function createChatInviteLink(
        int|string $chatId,
        ?string $name = null,
        ?int $expireDate = null,
        ?int $memberLimit = null,
        ?bool $createsJoinRequest = null,
    ): ChatInviteLink {
        return $this->call(new CreateChatInviteLink(
            chatId: $chatId,
            name: $name,
            expireDate: $expireDate,
            memberLimit: $memberLimit,
            createsJoinRequest: $createsJoinRequest,
        ));
    }

    /**
     * Use this method to edit a non-primary invite link created by the bot. The bot must be an administrator in the chat for this to work and must have the appropriate administrator rights. Returns the edited invite link as a ChatInviteLink object.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target channel in the format @username
     * @param string $inviteLink The invite link to edit
     * @param string|null $name Invite link name; 0-32 characters
     * @param int|null $expireDate Point in time (Unix timestamp) when the link will expire
     * @param int|null $memberLimit The maximum number of users that can be members of the chat simultaneously after joining the chat via this invite link; 1-99999
     * @param bool|null $createsJoinRequest True, if users joining the chat via the link need to be approved by chat administrators. If True, member_limit can't be specified.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#editchatinvitelink
     */
    public function editChatInviteLink(
        int|string $chatId,
        string $inviteLink,
        ?string $name = null,
        ?int $expireDate = null,
        ?int $memberLimit = null,
        ?bool $createsJoinRequest = null,
    ): ChatInviteLink {
        return $this->call(new EditChatInviteLink(
            chatId: $chatId,
            inviteLink: $inviteLink,
            name: $name,
            expireDate: $expireDate,
            memberLimit: $memberLimit,
            createsJoinRequest: $createsJoinRequest,
        ));
    }

    /**
     * Use this method to create a subscription invite link for a channel chat. The bot must have the can_invite_users administrator rights. The link can be edited using the method editChatSubscriptionInviteLink or revoked using the method revokeChatInviteLink. Returns the new invite link as a ChatInviteLink object.
     *
     * @param int|string $chatId Unique identifier for the target channel chat or username of the target channel in the format @username
     * @param int $subscriptionPeriod The number of seconds the subscription will be active for before the next payment. Currently, it must always be 2592000 (30 days).
     * @param int $subscriptionPrice The amount of Telegram Stars a user must pay initially and after each subsequent subscription period to be a member of the chat; 1-10000
     * @param string|null $name Invite link name; 0-32 characters
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#createchatsubscriptioninvitelink
     */
    public function createChatSubscriptionInviteLink(
        int|string $chatId,
        int $subscriptionPeriod,
        int $subscriptionPrice,
        ?string $name = null,
    ): ChatInviteLink {
        return $this->call(new CreateChatSubscriptionInviteLink(
            chatId: $chatId,
            subscriptionPeriod: $subscriptionPeriod,
            subscriptionPrice: $subscriptionPrice,
            name: $name,
        ));
    }

    /**
     * Use this method to edit a subscription invite link created by the bot. The bot must have the can_invite_users administrator rights. Returns the edited invite link as a ChatInviteLink object.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target channel in the format @username
     * @param string $inviteLink The invite link to edit
     * @param string|null $name Invite link name; 0-32 characters
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#editchatsubscriptioninvitelink
     */
    public function editChatSubscriptionInviteLink(
        int|string $chatId,
        string $inviteLink,
        ?string $name = null,
    ): ChatInviteLink {
        return $this->call(new EditChatSubscriptionInviteLink(
            chatId: $chatId,
            inviteLink: $inviteLink,
            name: $name,
        ));
    }

    /**
     * Use this method to revoke an invite link created by the bot. If the primary link is revoked, a new link is automatically generated. The bot must be an administrator in the chat for this to work and must have the appropriate administrator rights. Returns the revoked invite link as ChatInviteLink object.
     *
     * @param int|string $chatId Unique identifier of the target chat or username of the target channel in the format @username
     * @param string $inviteLink The invite link to revoke
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#revokechatinvitelink
     */
    public function revokeChatInviteLink(
        int|string $chatId,
        string $inviteLink,
    ): ChatInviteLink {
        return $this->call(new RevokeChatInviteLink(
            chatId: $chatId,
            inviteLink: $inviteLink,
        ));
    }

    /**
     * Use this method to approve a chat join request. The bot must be an administrator in the chat for this to work and must have the can_invite_users administrator right. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target channel in the format @username
     * @param int $userId Unique identifier of the target user
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#approvechatjoinrequest
     */
    public function approveChatJoinRequest(
        int|string $chatId,
        int $userId,
    ): bool {
        return $this->call(new ApproveChatJoinRequest(
            chatId: $chatId,
            userId: $userId,
        ));
    }

    /**
     * Use this method to decline a chat join request. The bot must be an administrator in the chat for this to work and must have the can_invite_users administrator right. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target channel in the format @username
     * @param int $userId Unique identifier of the target user
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#declinechatjoinrequest
     */
    public function declineChatJoinRequest(
        int|string $chatId,
        int $userId,
    ): bool {
        return $this->call(new DeclineChatJoinRequest(
            chatId: $chatId,
            userId: $userId,
        ));
    }

    /**
     * Use this method to process a received chat join request query. Returns True on success.
     *
     * @param string $chatJoinRequestQueryId Unique identifier of the join request query
     * @param string $result Result of the query. Must be either "approve" to allow the user to join the chat, "decline" to disallow the user to join the chat, or "queue" to leave the decision to other administrators.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#answerchatjoinrequestquery
     */
    public function answerChatJoinRequestQuery(
        string $chatJoinRequestQueryId,
        string $result,
    ): bool {
        return $this->call(new AnswerChatJoinRequestQuery(
            chatJoinRequestQueryId: $chatJoinRequestQueryId,
            result: $result,
        ));
    }

    /**
     * Use this method to process a received chat join request query by showing a Mini App to the user before deciding the outcome. Call answerChatJoinRequestQuery to resolve the join request query based on the user interaction with the Mini App. Returns True on success.
     *
     * @param string $chatJoinRequestQueryId Unique identifier of the join request query
     * @param string $webAppUrl An HTTPS URL of a Web App to be opened with additional data as specified in Initializing Web Apps
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendchatjoinrequestwebapp
     */
    public function sendChatJoinRequestWebApp(
        string $chatJoinRequestQueryId,
        string $webAppUrl,
    ): bool {
        return $this->call(new SendChatJoinRequestWebApp(
            chatJoinRequestQueryId: $chatJoinRequestQueryId,
            webAppUrl: $webAppUrl,
        ));
    }

    /**
     * Use this method to set a new profile photo for the chat. Photos can't be changed for private chats. The bot must be an administrator in the chat for this to work and must have the appropriate administrator rights. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target channel in the format @username
     * @param InputFile $photo New chat photo, uploaded using multipart/form-data
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setchatphoto
     */
    public function setChatPhoto(
        int|string $chatId,
        InputFile $photo,
    ): bool {
        return $this->call(new SetChatPhoto(
            chatId: $chatId,
            photo: $photo,
        ));
    }

    /**
     * Use this method to delete a chat photo. Photos can't be changed for private chats. The bot must be an administrator in the chat for this to work and must have the appropriate administrator rights. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target channel in the format @username
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#deletechatphoto
     */
    public function deleteChatPhoto(
        int|string $chatId,
    ): bool {
        return $this->call(new DeleteChatPhoto(
            chatId: $chatId,
        ));
    }

    /**
     * Use this method to change the title of a chat. Titles can't be changed for private chats. The bot must be an administrator in the chat for this to work and must have the appropriate administrator rights. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target channel in the format @username
     * @param string $title New chat title, 1-128 characters
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setchattitle
     */
    public function setChatTitle(
        int|string $chatId,
        string $title,
    ): bool {
        return $this->call(new SetChatTitle(
            chatId: $chatId,
            title: $title,
        ));
    }

    /**
     * Use this method to change the description of a group, a supergroup or a channel. The bot must be an administrator in the chat for this to work and must have the appropriate administrator rights. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target channel in the format @username
     * @param string|null $description New chat description, 0-255 characters
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setchatdescription
     */
    public function setChatDescription(
        int|string $chatId,
        ?string $description = null,
    ): bool {
        return $this->call(new SetChatDescription(
            chatId: $chatId,
            description: $description,
        ));
    }

    /**
     * Use this method to add a message to the list of pinned messages in a chat. In private chats and channel direct messages chats, all non-service messages can be pinned. Conversely, the bot must be an administrator with the 'can_pin_messages' right or the 'can_edit_messages' right to pin messages in groups and channels respectively. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target channel in the format @username
     * @param int $messageId Identifier of a message to pin
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message will be pinned
     * @param bool|null $disableNotification Pass True if it is not necessary to send a notification to all chat members about the new pinned message. Notifications are always disabled in channels and private chats.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#pinchatmessage
     */
    public function pinChatMessage(
        int|string $chatId,
        int $messageId,
        ?string $businessConnectionId = null,
        ?bool $disableNotification = null,
    ): bool {
        return $this->call(new PinChatMessage(
            chatId: $chatId,
            messageId: $messageId,
            businessConnectionId: $businessConnectionId,
            disableNotification: $disableNotification,
        ));
    }

    /**
     * Use this method to remove a message from the list of pinned messages in a chat. In private chats and channel direct messages chats, all messages can be unpinned. Conversely, the bot must be an administrator with the 'can_pin_messages' right or the 'can_edit_messages' right to unpin messages in groups and channels respectively. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target channel in the format @username
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message will be unpinned
     * @param int|null $messageId Identifier of the message to unpin. Required if business_connection_id is specified. If not specified, the most recent pinned message (by sending date) will be unpinned.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#unpinchatmessage
     */
    public function unpinChatMessage(
        int|string $chatId,
        ?string $businessConnectionId = null,
        ?int $messageId = null,
    ): bool {
        return $this->call(new UnpinChatMessage(
            chatId: $chatId,
            businessConnectionId: $businessConnectionId,
            messageId: $messageId,
        ));
    }

    /**
     * Use this method to clear the list of pinned messages in a chat. In private chats and channel direct messages chats, no additional rights are required to unpin all pinned messages. Conversely, the bot must be an administrator with the 'can_pin_messages' right or the 'can_edit_messages' right to unpin all pinned messages in groups and channels respectively. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target channel in the format @username
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#unpinallchatmessages
     */
    public function unpinAllChatMessages(
        int|string $chatId,
    ): bool {
        return $this->call(new UnpinAllChatMessages(
            chatId: $chatId,
        ));
    }

    /**
     * Use this method for your bot to leave a group, supergroup or channel. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup or channel in the format @username. Channel direct messages chats aren't supported; leave the corresponding channel instead.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#leavechat
     */
    public function leaveChat(
        int|string $chatId,
    ): bool {
        return $this->call(new LeaveChat(
            chatId: $chatId,
        ));
    }

    /**
     * Use this method to get up-to-date information about the chat. Returns a ChatFullInfo object on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup or channel in the format @username
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getchat
     */
    public function getChat(
        int|string $chatId,
    ): ChatFullInfo {
        return $this->call(new GetChat(
            chatId: $chatId,
        ));
    }

    /**
     * Use this method to get a list of administrators in a chat. Returns an Array of ChatMember objects.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup or channel in the format @username
     * @param bool|null $returnBots Pass True to additionally receive all bots that are administrators of the chat. By default, bots other than the current bot are omitted.
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<ChatMember>
     *
     * @see https://core.telegram.org/bots/api#getchatadministrators
     */
    public function getChatAdministrators(
        int|string $chatId,
        ?bool $returnBots = null,
    ): array {
        return $this->call(new GetChatAdministrators(
            chatId: $chatId,
            returnBots: $returnBots,
        ));
    }

    /**
     * Use this method to get the number of members in a chat. Returns Integer on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup or channel in the format @username
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getchatmembercount
     */
    public function getChatMemberCount(
        int|string $chatId,
    ): int {
        return $this->call(new GetChatMemberCount(
            chatId: $chatId,
        ));
    }

    /**
     * Use this method to get information about a member of a chat. The method is only guaranteed to work for other users if the bot is an administrator in the chat. Returns a ChatMember object on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup or channel in the format @username
     * @param int $userId Unique identifier of the target user
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getchatmember
     */
    public function getChatMember(
        int|string $chatId,
        int $userId,
    ): ChatMember {
        return $this->call(new GetChatMember(
            chatId: $chatId,
            userId: $userId,
        ));
    }

    /**
     * Use this method to get the list of backdrops, which can be used as the background of a theme of the screen for sharing a link to a user or a chat. Requires no parameters. Returns a ChatShareThemeBackdrops object.
     *
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getchatsharethemebackdrops
     */
    public function getChatShareThemeBackdrops(): ChatShareThemeBackdrops
    {
        return $this->call(new GetChatShareThemeBackdrops());
    }

    /**
     * Use this method to get the last messages from the personal chat (i.e., the chat currently added to their profile) of a given user. On success, an Array of Message objects is returned.
     *
     * @param int $userId Unique identifier for the target user
     * @param int $limit The maximum number of messages to return; 1-20
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<Message>
     *
     * @see https://core.telegram.org/bots/api#getuserpersonalchatmessages
     */
    public function getUserPersonalChatMessages(
        int $userId,
        int $limit,
    ): array {
        return $this->call(new GetUserPersonalChatMessages(
            userId: $userId,
            limit: $limit,
        ));
    }

    /**
     * Use this method to set a new group sticker set for a supergroup. The bot must be an administrator in the chat for this to work and must have the appropriate administrator rights. Use the field can_set_sticker_set optionally returned in getChat requests to check if the bot can use this method. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     * @param string $stickerSetName Name of the sticker set to be set as the group sticker set
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setchatstickerset
     */
    public function setChatStickerSet(
        int|string $chatId,
        string $stickerSetName,
    ): bool {
        return $this->call(new SetChatStickerSet(
            chatId: $chatId,
            stickerSetName: $stickerSetName,
        ));
    }

    /**
     * Use this method to delete a group sticker set from a supergroup. The bot must be an administrator in the chat for this to work and must have the appropriate administrator rights. Use the field can_set_sticker_set optionally returned in getChat requests to check if the bot can use this method. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#deletechatstickerset
     */
    public function deleteChatStickerSet(
        int|string $chatId,
    ): bool {
        return $this->call(new DeleteChatStickerSet(
            chatId: $chatId,
        ));
    }

    /**
     * Use this method to get custom emoji stickers, which can be used as a forum topic icon by any user. Requires no parameters. Returns an Array of Sticker objects.
     *
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<Sticker>
     *
     * @see https://core.telegram.org/bots/api#getforumtopiciconstickers
     */
    public function getForumTopicIconStickers(): array
    {
        return $this->call(new GetForumTopicIconStickers());
    }

    /**
     * Use this method to create a topic in a forum supergroup chat or a private chat with a user. In the case of a supergroup chat the bot must be an administrator in the chat for this to work and must have the can_manage_topics administrator right. In the case of a private chat, a link to the topic can be created in the format https://t.me/<bot_username>/<message_thread_id>; the link opens the topic only for the user. Returns information about the created topic as a ForumTopic object.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     * @param string $name Topic name, 1-128 characters
     * @param int|null $iconColor Color of the topic icon in RGB format. Currently, must be one of 7322096 (0x6FB9F0), 16766590 (0xFFD67E), 13338331 (0xCB86DB), 9367192 (0x8EEE98), 16749490 (0xFF93B2), or 16478047 (0xFB6F5F).
     * @param string|null $iconCustomEmojiId Unique identifier of the custom emoji shown as the topic icon. Use getForumTopicIconStickers to get all allowed custom emoji identifiers.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#createforumtopic
     */
    public function createForumTopic(
        int|string $chatId,
        string $name,
        ?int $iconColor = null,
        ?string $iconCustomEmojiId = null,
    ): ForumTopic {
        return $this->call(new CreateForumTopic(
            chatId: $chatId,
            name: $name,
            iconColor: $iconColor,
            iconCustomEmojiId: $iconCustomEmojiId,
        ));
    }

    /**
     * Use this method to edit name and icon of a topic in a forum supergroup chat or a private chat with a user. In the case of a supergroup chat the bot must be an administrator in the chat for this to work and must have the can_manage_topics administrator rights, unless it is the creator of the topic. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     * @param int $messageThreadId Unique identifier for the target message thread of the forum topic
     * @param string|null $name New topic name, 0-128 characters. If not specified or empty, the current name of the topic will be kept.
     * @param string|null $iconCustomEmojiId New unique identifier of the custom emoji shown as the topic icon. Use getForumTopicIconStickers to get all allowed custom emoji identifiers. Pass an empty string to remove the icon. If not specified, the current icon will be kept.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#editforumtopic
     */
    public function editForumTopic(
        int|string $chatId,
        int $messageThreadId,
        ?string $name = null,
        ?string $iconCustomEmojiId = null,
    ): bool {
        return $this->call(new EditForumTopic(
            chatId: $chatId,
            messageThreadId: $messageThreadId,
            name: $name,
            iconCustomEmojiId: $iconCustomEmojiId,
        ));
    }

    /**
     * Use this method to close an open topic in a forum supergroup chat. The bot must be an administrator in the chat for this to work and must have the can_manage_topics administrator rights, unless it is the creator of the topic. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     * @param int $messageThreadId Unique identifier for the target message thread of the forum topic
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#closeforumtopic
     */
    public function closeForumTopic(
        int|string $chatId,
        int $messageThreadId,
    ): bool {
        return $this->call(new CloseForumTopic(
            chatId: $chatId,
            messageThreadId: $messageThreadId,
        ));
    }

    /**
     * Use this method to reopen a closed topic in a forum supergroup chat. The bot must be an administrator in the chat for this to work and must have the can_manage_topics administrator rights, unless it is the creator of the topic. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     * @param int $messageThreadId Unique identifier for the target message thread of the forum topic
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#reopenforumtopic
     */
    public function reopenForumTopic(
        int|string $chatId,
        int $messageThreadId,
    ): bool {
        return $this->call(new ReopenForumTopic(
            chatId: $chatId,
            messageThreadId: $messageThreadId,
        ));
    }

    /**
     * Use this method to delete a forum topic along with all its messages in a forum supergroup chat or a private chat with a user. In the case of a supergroup chat the bot must be an administrator in the chat for this to work and must have the can_delete_messages administrator rights. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     * @param int $messageThreadId Unique identifier for the target message thread of the forum topic
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#deleteforumtopic
     */
    public function deleteForumTopic(
        int|string $chatId,
        int $messageThreadId,
    ): bool {
        return $this->call(new DeleteForumTopic(
            chatId: $chatId,
            messageThreadId: $messageThreadId,
        ));
    }

    /**
     * Use this method to clear the list of pinned messages in a forum topic in a forum supergroup chat or a private chat with a user. In the case of a supergroup chat the bot must be an administrator in the chat for this to work and must have the can_pin_messages administrator right in the supergroup. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     * @param int $messageThreadId Unique identifier for the target message thread of the forum topic
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#unpinallforumtopicmessages
     */
    public function unpinAllForumTopicMessages(
        int|string $chatId,
        int $messageThreadId,
    ): bool {
        return $this->call(new UnpinAllForumTopicMessages(
            chatId: $chatId,
            messageThreadId: $messageThreadId,
        ));
    }

    /**
     * Use this method to edit the name of the 'General' topic in a forum supergroup chat. The bot must be an administrator in the chat for this to work and must have the can_manage_topics administrator rights. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     * @param string $name New topic name, 1-128 characters
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#editgeneralforumtopic
     */
    public function editGeneralForumTopic(
        int|string $chatId,
        string $name,
    ): bool {
        return $this->call(new EditGeneralForumTopic(
            chatId: $chatId,
            name: $name,
        ));
    }

    /**
     * Use this method to close an open 'General' topic in a forum supergroup chat. The bot must be an administrator in the chat for this to work and must have the can_manage_topics administrator rights. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#closegeneralforumtopic
     */
    public function closeGeneralForumTopic(
        int|string $chatId,
    ): bool {
        return $this->call(new CloseGeneralForumTopic(
            chatId: $chatId,
        ));
    }

    /**
     * Use this method to reopen a closed 'General' topic in a forum supergroup chat. The bot must be an administrator in the chat for this to work and must have the can_manage_topics administrator rights. The topic will be automatically unhidden if it was hidden. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#reopengeneralforumtopic
     */
    public function reopenGeneralForumTopic(
        int|string $chatId,
    ): bool {
        return $this->call(new ReopenGeneralForumTopic(
            chatId: $chatId,
        ));
    }

    /**
     * Use this method to hide the 'General' topic in a forum supergroup chat. The bot must be an administrator in the chat for this to work and must have the can_manage_topics administrator rights. The topic will be automatically closed if it was open. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#hidegeneralforumtopic
     */
    public function hideGeneralForumTopic(
        int|string $chatId,
    ): bool {
        return $this->call(new HideGeneralForumTopic(
            chatId: $chatId,
        ));
    }

    /**
     * Use this method to unhide the 'General' topic in a forum supergroup chat. The bot must be an administrator in the chat for this to work and must have the can_manage_topics administrator rights. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#unhidegeneralforumtopic
     */
    public function unhideGeneralForumTopic(
        int|string $chatId,
    ): bool {
        return $this->call(new UnhideGeneralForumTopic(
            chatId: $chatId,
        ));
    }

    /**
     * Use this method to clear the list of pinned messages in a General forum topic. The bot must be an administrator in the chat for this to work and must have the can_pin_messages administrator right in the supergroup. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#unpinallgeneralforumtopicmessages
     */
    public function unpinAllGeneralForumTopicMessages(
        int|string $chatId,
    ): bool {
        return $this->call(new UnpinAllGeneralForumTopicMessages(
            chatId: $chatId,
        ));
    }

    /**
     * Use this method to send answers to callback queries sent from inline keyboards or rich messages. The answer will be displayed to the user as a notification at the top of the chat screen or as an alert. On success, True is returned.
     *
     * @param string $callbackQueryId Unique identifier for the query to be answered
     * @param string|null $text Text of the notification. If not specified, nothing will be shown to the user, 0-200 characters.
     * @param bool|null $showAlert If True, an alert will be shown by the client instead of a notification at the top of the chat screen. Defaults to False.
     * @param string|null $url URL that will be opened by the user's client. If you have created a Game and accepted the conditions via @BotFather, specify the URL that opens your game - note that this will only work if the query comes from a callback_game button. Otherwise, you may use links like t.me/your_bot?start=XXXX that open your bot with a parameter.
     * @param int|null $cacheTime The maximum amount of time in seconds that the result of the callback query may be cached client-side. Defaults to 0.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#answercallbackquery
     */
    public function answerCallbackQuery(
        string $callbackQueryId,
        ?string $text = null,
        ?bool $showAlert = null,
        ?string $url = null,
        ?int $cacheTime = null,
    ): bool {
        return $this->call(new AnswerCallbackQuery(
            callbackQueryId: $callbackQueryId,
            text: $text,
            showAlert: $showAlert,
            url: $url,
            cacheTime: $cacheTime,
        ));
    }

    /**
     * Use this method to send an answer to a query from a widget. The query must be answered within 15 seconds. The answer is received only by the widget that sent the query and doesn't change data of the widget; use editMessageWidgetData or editSharedWidgetData to change it. On success, True is returned.
     *
     * @param string $widgetQueryId Unique identifier for the query to be answered
     * @param string|null $data Data to be returned to the widget, 0-1024 bytes
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#answerwidgetquery
     */
    public function answerWidgetQuery(
        string $widgetQueryId,
        ?string $data = null,
    ): bool {
        return $this->call(new AnswerWidgetQuery(
            widgetQueryId: $widgetQueryId,
            data: $data,
        ));
    }

    /**
     * Use this method to reply to a received guest message. On success, a SentGuestMessage object is returned.
     *
     * @param string $guestQueryId Unique identifier for the query to be answered
     * @param InlineQueryResult $result A JSON-serialized object describing the message to be sent
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#answerguestquery
     */
    public function answerGuestQuery(
        string $guestQueryId,
        InlineQueryResult $result,
    ): SentGuestMessage {
        return $this->call(new AnswerGuestQuery(
            guestQueryId: $guestQueryId,
            result: $result,
        ));
    }

    /**
     * Use this method to get the list of boosts added to a chat by a user. Requires administrator rights in the chat. Returns a UserChatBoosts object.
     *
     * @param int|string $chatId Unique identifier for the chat or username of the channel in the format @username
     * @param int $userId Unique identifier of the target user
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getuserchatboosts
     */
    public function getUserChatBoosts(
        int|string $chatId,
        int $userId,
    ): UserChatBoosts {
        return $this->call(new GetUserChatBoosts(
            chatId: $chatId,
            userId: $userId,
        ));
    }

    /**
     * Use this method to get information about the connection of the bot with a business account. Returns a BusinessConnection object on success.
     *
     * @param string $businessConnectionId Unique identifier of the business connection
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getbusinessconnection
     */
    public function getBusinessConnection(
        string $businessConnectionId,
    ): BusinessConnection {
        return $this->call(new GetBusinessConnection(
            businessConnectionId: $businessConnectionId,
        ));
    }

    /**
     * Use this method to get the token of a managed bot. Returns the token as String on success.
     *
     * @param int $userId User identifier of the managed bot whose token will be returned
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getmanagedbottoken
     */
    public function getManagedBotToken(
        int $userId,
    ): string {
        return $this->call(new GetManagedBotToken(
            userId: $userId,
        ));
    }

    /**
     * Use this method to revoke the current token of a managed bot and generate a new one. Returns the new token as String on success.
     *
     * @param int $userId User identifier of the managed bot whose token will be replaced
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#replacemanagedbottoken
     */
    public function replaceManagedBotToken(
        int $userId,
    ): string {
        return $this->call(new ReplaceManagedBotToken(
            userId: $userId,
        ));
    }

    /**
     * Use this method to get the access settings of a managed bot. Returns a BotAccessSettings object on success.
     *
     * @param int $userId User identifier of the managed bot whose access settings will be returned
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getmanagedbotaccesssettings
     */
    public function getManagedBotAccessSettings(
        int $userId,
    ): BotAccessSettings {
        return $this->call(new GetManagedBotAccessSettings(
            userId: $userId,
        ));
    }

    /**
     * Use this method to change the access settings of a managed bot. Returns True on success.
     *
     * @param int $userId User identifier of the managed bot whose access settings will be changed
     * @param bool $isAccessRestricted Pass True if only selected users can access the bot. The bot's owner can always access it.
     * @param list<int>|null $addedUserIds A JSON-serialized list of up to 10 identifiers of users who will have access to the bot in addition to its owner. Ignored if is_access_restricted is False.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setmanagedbotaccesssettings
     */
    public function setManagedBotAccessSettings(
        int $userId,
        bool $isAccessRestricted,
        ?array $addedUserIds = null,
    ): bool {
        return $this->call(new SetManagedBotAccessSettings(
            userId: $userId,
            isAccessRestricted: $isAccessRestricted,
            addedUserIds: $addedUserIds,
        ));
    }

    /**
     * Use this method to change settings of the bot. Settings that aren't specified remain unchanged. Returns True on success.
     *
     * @param bool|null $supportsInlineQueries Pass True to enable inline mode for the bot or False to disable it
     * @param string|null $inlineQueryPlaceholder New placeholder for inline queries, which is shown in the input field after the bot's username. Pass an empty string to use the default placeholder.
     * @param bool|null $needsInlineQueryLocation Pass True to request the location of the user with every inline query to the bot or False to stop requesting it
     * @param int|null $inlineFeedbackShareDenominator Denominator of the share of chosen inline results received by the bot; the bot receives 1 out of inline_feedback_share_denominator chosen results. Must be one of 1, 10, 100, or 1000. Pass 0 to stop receiving chosen inline results.
     * @param bool|null $canJoinGroups Pass True to allow adding the bot to groups or False to disallow it
     * @param bool|null $canReadAllGroupMessages Pass True to disable privacy mode for the bot or False to enable it
     * @param bool|null $canConnectToBusiness Pass True to allow connecting the bot to user accounts to manage them or False to disallow it
     * @param bool|null $canManageBots Pass True to allow creating other bots that will be controlled by the bot or False to disallow it
     * @param bool|null $supportsGuestQueries Pass True to allow guest queries to the bot from chats it isn't a member of or False to disallow them
     * @param bool|null $supportsJoinRequestQueries Pass True to allow assigning the bot to process join request queries or False to disallow it
     * @param bool|null $hasTopicsEnabled Pass True to enable forum topic mode in private chats with the bot or False to disable it
     * @param bool|null $allowsUsersToCreateTopics Pass True to allow users to create and delete topics in private chats with the bot or False to disallow it
     * @param bool|null $hasTopicSidebar Pass True to show topics in private chats with the bot in a sidebar or False to stop showing them in a sidebar
     * @param bool|null $canCommunicateWithBots Pass True to allow the bot to communicate with other bots in groups, private chats, and through business accounts or False to disallow it
     * @param string|null $callbackQueryMode Mode in which the bot receives callback queries from buttons in messages sent by the bot. Must be one of "default" (the field message is always used and contains an InaccessibleMessage if the message is inaccessible to the bot), "auto" (the field inline_message_id is used instead of the field message if the message is inaccessible to the bot; the field message can still contain an inaccessible message if the message has just been deleted), or "inline" (the field inline_message_id is always used instead of the field message).
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setmysettings
     */
    public function setMySettings(
        ?bool $supportsInlineQueries = null,
        ?string $inlineQueryPlaceholder = null,
        ?bool $needsInlineQueryLocation = null,
        ?int $inlineFeedbackShareDenominator = null,
        ?bool $canJoinGroups = null,
        ?bool $canReadAllGroupMessages = null,
        ?bool $canConnectToBusiness = null,
        ?bool $canManageBots = null,
        ?bool $supportsGuestQueries = null,
        ?bool $supportsJoinRequestQueries = null,
        ?bool $hasTopicsEnabled = null,
        ?bool $allowsUsersToCreateTopics = null,
        ?bool $hasTopicSidebar = null,
        ?bool $canCommunicateWithBots = null,
        ?string $callbackQueryMode = null,
    ): bool {
        return $this->call(new SetMySettings(
            supportsInlineQueries: $supportsInlineQueries,
            inlineQueryPlaceholder: $inlineQueryPlaceholder,
            needsInlineQueryLocation: $needsInlineQueryLocation,
            inlineFeedbackShareDenominator: $inlineFeedbackShareDenominator,
            canJoinGroups: $canJoinGroups,
            canReadAllGroupMessages: $canReadAllGroupMessages,
            canConnectToBusiness: $canConnectToBusiness,
            canManageBots: $canManageBots,
            supportsGuestQueries: $supportsGuestQueries,
            supportsJoinRequestQueries: $supportsJoinRequestQueries,
            hasTopicsEnabled: $hasTopicsEnabled,
            allowsUsersToCreateTopics: $allowsUsersToCreateTopics,
            hasTopicSidebar: $hasTopicSidebar,
            canCommunicateWithBots: $canCommunicateWithBots,
            callbackQueryMode: $callbackQueryMode,
        ));
    }

    /**
     * Use this method to change the list of the bot's commands. See this manual for more details about bot commands. Returns True on success.
     *
     * @param list<BotCommand> $commands A JSON-serialized list of bot commands to be set as the list of the bot's commands. At most 100 commands can be specified.
     * @param BotCommandScope|null $scope A JSON-serialized object, describing scope of users for which the commands are relevant. Defaults to BotCommandScopeDefault.
     * @param string|null $languageCode A two-letter ISO 639-1 language code. If empty, commands will be applied to all users from the given scope, for whose language there are no dedicated commands.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setmycommands
     */
    public function setMyCommands(
        array $commands,
        ?BotCommandScope $scope = null,
        ?string $languageCode = null,
    ): bool {
        return $this->call(new SetMyCommands(
            commands: $commands,
            scope: $scope,
            languageCode: $languageCode,
        ));
    }

    /**
     * Use this method to delete the list of the bot's commands for the given scope and user language. After deletion, higher level commands will be shown to affected users. Returns True on success.
     *
     * @param BotCommandScope|null $scope A JSON-serialized object, describing scope of users for which the commands are relevant. Defaults to BotCommandScopeDefault.
     * @param string|null $languageCode A two-letter ISO 639-1 language code. If empty, commands will be applied to all users from the given scope, for whose language there are no dedicated commands.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#deletemycommands
     */
    public function deleteMyCommands(
        ?BotCommandScope $scope = null,
        ?string $languageCode = null,
    ): bool {
        return $this->call(new DeleteMyCommands(
            scope: $scope,
            languageCode: $languageCode,
        ));
    }

    /**
     * Use this method to get the current list of the bot's commands for the given scope and user language. Returns an Array of BotCommand objects. If commands aren't set, an empty list is returned.
     *
     * @param BotCommandScope|null $scope A JSON-serialized object, describing scope of users. Defaults to BotCommandScopeDefault.
     * @param string|null $languageCode A two-letter ISO 639-1 language code or an empty string
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<BotCommand>
     *
     * @see https://core.telegram.org/bots/api#getmycommands
     */
    public function getMyCommands(
        ?BotCommandScope $scope = null,
        ?string $languageCode = null,
    ): array {
        return $this->call(new GetMyCommands(
            scope: $scope,
            languageCode: $languageCode,
        ));
    }

    /**
     * Use this method to change the bot's name. Returns True on success.
     *
     * @param string|null $name New bot name; 0-64 characters. Pass an empty string to remove the dedicated name for the given language.
     * @param string|null $languageCode A two-letter ISO 639-1 language code. If empty, the name will be shown to all users for whose language there is no dedicated name.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setmyname
     */
    public function setMyName(
        ?string $name = null,
        ?string $languageCode = null,
    ): bool {
        return $this->call(new SetMyName(
            name: $name,
            languageCode: $languageCode,
        ));
    }

    /**
     * Use this method to get the current bot name for the given user language. Returns BotName on success.
     *
     * @param string|null $languageCode A two-letter ISO 639-1 language code or an empty string
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getmyname
     */
    public function getMyName(
        ?string $languageCode = null,
    ): BotName {
        return $this->call(new GetMyName(
            languageCode: $languageCode,
        ));
    }

    /**
     * Use this method to change the bot's description, which is shown in the chat with the bot if the chat is empty. Returns True on success.
     *
     * @param string|null $description New bot description; 0-512 characters. Pass an empty string to remove the dedicated description for the given language.
     * @param string|null $languageCode A two-letter ISO 639-1 language code. If empty, the description will be applied to all users for whose language there is no dedicated description.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setmydescription
     */
    public function setMyDescription(
        ?string $description = null,
        ?string $languageCode = null,
    ): bool {
        return $this->call(new SetMyDescription(
            description: $description,
            languageCode: $languageCode,
        ));
    }

    /**
     * Use this method to get the current bot description for the given user language. Returns BotDescription on success.
     *
     * @param string|null $languageCode A two-letter ISO 639-1 language code or an empty string
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getmydescription
     */
    public function getMyDescription(
        ?string $languageCode = null,
    ): BotDescription {
        return $this->call(new GetMyDescription(
            languageCode: $languageCode,
        ));
    }

    /**
     * Use this method to change the bot's short description, which is shown on the bot's profile page and is sent together with the link when users share the bot. Returns True on success.
     *
     * @param string|null $shortDescription New short description for the bot; 0-120 characters. Pass an empty string to remove the dedicated short description for the given language.
     * @param string|null $languageCode A two-letter ISO 639-1 language code. If empty, the short description will be applied to all users for whose language there is no dedicated short description.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setmyshortdescription
     */
    public function setMyShortDescription(
        ?string $shortDescription = null,
        ?string $languageCode = null,
    ): bool {
        return $this->call(new SetMyShortDescription(
            shortDescription: $shortDescription,
            languageCode: $languageCode,
        ));
    }

    /**
     * Use this method to get the current bot short description for the given user language. Returns BotShortDescription on success.
     *
     * @param string|null $languageCode A two-letter ISO 639-1 language code or an empty string
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getmyshortdescription
     */
    public function getMyShortDescription(
        ?string $languageCode = null,
    ): BotShortDescription {
        return $this->call(new GetMyShortDescription(
            languageCode: $languageCode,
        ));
    }

    /**
     * Changes the profile photo of the bot. Returns True on success.
     *
     * @param InputProfilePhoto $photo The new profile photo to set
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setmyprofilephoto
     */
    public function setMyProfilePhoto(
        InputProfilePhoto $photo,
    ): bool {
        return $this->call(new SetMyProfilePhoto(
            photo: $photo,
        ));
    }

    /**
     * Removes the profile photo of the bot. Requires no parameters. Returns True on success.
     *
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#removemyprofilephoto
     */
    public function removeMyProfilePhoto(): bool
    {
        return $this->call(new RemoveMyProfilePhoto());
    }

    /**
     * Use this method to change the bot's menu button in a private chat, or the default menu button. Returns True on success.
     *
     * @param int|null $chatId Unique identifier for the target private chat. If not specified, the bot's default menu button will be changed.
     * @param MenuButton|null $menuButton A JSON-serialized object for the bot's new menu button. Defaults to MenuButtonDefault.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setchatmenubutton
     */
    public function setChatMenuButton(
        ?int $chatId = null,
        ?MenuButton $menuButton = null,
    ): bool {
        return $this->call(new SetChatMenuButton(
            chatId: $chatId,
            menuButton: $menuButton,
        ));
    }

    /**
     * Use this method to get the current value of the bot's menu button in a private chat, or the default menu button. Returns MenuButton on success.
     *
     * @param int|null $chatId Unique identifier for the target private chat. If not specified, the bot's default menu button will be returned.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getchatmenubutton
     */
    public function getChatMenuButton(
        ?int $chatId = null,
    ): MenuButton {
        return $this->call(new GetChatMenuButton(
            chatId: $chatId,
        ));
    }

    /**
     * Use this method to change the default administrator rights requested by the bot when it's added as an administrator to groups or channels. These rights will be suggested to users, but they are free to modify the list before adding the bot. Returns True on success.
     *
     * @param ChatAdministratorRights|null $rights A JSON-serialized object describing new default administrator rights. If not specified, the default administrator rights will be cleared.
     * @param bool|null $forChannels Pass True to change the default administrator rights of the bot in channels. Otherwise, the default administrator rights of the bot for groups and supergroups will be changed.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setmydefaultadministratorrights
     */
    public function setMyDefaultAdministratorRights(
        ?ChatAdministratorRights $rights = null,
        ?bool $forChannels = null,
    ): bool {
        return $this->call(new SetMyDefaultAdministratorRights(
            rights: $rights,
            forChannels: $forChannels,
        ));
    }

    /**
     * Use this method to get the current default administrator rights of the bot. Returns ChatAdministratorRights on success.
     *
     * @param bool|null $forChannels Pass True to get default administrator rights of the bot in channels. Otherwise, default administrator rights of the bot for groups and supergroups will be returned.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getmydefaultadministratorrights
     */
    public function getMyDefaultAdministratorRights(
        ?bool $forChannels = null,
    ): ChatAdministratorRights {
        return $this->call(new GetMyDefaultAdministratorRights(
            forChannels: $forChannels,
        ));
    }

    /**
     * Returns the list of gifts that can be sent by the bot to users and channel chats. Requires no parameters. Returns a Gifts object.
     *
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getavailablegifts
     */
    public function getAvailableGifts(): Gifts
    {
        return $this->call(new GetAvailableGifts());
    }

    /**
     * Sends a gift to the given user or channel chat. The gift can't be converted to Telegram Stars by the receiver. Returns True on success.
     *
     * @param string $giftId Identifier of the gift; limited gifts can't be sent to channel chats
     * @param int|null $userId Required if chat_id is not specified. Unique identifier of the target user who will receive the gift.
     * @param int|string|null $chatId Required if user_id is not specified. Unique identifier for the chat that will receive the gift or username of the channel in the format @username.
     * @param bool|null $payForUpgrade Pass True to pay for the gift upgrade from the bot's balance, thereby making the upgrade free for the receiver
     * @param string|null $text Text that will be shown along with the gift; 0-128 characters
     * @param string|null $textParseMode Mode for parsing entities in the text. See formatting options for more details. Entities other than "bold", "italic", "underline", "strikethrough", "spoiler", "custom_emoji", and "date_time" are ignored.
     * @param list<MessageEntity>|null $textEntities A JSON-serialized list of special entities that appear in the gift text. It can be specified instead of text_parse_mode. Entities other than "bold", "italic", "underline", "strikethrough", "spoiler", "custom_emoji", and "date_time" are ignored.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendgift
     */
    public function sendGift(
        string $giftId,
        ?int $userId = null,
        int|string|null $chatId = null,
        ?bool $payForUpgrade = null,
        ?string $text = null,
        ?string $textParseMode = null,
        ?array $textEntities = null,
    ): bool {
        return $this->call(new SendGift(
            giftId: $giftId,
            userId: $userId,
            chatId: $chatId,
            payForUpgrade: $payForUpgrade,
            text: $text,
            textParseMode: $textParseMode,
            textEntities: $textEntities,
        ));
    }

    /**
     * Gifts a Telegram Premium subscription to the given user. Returns True on success.
     *
     * @param int $userId Unique identifier of the target user who will receive a Telegram Premium subscription
     * @param int $monthCount Number of months the Telegram Premium subscription will be active for the user; must be one of 3, 6, or 12
     * @param int $starCount Number of Telegram Stars to pay for the Telegram Premium subscription; must be 1000 for 3 months, 1500 for 6 months, and 2500 for 12 months
     * @param string|null $text Text that will be shown along with the service message about the subscription; 0-128 characters
     * @param string|null $textParseMode Mode for parsing entities in the text. See formatting options for more details. Entities other than "bold", "italic", "underline", "strikethrough", "spoiler", "custom_emoji", and "date_time" are ignored.
     * @param list<MessageEntity>|null $textEntities A JSON-serialized list of special entities that appear in the gift text. It can be specified instead of text_parse_mode. Entities other than "bold", "italic", "underline", "strikethrough", "spoiler", "custom_emoji", and "date_time" are ignored.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#giftpremiumsubscription
     */
    public function giftPremiumSubscription(
        int $userId,
        int $monthCount,
        int $starCount,
        ?string $text = null,
        ?string $textParseMode = null,
        ?array $textEntities = null,
    ): bool {
        return $this->call(new GiftPremiumSubscription(
            userId: $userId,
            monthCount: $monthCount,
            starCount: $starCount,
            text: $text,
            textParseMode: $textParseMode,
            textEntities: $textEntities,
        ));
    }

    /**
     * Verifies a user on behalf of the organization which is represented by the bot. Returns True on success.
     *
     * @param int $userId Unique identifier of the target user
     * @param string|null $customDescription Custom description for the verification; 0-70 characters. Must be empty if the organization isn't allowed to provide a custom verification description.
     * @param string|null $customDescriptionParseMode Mode for parsing entities in the custom description. See formatting options for more details. Only "text_link" entities are supported.
     * @param list<MessageEntity>|null $customDescriptionEntities A JSON-serialized list of special entities that appear in the custom description, which can be specified instead of custom_description_parse_mode. Only "text_link" entities are supported.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#verifyuser
     */
    public function verifyUser(
        int $userId,
        ?string $customDescription = null,
        ?string $customDescriptionParseMode = null,
        ?array $customDescriptionEntities = null,
    ): bool {
        return $this->call(new VerifyUser(
            userId: $userId,
            customDescription: $customDescription,
            customDescriptionParseMode: $customDescriptionParseMode,
            customDescriptionEntities: $customDescriptionEntities,
        ));
    }

    /**
     * Verifies a chat on behalf of the organization which is represented by the bot. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username. Channel direct messages chats can't be verified.
     * @param string|null $customDescription Custom description for the verification; 0-70 characters. Must be empty if the organization isn't allowed to provide a custom verification description.
     * @param string|null $customDescriptionParseMode Mode for parsing entities in the custom description. See formatting options for more details. Only "text_link" entities are supported.
     * @param list<MessageEntity>|null $customDescriptionEntities A JSON-serialized list of special entities that appear in the custom description, which can be specified instead of custom_description_parse_mode. Only "text_link" entities are supported.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#verifychat
     */
    public function verifyChat(
        int|string $chatId,
        ?string $customDescription = null,
        ?string $customDescriptionParseMode = null,
        ?array $customDescriptionEntities = null,
    ): bool {
        return $this->call(new VerifyChat(
            chatId: $chatId,
            customDescription: $customDescription,
            customDescriptionParseMode: $customDescriptionParseMode,
            customDescriptionEntities: $customDescriptionEntities,
        ));
    }

    /**
     * Removes verification from a user who is currently verified on behalf of the organization represented by the bot. Returns True on success.
     *
     * @param int $userId Unique identifier of the target user
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#removeuserverification
     */
    public function removeUserVerification(
        int $userId,
    ): bool {
        return $this->call(new RemoveUserVerification(
            userId: $userId,
        ));
    }

    /**
     * Removes verification from a chat that is currently verified on behalf of the organization represented by the bot. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target bot or channel in the format @username
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#removechatverification
     */
    public function removeChatVerification(
        int|string $chatId,
    ): bool {
        return $this->call(new RemoveChatVerification(
            chatId: $chatId,
        ));
    }

    /**
     * Marks incoming message as read on behalf of a business account. Requires the can_read_messages business bot right. Returns True on success.
     *
     * @param string $businessConnectionId Unique identifier of the business connection on behalf of which to read the message
     * @param int $chatId Unique identifier of the chat in which the message was received. The chat must have been active in the last 24 hours.
     * @param int $messageId Unique identifier of the message to mark as read
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#readbusinessmessage
     */
    public function readBusinessMessage(
        string $businessConnectionId,
        int $chatId,
        int $messageId,
    ): bool {
        return $this->call(new ReadBusinessMessage(
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageId: $messageId,
        ));
    }

    /**
     * Delete messages on behalf of a business account. Requires the can_delete_sent_messages business bot right to delete messages sent by the bot itself, or the can_delete_all_messages business bot right to delete any message. Returns True on success.
     *
     * @param string $businessConnectionId Unique identifier of the business connection on behalf of which to delete the messages
     * @param list<int> $messageIds A JSON-serialized list of 1-100 identifiers of messages to delete. All messages must be from the same chat. See deleteMessage for limitations on which messages can be deleted.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#deletebusinessmessages
     */
    public function deleteBusinessMessages(
        string $businessConnectionId,
        array $messageIds,
    ): bool {
        return $this->call(new DeleteBusinessMessages(
            businessConnectionId: $businessConnectionId,
            messageIds: $messageIds,
        ));
    }

    /**
     * Changes the first and last name of a managed business account. Requires the can_change_name business bot right. Returns True on success.
     *
     * @param string $businessConnectionId Unique identifier of the business connection
     * @param string $firstName The new value of the first name for the business account; 1-64 characters
     * @param string|null $lastName The new value of the last name for the business account; 0-64 characters
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setbusinessaccountname
     */
    public function setBusinessAccountName(
        string $businessConnectionId,
        string $firstName,
        ?string $lastName = null,
    ): bool {
        return $this->call(new SetBusinessAccountName(
            businessConnectionId: $businessConnectionId,
            firstName: $firstName,
            lastName: $lastName,
        ));
    }

    /**
     * Changes the username of a managed business account. Requires the can_change_username business bot right. Returns True on success.
     *
     * @param string $businessConnectionId Unique identifier of the business connection
     * @param string|null $username The new value of the username for the business account; 0-32 characters
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setbusinessaccountusername
     */
    public function setBusinessAccountUsername(
        string $businessConnectionId,
        ?string $username = null,
    ): bool {
        return $this->call(new SetBusinessAccountUsername(
            businessConnectionId: $businessConnectionId,
            username: $username,
        ));
    }

    /**
     * Changes the bio of a managed business account. Requires the can_change_bio business bot right. Returns True on success.
     *
     * @param string $businessConnectionId Unique identifier of the business connection
     * @param string|null $bio The new value of the bio for the business account; 0-140 characters
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setbusinessaccountbio
     */
    public function setBusinessAccountBio(
        string $businessConnectionId,
        ?string $bio = null,
    ): bool {
        return $this->call(new SetBusinessAccountBio(
            businessConnectionId: $businessConnectionId,
            bio: $bio,
        ));
    }

    /**
     * Changes the profile photo of a managed business account. Requires the can_edit_profile_photo business bot right. Returns True on success.
     *
     * @param string $businessConnectionId Unique identifier of the business connection
     * @param InputProfilePhoto $photo The new profile photo to set
     * @param bool|null $isPublic Pass True to set the public photo, which will be visible even if the main photo is hidden by the business account's privacy settings. An account can have only one public photo.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setbusinessaccountprofilephoto
     */
    public function setBusinessAccountProfilePhoto(
        string $businessConnectionId,
        InputProfilePhoto $photo,
        ?bool $isPublic = null,
    ): bool {
        return $this->call(new SetBusinessAccountProfilePhoto(
            businessConnectionId: $businessConnectionId,
            photo: $photo,
            isPublic: $isPublic,
        ));
    }

    /**
     * Removes the current profile photo of a managed business account. Requires the can_edit_profile_photo business bot right. Returns True on success.
     *
     * @param string $businessConnectionId Unique identifier of the business connection
     * @param bool|null $isPublic Pass True to remove the public photo, which is visible even if the main photo is hidden by the business account's privacy settings. After the main photo is removed, the previous profile photo (if present) becomes the main photo.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#removebusinessaccountprofilephoto
     */
    public function removeBusinessAccountProfilePhoto(
        string $businessConnectionId,
        ?bool $isPublic = null,
    ): bool {
        return $this->call(new RemoveBusinessAccountProfilePhoto(
            businessConnectionId: $businessConnectionId,
            isPublic: $isPublic,
        ));
    }

    /**
     * Changes the privacy settings pertaining to incoming gifts in a managed business account. Requires the can_change_gift_settings business bot right. Returns True on success.
     *
     * @param string $businessConnectionId Unique identifier of the business connection
     * @param bool $showGiftButton Pass True if a button for sending a gift to the user or by the business account must always be shown in the input field
     * @param AcceptedGiftTypes $acceptedGiftTypes Types of gifts accepted by the business account
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setbusinessaccountgiftsettings
     */
    public function setBusinessAccountGiftSettings(
        string $businessConnectionId,
        bool $showGiftButton,
        AcceptedGiftTypes $acceptedGiftTypes,
    ): bool {
        return $this->call(new SetBusinessAccountGiftSettings(
            businessConnectionId: $businessConnectionId,
            showGiftButton: $showGiftButton,
            acceptedGiftTypes: $acceptedGiftTypes,
        ));
    }

    /**
     * Returns the amount of Telegram Stars owned by a managed business account. Requires the can_view_gifts_and_stars business bot right. Returns StarAmount on success.
     *
     * @param string $businessConnectionId Unique identifier of the business connection
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getbusinessaccountstarbalance
     */
    public function getBusinessAccountStarBalance(
        string $businessConnectionId,
    ): StarAmount {
        return $this->call(new GetBusinessAccountStarBalance(
            businessConnectionId: $businessConnectionId,
        ));
    }

    /**
     * Transfers Telegram Stars from the business account balance to the bot's balance. Requires the can_transfer_stars business bot right. Returns True on success.
     *
     * @param string $businessConnectionId Unique identifier of the business connection
     * @param int $starCount Number of Telegram Stars to transfer; 1-10000
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#transferbusinessaccountstars
     */
    public function transferBusinessAccountStars(
        string $businessConnectionId,
        int $starCount,
    ): bool {
        return $this->call(new TransferBusinessAccountStars(
            businessConnectionId: $businessConnectionId,
            starCount: $starCount,
        ));
    }

    /**
     * Returns the gifts received and owned by a managed business account. Requires the can_view_gifts_and_stars business bot right. Returns OwnedGifts on success.
     *
     * @param string $businessConnectionId Unique identifier of the business connection
     * @param bool|null $excludeUnsaved Pass True to exclude gifts that aren't saved to the account's profile page
     * @param bool|null $excludeSaved Pass True to exclude gifts that are saved to the account's profile page
     * @param bool|null $excludeUnlimited Pass True to exclude gifts that can be purchased an unlimited number of times
     * @param bool|null $excludeLimitedUpgradable Pass True to exclude gifts that can be purchased a limited number of times and can be upgraded to unique
     * @param bool|null $excludeLimitedNonUpgradable Pass True to exclude gifts that can be purchased a limited number of times and can't be upgraded to unique
     * @param bool|null $excludeUnique Pass True to exclude unique gifts
     * @param bool|null $excludeFromBlockchain Pass True to exclude gifts that were assigned from the TON blockchain and can't be resold or transferred in Telegram
     * @param bool|null $sortByPrice Pass True to sort results by gift price instead of send date. Sorting is applied before pagination.
     * @param string|null $offset Offset of the first entry to return as received from the previous request; use empty string to get the first chunk of results
     * @param int|null $limit The maximum number of gifts to be returned; 1-100. Defaults to 100.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getbusinessaccountgifts
     */
    public function getBusinessAccountGifts(
        string $businessConnectionId,
        ?bool $excludeUnsaved = null,
        ?bool $excludeSaved = null,
        ?bool $excludeUnlimited = null,
        ?bool $excludeLimitedUpgradable = null,
        ?bool $excludeLimitedNonUpgradable = null,
        ?bool $excludeUnique = null,
        ?bool $excludeFromBlockchain = null,
        ?bool $sortByPrice = null,
        ?string $offset = null,
        ?int $limit = null,
    ): OwnedGifts {
        return $this->call(new GetBusinessAccountGifts(
            businessConnectionId: $businessConnectionId,
            excludeUnsaved: $excludeUnsaved,
            excludeSaved: $excludeSaved,
            excludeUnlimited: $excludeUnlimited,
            excludeLimitedUpgradable: $excludeLimitedUpgradable,
            excludeLimitedNonUpgradable: $excludeLimitedNonUpgradable,
            excludeUnique: $excludeUnique,
            excludeFromBlockchain: $excludeFromBlockchain,
            sortByPrice: $sortByPrice,
            offset: $offset,
            limit: $limit,
        ));
    }

    /**
     * Returns the gifts owned and hosted by a user. Returns OwnedGifts on success.
     *
     * @param int $userId Unique identifier of the user
     * @param bool|null $excludeUnlimited Pass True to exclude gifts that can be purchased an unlimited number of times
     * @param bool|null $excludeLimitedUpgradable Pass True to exclude gifts that can be purchased a limited number of times and can be upgraded to unique
     * @param bool|null $excludeLimitedNonUpgradable Pass True to exclude gifts that can be purchased a limited number of times and can't be upgraded to unique
     * @param bool|null $excludeFromBlockchain Pass True to exclude gifts that were assigned from the TON blockchain and can't be resold or transferred in Telegram
     * @param bool|null $excludeUnique Pass True to exclude unique gifts
     * @param bool|null $sortByPrice Pass True to sort results by gift price instead of send date. Sorting is applied before pagination.
     * @param string|null $offset Offset of the first entry to return as received from the previous request; use an empty string to get the first chunk of results
     * @param int|null $limit The maximum number of gifts to be returned; 1-100. Defaults to 100.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getusergifts
     */
    public function getUserGifts(
        int $userId,
        ?bool $excludeUnlimited = null,
        ?bool $excludeLimitedUpgradable = null,
        ?bool $excludeLimitedNonUpgradable = null,
        ?bool $excludeFromBlockchain = null,
        ?bool $excludeUnique = null,
        ?bool $sortByPrice = null,
        ?string $offset = null,
        ?int $limit = null,
    ): OwnedGifts {
        return $this->call(new GetUserGifts(
            userId: $userId,
            excludeUnlimited: $excludeUnlimited,
            excludeLimitedUpgradable: $excludeLimitedUpgradable,
            excludeLimitedNonUpgradable: $excludeLimitedNonUpgradable,
            excludeFromBlockchain: $excludeFromBlockchain,
            excludeUnique: $excludeUnique,
            sortByPrice: $sortByPrice,
            offset: $offset,
            limit: $limit,
        ));
    }

    /**
     * Returns the gifts owned by a chat. Returns OwnedGifts on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target channel in the format @username
     * @param bool|null $excludeUnsaved Pass True to exclude gifts that aren't saved to the chat's profile page. Always True, unless the bot has the can_post_messages administrator right in the channel.
     * @param bool|null $excludeSaved Pass True to exclude gifts that are saved to the chat's profile page. Always False, unless the bot has the can_post_messages administrator right in the channel.
     * @param bool|null $excludeUnlimited Pass True to exclude gifts that can be purchased an unlimited number of times
     * @param bool|null $excludeLimitedUpgradable Pass True to exclude gifts that can be purchased a limited number of times and can be upgraded to unique
     * @param bool|null $excludeLimitedNonUpgradable Pass True to exclude gifts that can be purchased a limited number of times and can't be upgraded to unique
     * @param bool|null $excludeFromBlockchain Pass True to exclude gifts that were assigned from the TON blockchain and can't be resold or transferred in Telegram
     * @param bool|null $excludeUnique Pass True to exclude unique gifts
     * @param bool|null $sortByPrice Pass True to sort results by gift price instead of send date. Sorting is applied before pagination.
     * @param string|null $offset Offset of the first entry to return as received from the previous request; use an empty string to get the first chunk of results
     * @param int|null $limit The maximum number of gifts to be returned; 1-100. Defaults to 100.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getchatgifts
     */
    public function getChatGifts(
        int|string $chatId,
        ?bool $excludeUnsaved = null,
        ?bool $excludeSaved = null,
        ?bool $excludeUnlimited = null,
        ?bool $excludeLimitedUpgradable = null,
        ?bool $excludeLimitedNonUpgradable = null,
        ?bool $excludeFromBlockchain = null,
        ?bool $excludeUnique = null,
        ?bool $sortByPrice = null,
        ?string $offset = null,
        ?int $limit = null,
    ): OwnedGifts {
        return $this->call(new GetChatGifts(
            chatId: $chatId,
            excludeUnsaved: $excludeUnsaved,
            excludeSaved: $excludeSaved,
            excludeUnlimited: $excludeUnlimited,
            excludeLimitedUpgradable: $excludeLimitedUpgradable,
            excludeLimitedNonUpgradable: $excludeLimitedNonUpgradable,
            excludeFromBlockchain: $excludeFromBlockchain,
            excludeUnique: $excludeUnique,
            sortByPrice: $sortByPrice,
            offset: $offset,
            limit: $limit,
        ));
    }

    /**
     * Use this method to get information about a unique gift by its name. Returns a UniqueGift object on success.
     *
     * @param string $name Unique name of the gift
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getuniquegift
     */
    public function getUniqueGift(
        string $name,
    ): UniqueGift {
        return $this->call(new GetUniqueGift(
            name: $name,
        ));
    }

    /**
     * Converts a given regular gift to Telegram Stars. Requires the can_convert_gifts_to_stars business bot right. Returns True on success.
     *
     * @param string $businessConnectionId Unique identifier of the business connection
     * @param string $ownedGiftId Unique identifier of the regular gift that should be converted to Telegram Stars
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#convertgifttostars
     */
    public function convertGiftToStars(
        string $businessConnectionId,
        string $ownedGiftId,
    ): bool {
        return $this->call(new ConvertGiftToStars(
            businessConnectionId: $businessConnectionId,
            ownedGiftId: $ownedGiftId,
        ));
    }

    /**
     * Upgrades a given regular gift to a unique gift. Requires the can_transfer_and_upgrade_gifts business bot right. Additionally requires the can_transfer_stars business bot right if the upgrade is paid. Returns True on success.
     *
     * @param string $businessConnectionId Unique identifier of the business connection
     * @param string $ownedGiftId Unique identifier of the regular gift that should be upgraded to a unique one
     * @param bool|null $keepOriginalDetails Pass True to keep the original gift text, sender and receiver in the upgraded gift
     * @param int|null $starCount The amount of Telegram Stars that will be paid for the upgrade from the business account balance. If gift.prepaid_upgrade_star_count > 0, then pass 0, otherwise, the can_transfer_stars business bot right is required and gift.upgrade_star_count must be passed.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#upgradegift
     */
    public function upgradeGift(
        string $businessConnectionId,
        string $ownedGiftId,
        ?bool $keepOriginalDetails = null,
        ?int $starCount = null,
    ): bool {
        return $this->call(new UpgradeGift(
            businessConnectionId: $businessConnectionId,
            ownedGiftId: $ownedGiftId,
            keepOriginalDetails: $keepOriginalDetails,
            starCount: $starCount,
        ));
    }

    /**
     * Transfers an owned unique gift to another user. Requires the can_transfer_and_upgrade_gifts business bot right. Requires can_transfer_stars business bot right if the transfer is paid. Returns True on success.
     *
     * @param string $businessConnectionId Unique identifier of the business connection
     * @param string $ownedGiftId Unique identifier of the regular gift that should be transferred
     * @param int $newOwnerChatId Unique identifier of the chat which will own the gift. The chat must be active in the last 24 hours.
     * @param int|null $starCount The amount of Telegram Stars that will be paid for the transfer from the business account balance. If positive, then the can_transfer_stars business bot right is required.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#transfergift
     */
    public function transferGift(
        string $businessConnectionId,
        string $ownedGiftId,
        int $newOwnerChatId,
        ?int $starCount = null,
    ): bool {
        return $this->call(new TransferGift(
            businessConnectionId: $businessConnectionId,
            ownedGiftId: $ownedGiftId,
            newOwnerChatId: $newOwnerChatId,
            starCount: $starCount,
        ));
    }

    /**
     * Deletes a regular gift owned by a managed business account without receiving Telegram Stars for it. Requires the can_convert_gifts_to_stars business bot right. The gift can be deleted only if it isn't limited (the field total_count of the Gift is omitted) and wasn't refunded. Returns True on success.
     *
     * @param string $businessConnectionId Unique identifier of the business connection
     * @param string $ownedGiftId Unique identifier of the regular gift that should be deleted
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#deletebusinessaccountgift
     */
    public function deleteBusinessAccountGift(
        string $businessConnectionId,
        string $ownedGiftId,
    ): bool {
        return $this->call(new DeleteBusinessAccountGift(
            businessConnectionId: $businessConnectionId,
            ownedGiftId: $ownedGiftId,
        ));
    }

    /**
     * Posts a story on behalf of a managed business account. Requires the can_manage_stories business bot right. Returns Story on success.
     *
     * @param string $businessConnectionId Unique identifier of the business connection
     * @param InputStoryContent $content Content of the story
     * @param int $activePeriod Period after which the story is moved to the archive, in seconds; must be one of 6 * 3600, 12 * 3600, 86400, or 2 * 86400
     * @param string|null $caption Caption of the story, 0-2048 characters after entities parsing
     * @param string|null $parseMode Mode for parsing entities in the story caption. See formatting options for more details.
     * @param list<MessageEntity>|null $captionEntities A JSON-serialized list of special entities that appear in the caption, which can be specified instead of parse_mode
     * @param list<StoryArea>|null $areas A JSON-serialized list of clickable areas to be shown on the story
     * @param bool|null $postToChatPage Pass True to keep the story accessible after it expires
     * @param bool|null $protectContent Pass True if the content of the story must be protected from forwarding and screenshotting
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#poststory
     */
    public function postStory(
        string $businessConnectionId,
        InputStoryContent $content,
        int $activePeriod,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?array $areas = null,
        ?bool $postToChatPage = null,
        ?bool $protectContent = null,
    ): Story {
        return $this->call(new PostStory(
            businessConnectionId: $businessConnectionId,
            content: $content,
            activePeriod: $activePeriod,
            caption: $caption,
            parseMode: $parseMode,
            captionEntities: $captionEntities,
            areas: $areas,
            postToChatPage: $postToChatPage,
            protectContent: $protectContent,
        ));
    }

    /**
     * Reposts a story on behalf of a business account from another business account. Both business accounts must be managed by the same bot, and the story on the source account must have been posted (or reposted) by the bot. Requires the can_manage_stories business bot right for both business accounts. Returns Story on success.
     *
     * @param string $businessConnectionId Unique identifier of the business connection
     * @param int $fromChatId Unique identifier of the chat which posted the story that should be reposted
     * @param int $fromStoryId Unique identifier of the story that should be reposted
     * @param int $activePeriod Period after which the story is moved to the archive, in seconds; must be one of 6 * 3600, 12 * 3600, 86400, or 2 * 86400
     * @param bool|null $postToChatPage Pass True to keep the story accessible after it expires
     * @param bool|null $protectContent Pass True if the content of the story must be protected from forwarding and screenshotting
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#repoststory
     */
    public function repostStory(
        string $businessConnectionId,
        int $fromChatId,
        int $fromStoryId,
        int $activePeriod,
        ?bool $postToChatPage = null,
        ?bool $protectContent = null,
    ): Story {
        return $this->call(new RepostStory(
            businessConnectionId: $businessConnectionId,
            fromChatId: $fromChatId,
            fromStoryId: $fromStoryId,
            activePeriod: $activePeriod,
            postToChatPage: $postToChatPage,
            protectContent: $protectContent,
        ));
    }

    /**
     * Edits a story previously posted by the bot on behalf of a managed business account. Requires the can_manage_stories business bot right. Returns Story on success.
     *
     * @param string $businessConnectionId Unique identifier of the business connection
     * @param int $storyId Unique identifier of the story to edit
     * @param InputStoryContent $content Content of the story
     * @param string|null $caption Caption of the story, 0-2048 characters after entities parsing
     * @param string|null $parseMode Mode for parsing entities in the story caption. See formatting options for more details.
     * @param list<MessageEntity>|null $captionEntities A JSON-serialized list of special entities that appear in the caption, which can be specified instead of parse_mode
     * @param list<StoryArea>|null $areas A JSON-serialized list of clickable areas to be shown on the story
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#editstory
     */
    public function editStory(
        string $businessConnectionId,
        int $storyId,
        InputStoryContent $content,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?array $areas = null,
    ): Story {
        return $this->call(new EditStory(
            businessConnectionId: $businessConnectionId,
            storyId: $storyId,
            content: $content,
            caption: $caption,
            parseMode: $parseMode,
            captionEntities: $captionEntities,
            areas: $areas,
        ));
    }

    /**
     * Deletes a story previously posted by the bot on behalf of a managed business account. Requires the can_manage_stories business bot right. Returns True on success.
     *
     * @param string $businessConnectionId Unique identifier of the business connection
     * @param int $storyId Unique identifier of the story to delete
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#deletestory
     */
    public function deleteStory(
        string $businessConnectionId,
        int $storyId,
    ): bool {
        return $this->call(new DeleteStory(
            businessConnectionId: $businessConnectionId,
            storyId: $storyId,
        ));
    }

    /**
     * Use this method to set the result of an interaction with a Web App and send a corresponding message on behalf of the user to the chat from which the query originated. On success, a SentWebAppMessage object is returned.
     *
     * @param string $webAppQueryId Unique identifier for the query to be answered
     * @param InlineQueryResult $result A JSON-serialized object describing the message to be sent
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#answerwebappquery
     */
    public function answerWebAppQuery(
        string $webAppQueryId,
        InlineQueryResult $result,
    ): SentWebAppMessage {
        return $this->call(new AnswerWebAppQuery(
            webAppQueryId: $webAppQueryId,
            result: $result,
        ));
    }

    /**
     * Stores a message that can be sent by a user of a Mini App. Returns a PreparedInlineMessage object.
     *
     * @param int $userId Unique identifier of the target user that can use the prepared message
     * @param InlineQueryResult $result A JSON-serialized object describing the message to be sent
     * @param bool|null $allowUserChats Pass True if the message can be sent to private chats with users
     * @param bool|null $allowBotChats Pass True if the message can be sent to private chats with bots
     * @param bool|null $allowGroupChats Pass True if the message can be sent to group and supergroup chats
     * @param bool|null $allowChannelChats Pass True if the message can be sent to channel chats
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#savepreparedinlinemessage
     */
    public function savePreparedInlineMessage(
        int $userId,
        InlineQueryResult $result,
        ?bool $allowUserChats = null,
        ?bool $allowBotChats = null,
        ?bool $allowGroupChats = null,
        ?bool $allowChannelChats = null,
    ): PreparedInlineMessage {
        return $this->call(new SavePreparedInlineMessage(
            userId: $userId,
            result: $result,
            allowUserChats: $allowUserChats,
            allowBotChats: $allowBotChats,
            allowGroupChats: $allowGroupChats,
            allowChannelChats: $allowChannelChats,
        ));
    }

    /**
     * Stores a keyboard button that can be used by a user within a Mini App. Returns a PreparedKeyboardButton object.
     *
     * @param int $userId Unique identifier of the target user that can use the button
     * @param KeyboardButton $button A JSON-serialized object describing the button to be saved. The button must be of the type request_users, request_chat, or request_managed_bot.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#savepreparedkeyboardbutton
     */
    public function savePreparedKeyboardButton(
        int $userId,
        KeyboardButton $button,
    ): PreparedKeyboardButton {
        return $this->call(new SavePreparedKeyboardButton(
            userId: $userId,
            button: $button,
        ));
    }

    /**
     * Use this method to edit text, rich and game messages. On success, if the edited message is not an inline message, the edited Message is returned, otherwise True is returned. Note that business messages that were not sent by the bot and do not contain an inline keyboard can only be edited within 48 hours from the time they were sent.
     *
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message to be edited was sent
     * @param int|string|null $chatId Required if inline_message_id is not specified. Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username.
     * @param int|null $messageId Required if inline_message_id is not specified. Identifier of the message to edit.
     * @param string|null $inlineMessageId Required if chat_id and message_id are not specified. Identifier of the inline message.
     * @param string|null $text New text of the message, 1-4096 characters after entity parsing; required if rich_message isn't specified
     * @param string|null $parseMode Mode for parsing entities in the message text. See formatting options for more details.
     * @param list<MessageEntity>|null $entities A JSON-serialized list of special entities that appear in message text, which can be specified instead of parse_mode
     * @param LinkPreviewOptions|null $linkPreviewOptions Link preview generation options for the message
     * @param InputRichMessage|null $richMessage New rich content of the message; required if text isn't specified. Direct upload of new files and explicit upload of files by a URL isn't supported when an inline message is edited.
     * @param InlineKeyboardMarkup|null $replyMarkup A JSON-serialized object for an inline keyboard
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#editmessagetext
     */
    public function editMessageText(
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageId = null,
        ?string $inlineMessageId = null,
        ?string $text = null,
        ?string $parseMode = null,
        ?array $entities = null,
        ?LinkPreviewOptions $linkPreviewOptions = null,
        ?InputRichMessage $richMessage = null,
        ?InlineKeyboardMarkup $replyMarkup = null,
    ): Message|bool {
        return $this->call(new EditMessageText(
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageId: $messageId,
            inlineMessageId: $inlineMessageId,
            text: $text,
            parseMode: $parseMode,
            entities: $entities,
            linkPreviewOptions: $linkPreviewOptions,
            richMessage: $richMessage,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to edit captions of messages. On success, if the edited message is not an inline message, the edited Message is returned, otherwise True is returned. Note that business messages that were not sent by the bot and do not contain an inline keyboard can only be edited within 48 hours from the time they were sent.
     *
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message to be edited was sent
     * @param int|string|null $chatId Required if inline_message_id is not specified. Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username.
     * @param int|null $messageId Required if inline_message_id is not specified. Identifier of the message to edit.
     * @param string|null $inlineMessageId Required if chat_id and message_id are not specified. Identifier of the inline message.
     * @param string|null $caption New caption of the message, 0-1024 characters after entities parsing
     * @param string|null $parseMode Mode for parsing entities in the message caption. See formatting options for more details.
     * @param list<MessageEntity>|null $captionEntities A JSON-serialized list of special entities that appear in the caption, which can be specified instead of parse_mode
     * @param bool|null $showCaptionAboveMedia Pass True if the caption must be shown above the message media. Supported only for animation, photo and video messages.
     * @param InlineKeyboardMarkup|null $replyMarkup A JSON-serialized object for an inline keyboard
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#editmessagecaption
     */
    public function editMessageCaption(
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageId = null,
        ?string $inlineMessageId = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?bool $showCaptionAboveMedia = null,
        ?InlineKeyboardMarkup $replyMarkup = null,
    ): Message|bool {
        return $this->call(new EditMessageCaption(
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageId: $messageId,
            inlineMessageId: $inlineMessageId,
            caption: $caption,
            parseMode: $parseMode,
            captionEntities: $captionEntities,
            showCaptionAboveMedia: $showCaptionAboveMedia,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to edit animation, audio, document, live photo, photo, or video messages, or to replace a text or a rich message with a media. If a message is part of a message album, then it can be edited only to an audio for audio albums, only to a document for document albums and to a photo, a live photo, or a video otherwise. When an inline message is edited, a new file can't be uploaded; use a previously uploaded file via its file_id or specify a URL. On success, if the edited message is not an inline message, the edited Message is returned, otherwise True is returned. Note that business messages that were not sent by the bot and do not contain an inline keyboard can only be edited within 48 hours from the time they were sent.
     *
     * @param InputMedia $media A JSON-serialized object for the new media content of the message
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message to be edited was sent
     * @param int|string|null $chatId Required if inline_message_id is not specified. Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username.
     * @param int|null $messageId Required if inline_message_id is not specified. Identifier of the message to edit.
     * @param string|null $inlineMessageId Required if chat_id and message_id are not specified. Identifier of the inline message.
     * @param InlineKeyboardMarkup|null $replyMarkup A JSON-serialized object for a new inline keyboard
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#editmessagemedia
     */
    public function editMessageMedia(
        InputMedia $media,
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageId = null,
        ?string $inlineMessageId = null,
        ?InlineKeyboardMarkup $replyMarkup = null,
    ): Message|bool {
        return $this->call(new EditMessageMedia(
            media: $media,
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageId: $messageId,
            inlineMessageId: $inlineMessageId,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to edit live location messages. A location can be edited until its live_period expires or editing is explicitly disabled by a call to stopMessageLiveLocation. On success, if the edited message is not an inline message, the edited Message is returned, otherwise True is returned.
     *
     * @param float $latitude Latitude of new location
     * @param float $longitude Longitude of new location
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message to be edited was sent
     * @param int|string|null $chatId Required if inline_message_id is not specified. Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username.
     * @param int|null $messageId Required if inline_message_id is not specified. Identifier of the message to edit.
     * @param string|null $inlineMessageId Required if chat_id and message_id are not specified. Identifier of the inline message.
     * @param int|null $livePeriod New period in seconds during which the location can be updated, starting from the message send date. If 0x7FFFFFFF is specified, then the location can be updated forever. Otherwise, the new value must not exceed the current live_period by more than a day, and the live location expiration date must remain within the next 90 days. If not specified, then live_period remains unchanged.
     * @param float|null $horizontalAccuracy The radius of uncertainty for the location, measured in meters; 0-1500
     * @param int|null $heading Direction in which the user is moving, in degrees. Must be between 1 and 360 if specified.
     * @param int|null $proximityAlertRadius The maximum distance for proximity alerts about approaching another chat member, in meters. Must be between 1 and 100000 if specified.
     * @param InlineKeyboardMarkup|null $replyMarkup A JSON-serialized object for a new inline keyboard
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#editmessagelivelocation
     */
    public function editMessageLiveLocation(
        float $latitude,
        float $longitude,
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageId = null,
        ?string $inlineMessageId = null,
        ?int $livePeriod = null,
        ?float $horizontalAccuracy = null,
        ?int $heading = null,
        ?int $proximityAlertRadius = null,
        ?InlineKeyboardMarkup $replyMarkup = null,
    ): Message|bool {
        return $this->call(new EditMessageLiveLocation(
            latitude: $latitude,
            longitude: $longitude,
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageId: $messageId,
            inlineMessageId: $inlineMessageId,
            livePeriod: $livePeriod,
            horizontalAccuracy: $horizontalAccuracy,
            heading: $heading,
            proximityAlertRadius: $proximityAlertRadius,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to stop updating a live location message before live_period expires. On success, if the message is not an inline message, the edited Message is returned, otherwise True is returned.
     *
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message to be edited was sent
     * @param int|string|null $chatId Required if inline_message_id is not specified. Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username.
     * @param int|null $messageId Required if inline_message_id is not specified. Identifier of the message with live location to stop.
     * @param string|null $inlineMessageId Required if chat_id and message_id are not specified. Identifier of the inline message.
     * @param InlineKeyboardMarkup|null $replyMarkup A JSON-serialized object for a new inline keyboard
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#stopmessagelivelocation
     */
    public function stopMessageLiveLocation(
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageId = null,
        ?string $inlineMessageId = null,
        ?InlineKeyboardMarkup $replyMarkup = null,
    ): Message|bool {
        return $this->call(new StopMessageLiveLocation(
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageId: $messageId,
            inlineMessageId: $inlineMessageId,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to edit a checklist on behalf of a connected business account. On success, the edited Message is returned.
     *
     * @param string $businessConnectionId Unique identifier of the business connection on behalf of which the message will be sent
     * @param int|string $chatId Unique identifier for the target chat or username of the target bot in the format @username
     * @param int $messageId Unique identifier for the target message
     * @param InputChecklist $checklist A JSON-serialized object for the new checklist
     * @param InlineKeyboardMarkup|null $replyMarkup A JSON-serialized object for the new inline keyboard for the message
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#editmessagechecklist
     */
    public function editMessageChecklist(
        string $businessConnectionId,
        int|string $chatId,
        int $messageId,
        InputChecklist $checklist,
        ?InlineKeyboardMarkup $replyMarkup = null,
    ): Message {
        return $this->call(new EditMessageChecklist(
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageId: $messageId,
            checklist: $checklist,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to edit data of a widget in a message sent by the bot or via the bot (for inline bots). Public data of a shared widget can be changed at most once per second. On success, True is returned.
     *
     * @param int|string|null $chatId Required if inline_message_id is not specified. Unique identifier for the target chat or username of the target supergroup in the format @username.
     * @param int|null $messageId Required if inline_message_id is not specified. Identifier of the message with the widget.
     * @param string|null $inlineMessageId Required if chat_id and message_id are not specified. Identifier of the inline message.
     * @param string|null $publicData New public data of the widget, 0-1024 bytes; pass an empty string to remove the public data. If omitted, then the public data isn't changed.
     * @param string|null $chatData New data of the widget, which is specific to the message, 0-1024 bytes; pass an empty string to remove the data. If omitted, then the data isn't changed.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#editmessagewidgetdata
     */
    public function editMessageWidgetData(
        int|string|null $chatId = null,
        ?int $messageId = null,
        ?string $inlineMessageId = null,
        ?string $publicData = null,
        ?string $chatData = null,
    ): bool {
        return $this->call(new EditMessageWidgetData(
            chatId: $chatId,
            messageId: $messageId,
            inlineMessageId: $inlineMessageId,
            publicData: $publicData,
            chatData: $chatData,
        ));
    }

    /**
     * Use this method to edit public data of a shared widget created by the bot. A shared widget can be edited at most once per second. On success, True is returned.
     *
     * @param string $widgetId Unique identifier of the shared widget
     * @param string $publicData New public data of the widget, 0-1024 bytes; pass an empty string to remove the public data
     * @param int|null $cacheTime The maximum amount of time in seconds that the public data of the widget may be cached client-side; 5-3600. If omitted, then the current value is kept, which is 30 by default.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#editsharedwidgetdata
     */
    public function editSharedWidgetData(
        string $widgetId,
        string $publicData,
        ?int $cacheTime = null,
    ): bool {
        return $this->call(new EditSharedWidgetData(
            widgetId: $widgetId,
            publicData: $publicData,
            cacheTime: $cacheTime,
        ));
    }

    /**
     * Use this method to edit only the reply markup of messages. On success, if the edited message is not an inline message, the edited Message is returned, otherwise True is returned. Note that business messages that were not sent by the bot and do not contain an inline keyboard can only be edited within 48 hours from the time they were sent.
     *
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message to be edited was sent
     * @param int|string|null $chatId Required if inline_message_id is not specified. Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username.
     * @param int|null $messageId Required if inline_message_id is not specified. Identifier of the message to edit.
     * @param string|null $inlineMessageId Required if chat_id and message_id are not specified. Identifier of the inline message.
     * @param InlineKeyboardMarkup|null $replyMarkup A JSON-serialized object for an inline keyboard
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#editmessagereplymarkup
     */
    public function editMessageReplyMarkup(
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageId = null,
        ?string $inlineMessageId = null,
        ?InlineKeyboardMarkup $replyMarkup = null,
    ): Message|bool {
        return $this->call(new EditMessageReplyMarkup(
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageId: $messageId,
            inlineMessageId: $inlineMessageId,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to stop a poll which was sent by the bot. On success, the stopped Poll is returned.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username
     * @param int $messageId Identifier of the original message with the poll
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message to be edited was sent
     * @param InlineKeyboardMarkup|null $replyMarkup A JSON-serialized object for a new message inline keyboard
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#stoppoll
     */
    public function stopPoll(
        int|string $chatId,
        int $messageId,
        ?string $businessConnectionId = null,
        ?InlineKeyboardMarkup $replyMarkup = null,
    ): Poll {
        return $this->call(new StopPoll(
            chatId: $chatId,
            messageId: $messageId,
            businessConnectionId: $businessConnectionId,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to edit an ephemeral text or rich message. Note that it is not guaranteed that the user will receive the message edit event, especially if they are offline. On success, True is returned.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     * @param int $receiverUserId Identifier of the user who received the message
     * @param int $ephemeralMessageId Identifier of the ephemeral message to edit
     * @param string|null $text New text of the message, 1-4096 characters after entity parsing; required if rich_message isn't specified
     * @param string|null $parseMode Mode for parsing entities in the message text. See formatting options for more details.
     * @param list<MessageEntity>|null $entities A JSON-serialized list of special entities that appear in message text, which can be specified instead of parse_mode
     * @param InputRichMessage|null $richMessage New rich content of the message; required if text isn't specified
     * @param LinkPreviewOptions|null $linkPreviewOptions Link preview generation options for the message
     * @param InlineKeyboardMarkup|null $replyMarkup A JSON-serialized object for an inline keyboard
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#editephemeralmessagetext
     */
    public function editEphemeralMessageText(
        int|string $chatId,
        int $receiverUserId,
        int $ephemeralMessageId,
        ?string $text = null,
        ?string $parseMode = null,
        ?array $entities = null,
        ?InputRichMessage $richMessage = null,
        ?LinkPreviewOptions $linkPreviewOptions = null,
        ?InlineKeyboardMarkup $replyMarkup = null,
    ): bool {
        return $this->call(new EditEphemeralMessageText(
            chatId: $chatId,
            receiverUserId: $receiverUserId,
            ephemeralMessageId: $ephemeralMessageId,
            text: $text,
            parseMode: $parseMode,
            entities: $entities,
            richMessage: $richMessage,
            linkPreviewOptions: $linkPreviewOptions,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to edit the media of an ephemeral message. Note that it is not guaranteed that the user will receive the message edit event, especially if they are offline. On success, True is returned.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     * @param int $receiverUserId Identifier of the user who received the message
     * @param int $ephemeralMessageId Identifier of the ephemeral message to edit
     * @param InputMedia $media A JSON-serialized object for the new media content of the message
     * @param InlineKeyboardMarkup|null $replyMarkup A JSON-serialized object for an inline keyboard
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#editephemeralmessagemedia
     */
    public function editEphemeralMessageMedia(
        int|string $chatId,
        int $receiverUserId,
        int $ephemeralMessageId,
        InputMedia $media,
        ?InlineKeyboardMarkup $replyMarkup = null,
    ): bool {
        return $this->call(new EditEphemeralMessageMedia(
            chatId: $chatId,
            receiverUserId: $receiverUserId,
            ephemeralMessageId: $ephemeralMessageId,
            media: $media,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to edit the caption of an ephemeral message. Note that it is not guaranteed that the user will receive the message edit event, especially if they are offline. On success, True is returned.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     * @param int $receiverUserId Identifier of the user who received the message
     * @param int $ephemeralMessageId Identifier of the ephemeral message to edit
     * @param string|null $caption New caption of the message, 0-1024 characters after entities parsing
     * @param string|null $parseMode Mode for parsing entities in the message caption. See formatting options for more details.
     * @param list<MessageEntity>|null $captionEntities A JSON-serialized list of special entities that appear in the caption, which can be specified instead of parse_mode
     * @param bool|null $showCaptionAboveMedia Pass True if the caption must be shown above the message media. Supported only for animation, photo and video messages.
     * @param InlineKeyboardMarkup|null $replyMarkup A JSON-serialized object for an inline keyboard
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#editephemeralmessagecaption
     */
    public function editEphemeralMessageCaption(
        int|string $chatId,
        int $receiverUserId,
        int $ephemeralMessageId,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?bool $showCaptionAboveMedia = null,
        ?InlineKeyboardMarkup $replyMarkup = null,
    ): bool {
        return $this->call(new EditEphemeralMessageCaption(
            chatId: $chatId,
            receiverUserId: $receiverUserId,
            ephemeralMessageId: $ephemeralMessageId,
            caption: $caption,
            parseMode: $parseMode,
            captionEntities: $captionEntities,
            showCaptionAboveMedia: $showCaptionAboveMedia,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to edit only the reply markup of an ephemeral message. Note that it is not guaranteed that the user will receive the message edit event, especially if they are offline. On success, True is returned.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     * @param int $receiverUserId Identifier of the user who received the message
     * @param int $ephemeralMessageId Identifier of the ephemeral message to edit
     * @param InlineKeyboardMarkup|null $replyMarkup A JSON-serialized object for an inline keyboard
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#editephemeralmessagereplymarkup
     */
    public function editEphemeralMessageReplyMarkup(
        int|string $chatId,
        int $receiverUserId,
        int $ephemeralMessageId,
        ?InlineKeyboardMarkup $replyMarkup = null,
    ): bool {
        return $this->call(new EditEphemeralMessageReplyMarkup(
            chatId: $chatId,
            receiverUserId: $receiverUserId,
            ephemeralMessageId: $ephemeralMessageId,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to approve a suggested post in a direct messages chat. The bot must have the 'can_post_messages' administrator right in the corresponding channel chat. Returns True on success.
     *
     * @param int $chatId Unique identifier for the target direct messages chat
     * @param int $messageId Identifier of a suggested post message to approve
     * @param int|null $sendDate Point in time (Unix timestamp) when the post is expected to be published; omit if the date has already been specified when the suggested post was created. If specified, then the date must be not more than 2678400 seconds (30 days) in the future.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#approvesuggestedpost
     */
    public function approveSuggestedPost(
        int $chatId,
        int $messageId,
        ?int $sendDate = null,
    ): bool {
        return $this->call(new ApproveSuggestedPost(
            chatId: $chatId,
            messageId: $messageId,
            sendDate: $sendDate,
        ));
    }

    /**
     * Use this method to decline a suggested post in a direct messages chat. The bot must have the 'can_manage_direct_messages' administrator right in the corresponding channel chat. Returns True on success.
     *
     * @param int $chatId Unique identifier for the target direct messages chat
     * @param int $messageId Identifier of a suggested post message to decline
     * @param string|null $comment Comment for the creator of the suggested post; 0-128 characters
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#declinesuggestedpost
     */
    public function declineSuggestedPost(
        int $chatId,
        int $messageId,
        ?string $comment = null,
    ): bool {
        return $this->call(new DeclineSuggestedPost(
            chatId: $chatId,
            messageId: $messageId,
            comment: $comment,
        ));
    }

    /**
     * Use this method to delete a message, including service messages, with the following limitations:
     * - A message can only be deleted if it was sent less than 48 hours ago.
     * - Service messages about a supergroup, channel, or forum topic creation can't be deleted.
     * - A dice message in a private chat can only be deleted if it was sent more than 24 hours ago.
     * - Bots can delete outgoing messages in private chats, groups, and supergroups.
     * - Bots can delete incoming messages in private chats.
     * - Bots granted can_post_messages permissions can delete outgoing messages in channels.
     * - If the bot is an administrator of a group, it can delete any message there.
     * - If the bot has can_delete_messages administrator right in a supergroup or a channel, it can delete any message there.
     * - If the bot has can_manage_direct_messages administrator right in a channel, it can delete any message in the corresponding direct messages chat.
     * Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username
     * @param int $messageId Identifier of the message to delete
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#deletemessage
     */
    public function deleteMessage(
        int|string $chatId,
        int $messageId,
    ): bool {
        return $this->call(new DeleteMessage(
            chatId: $chatId,
            messageId: $messageId,
        ));
    }

    /**
     * Use this method to delete multiple messages simultaneously. If some of the specified messages can't be found, they are skipped. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username
     * @param list<int> $messageIds A JSON-serialized list of 1-100 identifiers of messages to delete. See deleteMessage for limitations on which messages can be deleted.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#deletemessages
     */
    public function deleteMessages(
        int|string $chatId,
        array $messageIds,
    ): bool {
        return $this->call(new DeleteMessages(
            chatId: $chatId,
            messageIds: $messageIds,
        ));
    }

    /**
     * Use this method to delete an ephemeral message. Note that it is not guaranteed that the user will receive the message deletion event, especially if they are offline. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     * @param int $receiverUserId Identifier of the user who received the message
     * @param int $ephemeralMessageId Identifier of the ephemeral message to delete
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#deleteephemeralmessage
     */
    public function deleteEphemeralMessage(
        int|string $chatId,
        int $receiverUserId,
        int $ephemeralMessageId,
    ): bool {
        return $this->call(new DeleteEphemeralMessage(
            chatId: $chatId,
            receiverUserId: $receiverUserId,
            ephemeralMessageId: $ephemeralMessageId,
        ));
    }

    /**
     * Use this method to remove a reaction from a message in a group or a supergroup chat. The bot must have the 'can_delete_messages' administrator right in the chat. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     * @param int $messageId Identifier of the target message
     * @param int|null $userId Identifier of the user whose reaction will be removed, if the reaction was added by a user
     * @param int|null $actorChatId Identifier of the chat whose reaction will be removed, if the reaction was added by a chat
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#deletemessagereaction
     */
    public function deleteMessageReaction(
        int|string $chatId,
        int $messageId,
        ?int $userId = null,
        ?int $actorChatId = null,
    ): bool {
        return $this->call(new DeleteMessageReaction(
            chatId: $chatId,
            messageId: $messageId,
            userId: $userId,
            actorChatId: $actorChatId,
        ));
    }

    /**
     * Use this method to remove up to 10000 recent reactions in a group or a supergroup chat added by a given user or chat. The bot must have the 'can_delete_messages' administrator right in the chat. Returns True on success.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target supergroup in the format @username
     * @param int|null $userId Identifier of the user whose reactions will be removed, if the reactions were added by a user
     * @param int|null $actorChatId Identifier of the chat whose reactions will be removed, if the reactions were added by a chat
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#deleteallmessagereactions
     */
    public function deleteAllMessageReactions(
        int|string $chatId,
        ?int $userId = null,
        ?int $actorChatId = null,
    ): bool {
        return $this->call(new DeleteAllMessageReactions(
            chatId: $chatId,
            userId: $userId,
            actorChatId: $actorChatId,
        ));
    }

    /**
     * Use this method to send static .WEBP, animated .TGS, or video .WEBM stickers. On success, the sent Message is returned.
     *
     * @param InputFile|string $sticker Sticker to send. Pass a file_id as String to send a file that exists on the Telegram servers (recommended), pass an HTTP URL as a String for Telegram to get a .WEBP sticker from the Internet, or upload a new .WEBP, .TGS, or .WEBM sticker using multipart/form-data. More information on Sending Files: https://core.telegram.org/bots/api#sending-files. Video and animated stickers can't be sent via an HTTP URL.
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message will be sent
     * @param int|string|null $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username; required unless the message is sent as an ephemeral reply to a callback query
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the message will be sent; required if the message is sent to a direct messages chat
     * @param EphemeralMessageParameters|null $ephemeralMessageParameters A JSON-serialized object containing the parameters of the ephemeral message to send
     * @param string|null $emoji Emoji associated with the sticker; only for just uploaded stickers
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; for private chats only
     * @param SuggestedPostParameters|null $suggestedPostParameters A JSON-serialized object containing the parameters of the suggested post to send; for direct messages chats only. If the message is sent as a reply to another suggested post, then that suggested post is automatically declined.
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove a reply keyboard or to force a reply from the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendsticker
     */
    public function sendSticker(
        InputFile|string $sticker,
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
        ?string $emoji = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?ReplyParameters $replyParameters = null,
        InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): Message {
        return $this->call(new SendSticker(
            sticker: $sticker,
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            ephemeralMessageParameters: $ephemeralMessageParameters,
            emoji: $emoji,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            suggestedPostParameters: $suggestedPostParameters,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to get a sticker set. On success, a StickerSet object is returned.
     *
     * @param string $name Name of the sticker set
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getstickerset
     */
    public function getStickerSet(
        string $name,
    ): StickerSet {
        return $this->call(new GetStickerSet(
            name: $name,
        ));
    }

    /**
     * Use this method to get information about custom emoji stickers by their identifiers. Returns an Array of Sticker objects.
     *
     * @param list<string> $customEmojiIds A JSON-serialized list of custom emoji identifiers. At most 200 custom emoji identifiers can be specified.
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<Sticker>
     *
     * @see https://core.telegram.org/bots/api#getcustomemojistickers
     */
    public function getCustomEmojiStickers(
        array $customEmojiIds,
    ): array {
        return $this->call(new GetCustomEmojiStickers(
            customEmojiIds: $customEmojiIds,
        ));
    }

    /**
     * Use this method to upload a file with a sticker for later use in the createNewStickerSet, addStickerToSet, or replaceStickerInSet methods (the file can be used multiple times). Returns the uploaded File on success.
     *
     * @param int $userId User identifier of sticker file owner
     * @param InputFile $sticker A file with the sticker in .WEBP, .PNG, .TGS, or .WEBM format. See https://core.telegram.org/stickers for technical requirements. More information on Sending Files: https://core.telegram.org/bots/api#sending-files
     * @param string $stickerFormat Format of the sticker, must be one of "static", "animated", "video"
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#uploadstickerfile
     */
    public function uploadStickerFile(
        int $userId,
        InputFile $sticker,
        string $stickerFormat,
    ): File {
        return $this->call(new UploadStickerFile(
            userId: $userId,
            sticker: $sticker,
            stickerFormat: $stickerFormat,
        ));
    }

    /**
     * Use this method to create a new sticker set owned by a user. The bot will be able to edit the sticker set thus created. Returns True on success.
     *
     * @param int $userId User identifier of created sticker set owner
     * @param string $name Short name of sticker set, to be used in t.me/addstickers/ URLs (e.g., animals). Can contain only English letters, digits and underscores. Must begin with a letter, can't contain consecutive underscores and must end in "_by_<bot_username>". <bot_username> is case insensitive. 1-64 characters.
     * @param string $title Sticker set title, 1-64 characters
     * @param list<InputSticker> $stickers A JSON-serialized list of 1-50 initial stickers to be added to the sticker set
     * @param string|null $stickerType Type of stickers in the set, pass "regular", "mask", or "custom_emoji". By default, a regular sticker set is created.
     * @param bool|null $needsRepainting Pass True if stickers in the sticker set must be repainted to the color of text when used in messages, the accent color if used as emoji status, white on chat photos, or another appropriate color based on context; for custom emoji sticker sets only
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#createnewstickerset
     */
    public function createNewStickerSet(
        int $userId,
        string $name,
        string $title,
        array $stickers,
        ?string $stickerType = null,
        ?bool $needsRepainting = null,
    ): bool {
        return $this->call(new CreateNewStickerSet(
            userId: $userId,
            name: $name,
            title: $title,
            stickers: $stickers,
            stickerType: $stickerType,
            needsRepainting: $needsRepainting,
        ));
    }

    /**
     * Use this method to add a new sticker to a set created by the bot. Emoji sticker sets can have up to 200 stickers. Other sticker sets can have up to 120 stickers. Returns True on success.
     *
     * @param int $userId User identifier of sticker set owner
     * @param string $name Sticker set name
     * @param InputSticker $sticker A JSON-serialized object with information about the added sticker. If exactly the same sticker had already been added to the set, then the set isn't changed.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#addstickertoset
     */
    public function addStickerToSet(
        int $userId,
        string $name,
        InputSticker $sticker,
    ): bool {
        return $this->call(new AddStickerToSet(
            userId: $userId,
            name: $name,
            sticker: $sticker,
        ));
    }

    /**
     * Use this method to move a sticker in a set created by the bot to a specific position. Returns True on success.
     *
     * @param string $sticker File identifier of the sticker
     * @param int $position New sticker position in the set, zero-based
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setstickerpositioninset
     */
    public function setStickerPositionInSet(
        string $sticker,
        int $position,
    ): bool {
        return $this->call(new SetStickerPositionInSet(
            sticker: $sticker,
            position: $position,
        ));
    }

    /**
     * Use this method to delete a sticker from a set created by the bot. Returns True on success.
     *
     * @param string $sticker File identifier of the sticker
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#deletestickerfromset
     */
    public function deleteStickerFromSet(
        string $sticker,
    ): bool {
        return $this->call(new DeleteStickerFromSet(
            sticker: $sticker,
        ));
    }

    /**
     * Use this method to replace an existing sticker in a sticker set with a new one. The method is equivalent to calling deleteStickerFromSet, then addStickerToSet, then setStickerPositionInSet. Returns True on success.
     *
     * @param int $userId User identifier of the sticker set owner
     * @param string $name Sticker set name
     * @param string $oldSticker File identifier of the replaced sticker
     * @param InputSticker $sticker A JSON-serialized object with information about the added sticker. If exactly the same sticker had already been added to the set, then the set remains unchanged.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#replacestickerinset
     */
    public function replaceStickerInSet(
        int $userId,
        string $name,
        string $oldSticker,
        InputSticker $sticker,
    ): bool {
        return $this->call(new ReplaceStickerInSet(
            userId: $userId,
            name: $name,
            oldSticker: $oldSticker,
            sticker: $sticker,
        ));
    }

    /**
     * Use this method to change the list of emoji assigned to a regular or custom emoji sticker. The sticker must belong to a sticker set created by the bot. Returns True on success.
     *
     * @param string $sticker File identifier of the sticker
     * @param list<string> $emojiList A JSON-serialized list of 1-20 emoji associated with the sticker
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setstickeremojilist
     */
    public function setStickerEmojiList(
        string $sticker,
        array $emojiList,
    ): bool {
        return $this->call(new SetStickerEmojiList(
            sticker: $sticker,
            emojiList: $emojiList,
        ));
    }

    /**
     * Use this method to change search keywords assigned to a regular or custom emoji sticker. The sticker must belong to a sticker set created by the bot. Returns True on success.
     *
     * @param string $sticker File identifier of the sticker
     * @param list<string>|null $keywords A JSON-serialized list of 0-20 search keywords for the sticker with total length of up to 64 characters
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setstickerkeywords
     */
    public function setStickerKeywords(
        string $sticker,
        ?array $keywords = null,
    ): bool {
        return $this->call(new SetStickerKeywords(
            sticker: $sticker,
            keywords: $keywords,
        ));
    }

    /**
     * Use this method to change the mask position of a mask sticker. The sticker must belong to a sticker set that was created by the bot. Returns True on success.
     *
     * @param string $sticker File identifier of the sticker
     * @param MaskPosition|null $maskPosition A JSON-serialized object with the position where the mask should be placed on faces. Omit the parameter to remove the mask position.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setstickermaskposition
     */
    public function setStickerMaskPosition(
        string $sticker,
        ?MaskPosition $maskPosition = null,
    ): bool {
        return $this->call(new SetStickerMaskPosition(
            sticker: $sticker,
            maskPosition: $maskPosition,
        ));
    }

    /**
     * Use this method to set the title of a created sticker set. Returns True on success.
     *
     * @param string $name Sticker set name
     * @param string $title Sticker set title, 1-64 characters
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setstickersettitle
     */
    public function setStickerSetTitle(
        string $name,
        string $title,
    ): bool {
        return $this->call(new SetStickerSetTitle(
            name: $name,
            title: $title,
        ));
    }

    /**
     * Use this method to set the thumbnail of a regular or mask sticker set. The format of the thumbnail file must match the format of the stickers in the set. Returns True on success.
     *
     * @param string $name Sticker set name
     * @param int $userId User identifier of the sticker set owner
     * @param string $format Format of the thumbnail, must be one of "static" for a .WEBP or .PNG image, "animated" for a .TGS animation, or "video" for a .WEBM video
     * @param InputFile|string|null $thumbnail A .WEBP or .PNG image with the thumbnail, must be up to 128 kilobytes in size and have a width and height of exactly 100px, or a .TGS animation with a thumbnail up to 32 kilobytes in size (see https://core.telegram.org/stickers#animation-requirements for animated sticker technical requirements), or a .WEBM video with the thumbnail up to 32 kilobytes in size; see https://core.telegram.org/stickers#video-requirements for video sticker technical requirements. Pass a file_id as a String to send a file that already exists on the Telegram servers, pass an HTTP URL as a String for Telegram to get a file from the Internet, or upload a new one using multipart/form-data. More information on Sending Files: https://core.telegram.org/bots/api#sending-files. Animated and video sticker set thumbnails can't be uploaded via HTTP URL. If omitted, then the thumbnail is dropped and the first sticker is used as the thumbnail.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setstickersetthumbnail
     */
    public function setStickerSetThumbnail(
        string $name,
        int $userId,
        string $format,
        InputFile|string|null $thumbnail = null,
    ): bool {
        return $this->call(new SetStickerSetThumbnail(
            name: $name,
            userId: $userId,
            format: $format,
            thumbnail: $thumbnail,
        ));
    }

    /**
     * Use this method to set the thumbnail of a custom emoji sticker set. Returns True on success.
     *
     * @param string $name Sticker set name
     * @param string|null $customEmojiId Custom emoji identifier of a sticker from the sticker set; pass an empty string to drop the thumbnail and use the first sticker as the thumbnail
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setcustomemojistickersetthumbnail
     */
    public function setCustomEmojiStickerSetThumbnail(
        string $name,
        ?string $customEmojiId = null,
    ): bool {
        return $this->call(new SetCustomEmojiStickerSetThumbnail(
            name: $name,
            customEmojiId: $customEmojiId,
        ));
    }

    /**
     * Use this method to delete a sticker set that was created by the bot. Returns True on success.
     *
     * @param string $name Sticker set name
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#deletestickerset
     */
    public function deleteStickerSet(
        string $name,
    ): bool {
        return $this->call(new DeleteStickerSet(
            name: $name,
        ));
    }

    /**
     * Use this method to send rich messages. If the message contains a block with a media element, then the bot must have the right to send the media to the chat. On success, the sent Message is returned.
     *
     * @param InputRichMessage $richMessage The message to be sent
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message will be sent. Bot can send rich messages on behalf of a business account only if the corresponding user can send rich messages.
     * @param int|string|null $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username; required unless the message is sent as an ephemeral reply to a callback query
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the message will be sent; required if the message is sent to a direct messages chat
     * @param EphemeralMessageParameters|null $ephemeralMessageParameters A JSON-serialized object containing the parameters of the ephemeral message to send
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; for private chats only
     * @param SuggestedPostParameters|null $suggestedPostParameters A JSON-serialized object containing the parameters of the suggested post to send; for direct messages chats only. If the message is sent as a reply to another suggested post, then that suggested post is automatically declined.
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove a reply keyboard or to force a reply from the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendrichmessage
     */
    public function sendRichMessage(
        InputRichMessage $richMessage,
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?ReplyParameters $replyParameters = null,
        InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): Message {
        return $this->call(new SendRichMessage(
            richMessage: $richMessage,
            businessConnectionId: $businessConnectionId,
            chatId: $chatId,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            ephemeralMessageParameters: $ephemeralMessageParameters,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            suggestedPostParameters: $suggestedPostParameters,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to stream a partial rich message to a user while the message is being generated. Note that the streamed draft is ephemeral and acts as a temporary 30-second preview - once the output is finalized, you must call sendRichMessage with the complete message to persist it in the user's chat. Returns True on success.
     *
     * @param int $chatId Unique identifier for the target private chat
     * @param int $draftId Unique identifier of the message draft; must be non-zero. Changes to drafts with the same identifier are animated. Otherwise, the draft is replaced without animation.
     * @param InputRichMessage $richMessage The partial message to be streamed. Direct upload of new files and explicit upload of files by a URL isn't supported.
     * @param int|null $messageThreadId Unique identifier for the target message thread
     * @param bool|null $canStop Pass True to show the user a button to stop further drafts. The bot will receive an Update "stopped_message_generation" if the user presses the button.
     * @param bool|null $keepOnStop Pass True to keep the draft in the chat when the button is pressed. The draft will still disappear after a short time or if the bot sends a message. To fully preserve the partial draft, the bot should send it as a new message.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendrichmessagedraft
     */
    public function sendRichMessageDraft(
        int $chatId,
        int $draftId,
        InputRichMessage $richMessage,
        ?int $messageThreadId = null,
        ?bool $canStop = null,
        ?bool $keepOnStop = null,
    ): bool {
        return $this->call(new SendRichMessageDraft(
            chatId: $chatId,
            draftId: $draftId,
            richMessage: $richMessage,
            messageThreadId: $messageThreadId,
            canStop: $canStop,
            keepOnStop: $keepOnStop,
        ));
    }

    /**
     * Use this method to send answers to an inline query. On success, True is returned.
     * No more than 50 results per query are allowed.
     *
     * @param string $inlineQueryId Unique identifier for the answered query
     * @param list<InlineQueryResult> $results A JSON-serialized Array of results for the inline query
     * @param int|null $cacheTime The maximum amount of time in seconds that the result of the inline query may be cached on the server. Defaults to 300.
     * @param bool|null $isPersonal Pass True if results may be cached on the server side only for the user that sent the query. By default, results may be returned to any user who sends the same query.
     * @param string|null $nextOffset Pass the offset that a client should send in the next query with the same text to receive more results. Pass an empty string if there are no more results or if you don't support pagination. Offset length can't exceed 64 bytes.
     * @param InlineQueryResultsButton|null $button A JSON-serialized object describing a button to be shown above inline query results
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#answerinlinequery
     */
    public function answerInlineQuery(
        string $inlineQueryId,
        array $results,
        ?int $cacheTime = null,
        ?bool $isPersonal = null,
        ?string $nextOffset = null,
        ?InlineQueryResultsButton $button = null,
    ): bool {
        return $this->call(new AnswerInlineQuery(
            inlineQueryId: $inlineQueryId,
            results: $results,
            cacheTime: $cacheTime,
            isPersonal: $isPersonal,
            nextOffset: $nextOffset,
            button: $button,
        ));
    }

    /**
     * Use this method to send invoices. On success, the sent Message is returned.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target bot, supergroup, or channel in the format @username
     * @param string $title Product name, 1-32 characters
     * @param string $description Product description, 1-255 characters
     * @param string $payload Bot-defined invoice payload, 1-128 bytes. This will not be displayed to the user, use it for your internal processes.
     * @param string $currency Three-letter ISO 4217 currency code, see more on currencies. Pass "XTR" for payments in Telegram Stars.
     * @param list<LabeledPrice> $prices Price breakdown, a JSON-serialized list of components (e.g. product price, tax, discount, delivery cost, delivery tax, bonus, etc.). Must contain exactly one item for payments in Telegram Stars.
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param int|null $directMessagesTopicId Identifier of the direct messages topic to which the message will be sent; required if the message is sent to a direct messages chat
     * @param string|null $providerToken Payment provider token, obtained via @BotFather. Pass an empty string for payments in Telegram Stars.
     * @param int|null $maxTipAmount The maximum accepted amount for tips in the smallest units of the currency (integer, not float/double). For example, for a maximum tip of US$ 1.45 pass max_tip_amount = 145. See the exp parameter in currencies.json, it shows the number of digits past the decimal point for each currency (2 for the majority of currencies). Defaults to 0. Not supported for payments in Telegram Stars.
     * @param list<int>|null $suggestedTipAmounts A JSON-serialized Array of suggested amounts of tips in the smallest units of the currency (integer, not float/double). At most 4 suggested tip amounts can be specified. The suggested tip amounts must be positive, passed in a strictly increased order and must not exceed max_tip_amount.
     * @param string|null $startParameter Unique deep-linking parameter. If left empty, forwarded copies of the sent message will have a Pay button, allowing multiple users to pay directly from the forwarded message, using the same invoice. If non-empty, forwarded copies of the sent message will have a URL button with a deep link to the bot (instead of a Pay button), with the value used as the start parameter.
     * @param string|null $providerData JSON-serialized data about the invoice, which will be shared with the payment provider. A detailed description of required fields should be provided by the payment provider.
     * @param string|null $photoUrl URL of the product photo for the invoice. Can be a photo of the goods or a marketing image for a service. People like it better when they see what they are paying for.
     * @param int|null $photoSize Photo size in bytes
     * @param int|null $photoWidth Photo width
     * @param int|null $photoHeight Photo height
     * @param bool|null $needName Pass True if you require the user's full name to complete the order. Ignored for payments in Telegram Stars.
     * @param bool|null $needPhoneNumber Pass True if you require the user's phone number to complete the order. Ignored for payments in Telegram Stars.
     * @param bool|null $needEmail Pass True if you require the user's email address to complete the order. Ignored for payments in Telegram Stars.
     * @param bool|null $needShippingAddress Pass True if you require the user's shipping address to complete the order. Ignored for payments in Telegram Stars.
     * @param bool|null $sendPhoneNumberToProvider Pass True if the user's phone number should be sent to the provider. Ignored for payments in Telegram Stars.
     * @param bool|null $sendEmailToProvider Pass True if the user's email address should be sent to the provider. Ignored for payments in Telegram Stars.
     * @param bool|null $isFlexible Pass True if the final price depends on the shipping method. Ignored for payments in Telegram Stars.
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; for private chats only
     * @param SuggestedPostParameters|null $suggestedPostParameters A JSON-serialized object containing the parameters of the suggested post to send; for direct messages chats only. If the message is sent as a reply to another suggested post, then that suggested post is automatically declined.
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|null $replyMarkup A JSON-serialized object for an inline keyboard. If empty, one 'Pay total price' button will be shown. If not empty, the first button must be a Pay button.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendinvoice
     */
    public function sendInvoice(
        int|string $chatId,
        string $title,
        string $description,
        string $payload,
        string $currency,
        array $prices,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?string $providerToken = null,
        ?int $maxTipAmount = null,
        ?array $suggestedTipAmounts = null,
        ?string $startParameter = null,
        ?string $providerData = null,
        ?string $photoUrl = null,
        ?int $photoSize = null,
        ?int $photoWidth = null,
        ?int $photoHeight = null,
        ?bool $needName = null,
        ?bool $needPhoneNumber = null,
        ?bool $needEmail = null,
        ?bool $needShippingAddress = null,
        ?bool $sendPhoneNumberToProvider = null,
        ?bool $sendEmailToProvider = null,
        ?bool $isFlexible = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?ReplyParameters $replyParameters = null,
        ?InlineKeyboardMarkup $replyMarkup = null,
    ): Message {
        return $this->call(new SendInvoice(
            chatId: $chatId,
            title: $title,
            description: $description,
            payload: $payload,
            currency: $currency,
            prices: $prices,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            providerToken: $providerToken,
            maxTipAmount: $maxTipAmount,
            suggestedTipAmounts: $suggestedTipAmounts,
            startParameter: $startParameter,
            providerData: $providerData,
            photoUrl: $photoUrl,
            photoSize: $photoSize,
            photoWidth: $photoWidth,
            photoHeight: $photoHeight,
            needName: $needName,
            needPhoneNumber: $needPhoneNumber,
            needEmail: $needEmail,
            needShippingAddress: $needShippingAddress,
            sendPhoneNumberToProvider: $sendPhoneNumberToProvider,
            sendEmailToProvider: $sendEmailToProvider,
            isFlexible: $isFlexible,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            suggestedPostParameters: $suggestedPostParameters,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to create a link for an invoice. Returns the created invoice link as String on success.
     *
     * @param string $title Product name, 1-32 characters
     * @param string $description Product description, 1-255 characters
     * @param string $payload Bot-defined invoice payload, 1-128 bytes. This will not be displayed to the user, use it for your internal processes.
     * @param string $currency Three-letter ISO 4217 currency code, see more on currencies. Pass "XTR" for payments in Telegram Stars.
     * @param list<LabeledPrice> $prices Price breakdown, a JSON-serialized list of components (e.g. product price, tax, discount, delivery cost, delivery tax, bonus, etc.). Must contain exactly one item for payments in Telegram Stars.
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the link will be created. For payments in Telegram Stars only.
     * @param string|null $providerToken Payment provider token, obtained via @BotFather. Pass an empty string for payments in Telegram Stars.
     * @param int|null $subscriptionPeriod The number of seconds the subscription will be active for before the next payment. The currency must be set to "XTR" (Telegram Stars) if the parameter is used. Currently, it must always be 2592000 (30 days) if specified. Any number of subscriptions can be active for a given bot at the same time, including multiple concurrent subscriptions from the same user. Subscription price must no exceed 10000 Telegram Stars.
     * @param int|null $maxTipAmount The maximum accepted amount for tips in the smallest units of the currency (integer, not float/double). For example, for a maximum tip of US$ 1.45 pass max_tip_amount = 145. See the exp parameter in currencies.json, it shows the number of digits past the decimal point for each currency (2 for the majority of currencies). Defaults to 0. Not supported for payments in Telegram Stars.
     * @param list<int>|null $suggestedTipAmounts A JSON-serialized Array of suggested amounts of tips in the smallest units of the currency (integer, not float/double). At most 4 suggested tip amounts can be specified. The suggested tip amounts must be positive, passed in a strictly increased order and must not exceed max_tip_amount.
     * @param string|null $providerData JSON-serialized data about the invoice, which will be shared with the payment provider. A detailed description of required fields should be provided by the payment provider.
     * @param string|null $photoUrl URL of the product photo for the invoice. Can be a photo of the goods or a marketing image for a service.
     * @param int|null $photoSize Photo size in bytes
     * @param int|null $photoWidth Photo width
     * @param int|null $photoHeight Photo height
     * @param bool|null $needName Pass True if you require the user's full name to complete the order. Ignored for payments in Telegram Stars.
     * @param bool|null $needPhoneNumber Pass True if you require the user's phone number to complete the order. Ignored for payments in Telegram Stars.
     * @param bool|null $needEmail Pass True if you require the user's email address to complete the order. Ignored for payments in Telegram Stars.
     * @param bool|null $needShippingAddress Pass True if you require the user's shipping address to complete the order. Ignored for payments in Telegram Stars.
     * @param bool|null $sendPhoneNumberToProvider Pass True if the user's phone number should be sent to the provider. Ignored for payments in Telegram Stars.
     * @param bool|null $sendEmailToProvider Pass True if the user's email address should be sent to the provider. Ignored for payments in Telegram Stars.
     * @param bool|null $isFlexible Pass True if the final price depends on the shipping method. Ignored for payments in Telegram Stars.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#createinvoicelink
     */
    public function createInvoiceLink(
        string $title,
        string $description,
        string $payload,
        string $currency,
        array $prices,
        ?string $businessConnectionId = null,
        ?string $providerToken = null,
        ?int $subscriptionPeriod = null,
        ?int $maxTipAmount = null,
        ?array $suggestedTipAmounts = null,
        ?string $providerData = null,
        ?string $photoUrl = null,
        ?int $photoSize = null,
        ?int $photoWidth = null,
        ?int $photoHeight = null,
        ?bool $needName = null,
        ?bool $needPhoneNumber = null,
        ?bool $needEmail = null,
        ?bool $needShippingAddress = null,
        ?bool $sendPhoneNumberToProvider = null,
        ?bool $sendEmailToProvider = null,
        ?bool $isFlexible = null,
    ): string {
        return $this->call(new CreateInvoiceLink(
            title: $title,
            description: $description,
            payload: $payload,
            currency: $currency,
            prices: $prices,
            businessConnectionId: $businessConnectionId,
            providerToken: $providerToken,
            subscriptionPeriod: $subscriptionPeriod,
            maxTipAmount: $maxTipAmount,
            suggestedTipAmounts: $suggestedTipAmounts,
            providerData: $providerData,
            photoUrl: $photoUrl,
            photoSize: $photoSize,
            photoWidth: $photoWidth,
            photoHeight: $photoHeight,
            needName: $needName,
            needPhoneNumber: $needPhoneNumber,
            needEmail: $needEmail,
            needShippingAddress: $needShippingAddress,
            sendPhoneNumberToProvider: $sendPhoneNumberToProvider,
            sendEmailToProvider: $sendEmailToProvider,
            isFlexible: $isFlexible,
        ));
    }

    /**
     * If you sent an invoice requesting a shipping address and the parameter is_flexible was specified, the Bot API will send an Update with a shipping_query field to the bot. Use this method to reply to shipping queries. On success, True is returned.
     *
     * @param string $shippingQueryId Unique identifier for the query to be answered
     * @param bool $ok Pass True if delivery to the specified address is possible and False if there are any problems (for example, if delivery to the specified address is not possible)
     * @param list<ShippingOption>|null $shippingOptions Required if ok is True. A JSON-serialized Array of available shipping options.
     * @param string|null $errorMessage Required if ok is False. Error message in human readable form that explains why it is impossible to complete the order (e.g. "Sorry, delivery to your desired address is unavailable"). Telegram will display this message to the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#answershippingquery
     */
    public function answerShippingQuery(
        string $shippingQueryId,
        bool $ok,
        ?array $shippingOptions = null,
        ?string $errorMessage = null,
    ): bool {
        return $this->call(new AnswerShippingQuery(
            shippingQueryId: $shippingQueryId,
            ok: $ok,
            shippingOptions: $shippingOptions,
            errorMessage: $errorMessage,
        ));
    }

    /**
     * Once the user has confirmed their payment and shipping details, the Bot API sends the final confirmation in the form of an Update with the field pre_checkout_query. Use this method to respond to such pre-checkout queries. On success, True is returned. Note: The Bot API must receive an answer within 10 seconds after the pre-checkout query was sent.
     *
     * @param string $preCheckoutQueryId Unique identifier for the query to be answered
     * @param bool $ok Specify True if everything is alright (goods are available, etc.) and the bot is ready to proceed with the order. Use False if there are any problems.
     * @param string|null $errorMessage Required if ok is False. Error message in human readable form that explains the reason for failure to proceed with the checkout (e.g. "Sorry, somebody just bought the last of our amazing black T-shirts while you were busy filling out your payment details. Please choose a different color or garment!"). Telegram will display this message to the user.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#answerprecheckoutquery
     */
    public function answerPreCheckoutQuery(
        string $preCheckoutQueryId,
        bool $ok,
        ?string $errorMessage = null,
    ): bool {
        return $this->call(new AnswerPreCheckoutQuery(
            preCheckoutQueryId: $preCheckoutQueryId,
            ok: $ok,
            errorMessage: $errorMessage,
        ));
    }

    /**
     * A method to get the current Telegram Stars balance of the bot. Requires no parameters. On success, returns a StarAmount object.
     *
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getmystarbalance
     */
    public function getMyStarBalance(): StarAmount
    {
        return $this->call(new GetMyStarBalance());
    }

    /**
     * Returns the bot's Telegram Star transactions in chronological order. On success, returns a StarTransactions object.
     *
     * @param int|null $offset Number of transactions to skip in the response
     * @param int|null $limit The maximum number of transactions to be retrieved. Values between 1-100 are accepted. Defaults to 100.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#getstartransactions
     */
    public function getStarTransactions(
        ?int $offset = null,
        ?int $limit = null,
    ): StarTransactions {
        return $this->call(new GetStarTransactions(
            offset: $offset,
            limit: $limit,
        ));
    }

    /**
     * Refunds a successful payment in Telegram Stars. Returns True on success.
     *
     * @param int $userId Identifier of the user whose payment will be refunded
     * @param string $telegramPaymentChargeId Telegram payment identifier
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#refundstarpayment
     */
    public function refundStarPayment(
        int $userId,
        string $telegramPaymentChargeId,
    ): bool {
        return $this->call(new RefundStarPayment(
            userId: $userId,
            telegramPaymentChargeId: $telegramPaymentChargeId,
        ));
    }

    /**
     * Allows the bot to cancel or re-enable extension of a subscription paid in Telegram Stars. Returns True on success.
     *
     * @param int $userId Identifier of the user whose subscription will be edited
     * @param string $telegramPaymentChargeId Telegram payment identifier for the subscription
     * @param bool $isCanceled Pass True to cancel extension of the user subscription; the subscription must be active up to the end of the current subscription period. Pass False to allow the user to re-enable a subscription that was previously canceled by the bot.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#edituserstarsubscription
     */
    public function editUserStarSubscription(
        int $userId,
        string $telegramPaymentChargeId,
        bool $isCanceled,
    ): bool {
        return $this->call(new EditUserStarSubscription(
            userId: $userId,
            telegramPaymentChargeId: $telegramPaymentChargeId,
            isCanceled: $isCanceled,
        ));
    }

    /**
     * Informs a user that some of the Telegram Passport elements they provided contains errors. The user will not be able to re-submit their Passport to you until the errors are fixed (the contents of the field for which you returned the error must change). Returns True on success.
     * Use this if the data submitted by the user doesn't satisfy the standards your service requires for any reason. For example, if a birthday date seems invalid, a submitted document is blurry, a scan shows evidence of tampering, etc. Supply some details in the error message to make sure the user knows how to correct the issues.
     *
     * @param int $userId User identifier
     * @param list<PassportElementError> $errors A JSON-serialized Array describing the errors
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setpassportdataerrors
     */
    public function setPassportDataErrors(
        int $userId,
        array $errors,
    ): bool {
        return $this->call(new SetPassportDataErrors(
            userId: $userId,
            errors: $errors,
        ));
    }

    /**
     * Use this method to send a game. On success, the sent Message is returned.
     *
     * @param int|string $chatId Unique identifier for the target chat or username of the target bot in the format @username. Games can't be sent to channel direct messages chats and channel chats.
     * @param string $gameShortName Short name of the game, serves as the unique identifier for the game. Set up your games via @BotFather.
     * @param string|null $businessConnectionId Unique identifier of the business connection on behalf of which the message will be sent
     * @param int|null $messageThreadId Unique identifier for the target message thread (topic) of a forum; for forum supergroups and private chats of bots with forum topic mode enabled only
     * @param bool|null $disableNotification Sends the message silently. Users will receive a notification with no sound.
     * @param bool|null $protectContent Protects the contents of the sent message from forwarding and saving
     * @param bool|null $allowPaidBroadcast Pass True to allow up to 1000 messages per second, ignoring broadcasting limits for a fee of 0.1 Telegram Stars per message. The relevant Stars will be withdrawn from the bot's balance.
     * @param string|null $messageEffectId Unique identifier of the message effect to be added to the message; for private chats only
     * @param ReplyParameters|null $replyParameters Description of the message to reply to
     * @param InlineKeyboardMarkup|null $replyMarkup A JSON-serialized object for an inline keyboard. If empty, one 'Play game_title' button will be shown. If not empty, the first button must launch the game.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#sendgame
     */
    public function sendGame(
        int|string $chatId,
        string $gameShortName,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        ?InlineKeyboardMarkup $replyMarkup = null,
    ): Message {
        return $this->call(new SendGame(
            chatId: $chatId,
            gameShortName: $gameShortName,
            businessConnectionId: $businessConnectionId,
            messageThreadId: $messageThreadId,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup,
        ));
    }

    /**
     * Use this method to set the score of the specified user in a game message. On success, if the message is not an inline message, the Message is returned, otherwise True is returned. Returns an error, if the new score is not greater than the user's current score in the chat and force is False.
     *
     * @param int $userId User identifier
     * @param int $score New score, must be non-negative
     * @param bool|null $force Pass True if the high score is allowed to decrease. This can be useful when fixing mistakes or banning cheaters.
     * @param bool|null $disableEditMessage Pass True if the game message should not be automatically edited to include the current scoreboard
     * @param int|null $chatId Required if inline_message_id is not specified. Unique identifier for the target chat.
     * @param int|null $messageId Required if inline_message_id is not specified. Identifier of the sent message.
     * @param string|null $inlineMessageId Required if chat_id and message_id are not specified. Identifier of the inline message.
     *
     * @throws TelegramExceptionInterface
     *
     * @see https://core.telegram.org/bots/api#setgamescore
     */
    public function setGameScore(
        int $userId,
        int $score,
        ?bool $force = null,
        ?bool $disableEditMessage = null,
        ?int $chatId = null,
        ?int $messageId = null,
        ?string $inlineMessageId = null,
    ): Message|bool {
        return $this->call(new SetGameScore(
            userId: $userId,
            score: $score,
            force: $force,
            disableEditMessage: $disableEditMessage,
            chatId: $chatId,
            messageId: $messageId,
            inlineMessageId: $inlineMessageId,
        ));
    }

    /**
     * Use this method to get data for high score tables. Will return the score of the specified user and several of their neighbors in a game. Returns an Array of GameHighScore objects.
     *
     * @param int $userId Target user id
     * @param int|null $chatId Required if inline_message_id is not specified. Unique identifier for the target chat.
     * @param int|null $messageId Required if inline_message_id is not specified. Identifier of the sent message.
     * @param string|null $inlineMessageId Required if chat_id and message_id are not specified. Identifier of the inline message.
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<GameHighScore>
     *
     * @see https://core.telegram.org/bots/api#getgamehighscores
     */
    public function getGameHighScores(
        int $userId,
        ?int $chatId = null,
        ?int $messageId = null,
        ?string $inlineMessageId = null,
    ): array {
        return $this->call(new GetGameHighScores(
            userId: $userId,
            chatId: $chatId,
            messageId: $messageId,
            inlineMessageId: $inlineMessageId,
        ));
    }

    /**
     * @template TResult
     *
     * @param MethodInterface<TResult> $method
     *
     * @throws TelegramExceptionInterface
     *
     * @return TResult
     */
    abstract public function call(MethodInterface $method): mixed;
}
