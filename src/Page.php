<?php

declare(strict_types=1);

namespace ElePHPant\SocialShare;

use InvalidArgumentException;

/**
 * One page to be shared. Every method returns a ready URL; escape it (htmlspecialchars, {{ }}) when printing.
 */
final readonly class Page
{
    /** Any space, separator or invisible character, in any script. */
    private const BLANK = '\s\p{Z}\p{C}';

    public function __construct(
        public string $url,
        public string $title,
    ) {
        self::assertWebAddress($url, 'url');

        // preg_match() returns false for invalid UTF-8, so that is refused too.
        if (preg_match('/[^' . self::BLANK . ']/u', $title) !== 1) {
            throw new InvalidArgumentException('The title must be non-empty UTF-8 text.');
        }
    }

    public function facebook(): string
    {
        return self::build('https://www.facebook.com/sharer/sharer.php', ['u' => $this->url]);
    }

    /**
     * @param string|null  $via      Your handle, with or without "@"
     * @param list<string> $hashtags With or without "#"
     */
    public function x(?string $via = null, array $hashtags = []): string
    {
        return self::build('https://x.com/intent/tweet', [
            'text' => $this->title,
            'url' => $this->url,
            'via' => self::handle($via),
            'hashtags' => implode(',', array_map(self::hashtag(...), $hashtags)),
        ]);
    }

    public function linkedin(): string
    {
        return self::build('https://www.linkedin.com/sharing/share-offsite/', ['url' => $this->url]);
    }

    /** @param string|null $phone International number; without it the visitor picks the contact */
    public function whatsapp(?string $phone = null): string
    {
        return self::build('https://wa.me/' . self::phone($phone), ['text' => $this->titleAndUrl()]);
    }

    public function telegram(): string
    {
        return self::build('https://t.me/share/url', ['url' => $this->url, 'text' => $this->title]);
    }

    public function bluesky(): string
    {
        return self::build('https://bsky.app/intent/compose', ['text' => $this->titleAndUrl()]);
    }

    public function threads(): string
    {
        return self::build('https://www.threads.com/intent/post', ['text' => $this->title, 'url' => $this->url]);
    }

    /** The visitor chooses the Mastodon server on the official share page. */
    public function mastodon(): string
    {
        return self::build('https://share.joinmastodon.org/', ['text' => $this->titleAndUrl()]);
    }

    public function reddit(): string
    {
        return self::build('https://www.reddit.com/submit', ['url' => $this->url, 'title' => $this->title]);
    }

    /** @param string|null $image Absolute address of the image to pin */
    public function pinterest(?string $image = null): string
    {
        if ($image !== null && $image !== '') {
            self::assertWebAddress($image, 'image');
        }

        return self::build('https://www.pinterest.com/pin/create/button/', [
            'url' => $this->url,
            'media' => $image,
            'description' => $this->title,
        ]);
    }

    /**
     * @param string|null $to   One address, or several separated by commas
     * @param string|null $body Text written before the link
     */
    public function email(?string $to = null, ?string $body = null): string
    {
        $message = $body === null || $body === ''
            ? $this->url
            : preg_replace('/\r\n|\r|\n/', "\r\n", $body) . "\r\n\r\n" . $this->url;

        return self::build('mailto:' . self::recipients($to), ['subject' => $this->title, 'body' => $message]);
    }

    /** The URL of a network, with no options. */
    public function link(Network $network): string
    {
        return match ($network) {
            Network::Facebook => $this->facebook(),
            Network::X => $this->x(),
            Network::LinkedIn => $this->linkedin(),
            Network::WhatsApp => $this->whatsapp(),
            Network::Telegram => $this->telegram(),
            Network::Bluesky => $this->bluesky(),
            Network::Threads => $this->threads(),
            Network::Mastodon => $this->mastodon(),
            Network::Reddit => $this->reddit(),
            Network::Pinterest => $this->pinterest(),
            Network::Email => $this->email(),
        };
    }

    /**
     * Every network, or only the given ones in the given order.
     *
     * @return array<string, Link> Keyed by the network value
     */
    public function links(Network ...$networks): array
    {
        $links = [];

        foreach ($networks ?: Network::cases() as $network) {
            $links[$network->value] = new Link($network, $network->name, $this->link($network));
        }

        return $links;
    }

    private function titleAndUrl(): string
    {
        return $this->title . ' ' . $this->url;
    }

    /** @param array<string, string|null> $query */
    private static function build(string $base, array $query): string
    {
        $query = array_filter($query, static fn(?string $value): bool => $value !== null && $value !== '');

        return $base . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    private static function assertWebAddress(string $address, string $field): void
    {
        $parts = preg_match('/[' . self::BLANK . ']/u', $address) === 0 ? parse_url($address) : false;

        if (
            $parts === false
            || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || ($parts['host'] ?? '') === ''
        ) {
            throw new InvalidArgumentException("The {$field} must be an absolute http or https address.");
        }
    }

    private static function handle(?string $via): ?string
    {
        if ($via === null || $via === '') {
            return null;
        }

        $handle = ltrim($via, '@');

        if (preg_match('/^[A-Za-z0-9_]{1,15}$/D', $handle) !== 1) {
            throw new InvalidArgumentException('The via option must be a valid X handle.');
        }

        return $handle;
    }

    private static function hashtag(string $hashtag): string
    {
        $tag = ltrim($hashtag, '#');

        if ($tag === '' || preg_match('/[,' . self::BLANK . ']/u', $tag) !== 0) {
            throw new InvalidArgumentException('A hashtag cannot be empty or contain spaces or commas.');
        }

        return $tag;
    }

    private static function phone(?string $phone): string
    {
        if ($phone === null || $phone === '') {
            return '';
        }

        $digits = str_replace([' ', '+', '(', ')', '-', '.'], '', $phone);

        if (preg_match('/^[1-9]\d{7,14}$/D', $digits) !== 1) {
            throw new InvalidArgumentException('The phone must be an international number (8 to 15 digits, no leading zero).');
        }

        return $digits;
    }

    private static function recipients(?string $to): string
    {
        if ($to === null || $to === '') {
            return '';
        }

        $addresses = array_map(static function (string $address): string {
            $address = trim($address);

            if (filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
                throw new InvalidArgumentException('Every recipient must be a valid email address.');
            }

            // Only the separating "@" stays readable; anything else that is not unreserved could add headers.
            $at = (int) strrpos($address, '@');

            return rawurlencode(substr($address, 0, $at)) . '@' . rawurlencode(substr($address, $at + 1));
        }, explode(',', $to));

        return implode(',', $addresses);
    }
}
