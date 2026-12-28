<?php

declare(strict_types=1);

namespace ElePHPant\SocialShare\Tests;

use Closure;
use ElePHPant\SocialShare\Page;
use ElePHPant\SocialShare\Share;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OptionsTest extends TestCase
{
    private const U = 'https%3A%2F%2Fa.com';

    private function page(): Page
    {
        return Share::page('https://a.com', 'T');
    }

    public function test_x_via_and_hashtags_drop_their_prefixes(): void
    {
        self::assertSame(
            'https://x.com/intent/tweet?text=T&url=' . self::U . '&via=wilder_1&hashtags=php%2Coss',
            $this->page()->x(via: '@wilder_1', hashtags: ['#php', 'oss']),
        );
    }

    public function test_empty_options_are_ignored(): void
    {
        $page = $this->page();

        self::assertSame($page->x(), $page->x(via: '', hashtags: []));
        self::assertSame($page->whatsapp(), $page->whatsapp(phone: ''));
        self::assertSame($page->pinterest(), $page->pinterest(image: ''));
        self::assertSame($page->email(), $page->email(to: '', body: ''));
    }

    public function test_whatsapp_phone_keeps_only_digits(): void
    {
        self::assertSame(
            'https://wa.me/5532999998888?text=T%20' . self::U,
            $this->page()->whatsapp(phone: '+55 (32) 99999-8888'),
        );
    }

    public function test_pinterest_image(): void
    {
        self::assertSame(
            'https://www.pinterest.com/pin/create/button/?url=' . self::U . '&media=https%3A%2F%2Fa.com%2Fi.jpg&description=T',
            $this->page()->pinterest(image: 'https://a.com/i.jpg'),
        );
    }

    public function test_email_recipients_stay_readable_and_body_uses_crlf(): void
    {
        self::assertSame(
            'mailto:a@b.com,c%2Bd@e.com?subject=T&body=one%0D%0Atwo%0D%0Athree%0D%0A%0D%0A' . self::U,
            $this->page()->email(to: ' a@b.com , c+d@e.com ', body: "one\ntwo\r\nthree"),
        );
    }

    public function test_email_recipient_cannot_add_headers(): void
    {
        self::assertStringStartsWith('mailto:a%26b@c.com?subject=', $this->page()->email(to: 'a&b@c.com'));
    }

    public function test_email_encodes_an_at_sign_inside_a_quoted_local_part(): void
    {
        self::assertStringStartsWith('mailto:%22a%40x%22@c.com?', $this->page()->email(to: '"a@x"@c.com'));
    }

    /** @return iterable<string, array{Closure(Page): string}> */
    public static function invalidOptions(): iterable
    {
        yield 'via only @' => [static fn(Page $p) => $p->x(via: '@')];
        yield 'via too long' => [static fn(Page $p) => $p->x(via: 'abcdefghijklmnop')];
        yield 'via with space' => [static fn(Page $p) => $p->x(via: 'a b')];
        yield 'via with newline' => [static fn(Page $p) => $p->x(via: "abc\n")];
        yield 'empty hashtag' => [static fn(Page $p) => $p->x(hashtags: [''])];
        yield 'hashtag with comma' => [static fn(Page $p) => $p->x(hashtags: ['a,b'])];
        yield 'hashtag with space' => [static fn(Page $p) => $p->x(hashtags: ['a b'])];
        yield 'hashtag with non-breaking space' => [static fn(Page $p) => $p->x(hashtags: ["a\u{00A0}b"])];
        yield 'hashtag with ideographic space' => [static fn(Page $p) => $p->x(hashtags: ["a\u{3000}b"])];
        yield 'phone with leading zeros' => [static fn(Page $p) => $p->whatsapp(phone: '0055 32 99999 8888')];
        yield 'short phone' => [static fn(Page $p) => $p->whatsapp(phone: '123')];
        yield 'phone with letters' => [static fn(Page $p) => $p->whatsapp(phone: '55abc999999')];
        yield 'only plus' => [static fn(Page $p) => $p->whatsapp(phone: '+')];
        yield 'relative image' => [static fn(Page $p) => $p->pinterest(image: '/i.jpg')];
        yield 'bad recipient' => [static fn(Page $p) => $p->email(to: 'nobody')];
        yield 'recipient with query' => [static fn(Page $p) => $p->email(to: 'a@b.com?bcc=x@y.com')];
        yield 'trailing comma' => [static fn(Page $p) => $p->email(to: 'a@b.com,')];
    }

    /** @param Closure(Page): string $call */
    #[DataProvider('invalidOptions')]
    public function test_invalid_option_is_refused(Closure $call): void
    {
        $this->expectException(InvalidArgumentException::class);

        $call($this->page());
    }
}
