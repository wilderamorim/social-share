<?php

declare(strict_types=1);

namespace ElePHPant\SocialShare;

final readonly class Link
{
    public function __construct(
        public Network $network,
        public string $name,
        public string $url,
    ) {}
}
