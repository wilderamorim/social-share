<?php

declare(strict_types=1);

namespace ElePHPant\SocialShare;

final class Share
{
    /**
     * @param string $url   Absolute http(s) address of the page being shared
     * @param string $title Title or text that goes along with it
     */
    public static function page(string $url, string $title): Page
    {
        return new Page($url, $title);
    }
}
