<?php

declare(strict_types=1);

namespace ElePHPant\SocialShare\Tests;

use ElePHPant\SocialShare\Network;
use ElePHPant\SocialShare\Share;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PageTest extends TestCase
{
    private const URL = 'https://example.com/post?a=1&b=2#top';
    private const TITLE = 'Café & "PHP" #1 🐘';
    private const U = 'https%3A%2F%2Fexample.com%2Fpost%3Fa%3D1%26b%3D2%23top';
    private const T = 'Caf%C3%A9%20%26%20%22PHP%22%20%231%20%F0%9F%90%98';

    /** @return iterable<string, array{Network, string}> */
    public static function links(): iterable
    {
        yield 'facebook' => [Network::Facebook, 'https://www.facebook.com/sharer/sharer.php?u=' . self::U];
        yield 'x' => [Network::X, 'https://x.com/intent/tweet?text=' . self::T . '&url=' . self::U];
        yield 'linkedin' => [Network::LinkedIn, 'https://www.linkedin.com/sharing/share-offsite/?url=' . self::U];
        yield 'whatsapp' => [Network::WhatsApp, 'https://wa.me/?text=' . self::T . '%20' . self::U];
        yield 'telegram' => [Network::Telegram, 'https://t.me/share/url?url=' . self::U . '&text=' . self::T];
        yield 'bluesky' => [Network::Bluesky, 'https://bsky.app/intent/compose?text=' . self::T . '%20' . self::U];
        yield 'threads' => [Network::Threads, 'https://www.threads.com/intent/post?text=' . self::T . '&url=' . self::U];
        yield 'mastodon' => [Network::Mastodon, 'https://share.joinmastodon.org/?text=' . self::T . '%20' . self::U];
        yield 'reddit' => [Network::Reddit, 'https://www.reddit.com/submit?url=' . self::U . '&title=' . self::T];
        yield 'pinterest' => [Network::Pinterest, 'https://www.pinterest.com/pin/create/button/?url=' . self::U . '&description=' . self::T];
        yield 'email' => [Network::Email, 'mailto:?subject=' . self::T . '&body=' . self::U];
    }

    #[DataProvider('links')]
    public function test_link_and_method_give_the_same_url(Network $network, string $expected): void
    {
        $page = Share::page(self::URL, self::TITLE);

        self::assertSame($expected, $page->link($network));
        self::assertSame($expected, $page->{$network->value}());
    }

    public function test_links_lists_every_network_in_enum_order(): void
    {
        $links = Share::page(self::URL, self::TITLE)->links();

        self::assertSame(
            ['facebook', 'x', 'linkedin', 'whatsapp', 'telegram', 'bluesky', 'threads', 'mastodon', 'reddit', 'pinterest', 'email'],
            array_keys($links),
        );
        self::assertSame(
            ['Facebook', 'X', 'LinkedIn', 'WhatsApp', 'Telegram', 'Bluesky', 'Threads', 'Mastodon', 'Reddit', 'Pinterest', 'Email'],
            array_values(array_map(static fn($link) => $link->name, $links)),
        );
        self::assertSame(Network::X, $links['x']->network);
        self::assertStringStartsWith('https://x.com/', $links['x']->url);
    }

    public function test_links_keeps_the_requested_order_without_repeating(): void
    {
        $links = Share::page(self::URL, self::TITLE)->links(Network::WhatsApp, Network::X, Network::WhatsApp);

        self::assertSame(['whatsapp', 'x'], array_keys($links));
    }

    public function test_two_pages_do_not_share_state(): void
    {
        $first = Share::page('https://a.com', 'A');
        Share::page('https://b.com', 'B');

        self::assertSame('https://a.com', $first->url);
        self::assertSame('https://www.facebook.com/sharer/sharer.php?u=https%3A%2F%2Fa.com', $first->facebook());
    }

    public function test_accented_path_is_accepted(): void
    {
        self::assertSame('https://example.com/ação', Share::page('https://example.com/ação', 't')->url);
    }

    /** @return iterable<string, array{string, string}> */
    public static function invalidPages(): iterable
    {
        yield 'relative' => ['/post', 't'];
        yield 'javascript' => ['javascript:alert(1)', 't'];
        yield 'ftp' => ['ftp://example.com', 't'];
        yield 'no host' => ['https:///x', 't'];
        yield 'space' => ['https://example.com/a b', 't'];
        yield 'newline' => ["https://example.com/\n", 't'];
        yield 'empty title' => ['https://example.com', ''];
        yield 'blank title' => ['https://example.com', " \n "];
        yield 'unicode blank title' => ['https://example.com', "\u{00A0}\u{3000}\u{200B}\f"];
        yield 'title not utf-8' => ['https://example.com', "\xff"];
        yield 'non-breaking space in url' => ["https://example.com/a\u{00A0}b", 't'];
        yield 'line separator in url' => ["https://example.com/a\u{2028}b", 't'];
        yield 'url not utf-8' => ["https://\xff.com/", 't'];
    }

    #[DataProvider('invalidPages')]
    public function test_invalid_page_is_refused(string $url, string $title): void
    {
        $this->expectException(InvalidArgumentException::class);

        Share::page($url, $title);
    }
}
