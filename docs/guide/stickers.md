[← Оглавление](../../README.md#документация)

# Наборы стикеров

```php
use EugeneErg\TelegramBotApiClient\Domain\Sticker\NewSticker;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerFormat;

$stickers = $bot->stickers();
$stickers->create($owner, 'cats_by_my_bot', 'Котики', [
    new NewSticker(LocalFile::fromPath('cat.webp'), StickerFormat::Static, ['🐱'], ['кот']),
]);
$stickers->add($owner, 'cats_by_my_bot', new NewSticker(new FileId($id), StickerFormat::Static, ['😺']));
$set = $stickers->get('cats_by_my_bot');
$stickers->move($set->stickers[1], 0);
```
