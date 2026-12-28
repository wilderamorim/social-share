<?php

declare(strict_types=1);

namespace ElePHPant\SocialShare;

/** The order of the cases is the order of Page::links(). */
enum Network: string
{
    case Facebook = 'facebook';
    case X = 'x';
    case LinkedIn = 'linkedin';
    case WhatsApp = 'whatsapp';
    case Telegram = 'telegram';
    case Bluesky = 'bluesky';
    case Threads = 'threads';
    case Mastodon = 'mastodon';
    case Reddit = 'reddit';
    case Pinterest = 'pinterest';
    case Email = 'email';
}
