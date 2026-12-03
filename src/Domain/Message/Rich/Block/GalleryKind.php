<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

enum GalleryKind
{
    /** all elements at once */
    case Collage;
    /** one element at a time */
    case Slideshow;
}
