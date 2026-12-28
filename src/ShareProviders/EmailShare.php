<?php

namespace ElePHPant\SocialShare\ShareProviders;

use ElePHPant\SocialShare\Contracts\ShareableInterface;
use ElePHPant\SocialShare\Traits\ShareUrlBuilderTrait;

class EmailShare implements ShareableInterface
{
    use ShareUrlBuilderTrait;

    public function generateUrl(?string $recipientEmail = null): string
    {
        // Keep "@" and "," readable; everything else could add headers or leave the href attribute.
        $recipient = str_replace(['%40', '%2C'], ['@', ','], rawurlencode($recipientEmail ?? ''));
        $subject = rawurlencode($this->context->getText());
        $body = rawurlencode($this->context->getUrl());

        return "mailto:{$recipient}?subject={$subject}&body={$body}";
    }
}