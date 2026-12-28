# Social Share

[![CI](https://github.com/wilderamorim/social-share/actions/workflows/ci.yml/badge.svg)](https://github.com/wilderamorim/social-share/actions/workflows/ci.yml)
[![Latest Version](https://img.shields.io/packagist/v/elephpant/social-share.svg)](https://packagist.org/packages/elephpant/social-share)
[![PHP](https://img.shields.io/packagist/php-v/elephpant/social-share.svg)](https://packagist.org/packages/elephpant/social-share)
[![Downloads](https://img.shields.io/packagist/dt/elephpant/social-share.svg)](https://packagist.org/packages/elephpant/social-share)
[![License](https://img.shields.io/badge/license-MIT-brightgreen.svg)](LICENSE)

Share links for eleven networks, from a URL and a title. No dependencies, no JavaScript, no tracking scripts.
Works in plain PHP and in any framework.

```bash
composer require elephpant/social-share
```

## Usage

```php
use ElePHPant\SocialShare\Share;

$page = Share::page('https://example.com/post', 'My post');

$page->whatsapp();   // https://wa.me/?text=My%20post%20https%3A%2F%2Fexample.com%2Fpost
```

All of them at once:

```php
<?php foreach ($page->links() as $link): ?>
    <a href="<?= htmlspecialchars($link->url) ?>"><?= $link->name ?></a>
<?php endforeach ?>
```

In Blade:

```blade
@foreach (\ElePHPant\SocialShare\Share::page(url()->current(), $post->title)->links() as $link)
    <a href="{{ $link->url }}">{{ $link->name }}</a>
@endforeach
```

Only the ones you want, in your order:

```php
use ElePHPant\SocialShare\Network;

$page->links(Network::WhatsApp, Network::X, Network::Bluesky);
```

## Networks and options

| Method | Options | Notes |
|---|---|---|
| `facebook()` | | |
| `x()` | `via`, `hashtags` | `x(via: 'handle', hashtags: ['php'])` |
| `linkedin()` | | LinkedIn takes only the address |
| `whatsapp()` | `phone` | `whatsapp(phone: '+55 32 99999-8888')` |
| `telegram()` | | |
| `bluesky()` | | |
| `threads()` | | |
| `mastodon()` | | The visitor picks the server |
| `reddit()` | | |
| `pinterest()` | `image` | `pinterest(image: 'https://example.com/a.jpg')` |
| `email()` | `to`, `body` | `email(to: 'a@example.com', body: 'Look at this')` |

`$page->link(Network::X)` gives the same URL as `$page->x()`.

## Safety

- Every value is percent-encoded, so a title cannot add mail headers or query parameters.
- `url` and `image` must be absolute `http` or `https` addresses. Invalid input throws `InvalidArgumentException`.
- Still escape the URL when you print it (`htmlspecialchars` or `{{ }}`): it contains `&`.

The share addresses belong to each network. Facebook and LinkedIn do not document theirs, so they can change
without notice.

## Development

```bash
docker compose run --rm php composer install
docker compose run --rm php composer test
docker compose run --rm php composer stan
docker compose run --rm -p 8000:8000 php php -S 0.0.0.0:8000 -t examples
```

Upgrading from 2.x? See [UPGRADE.md](UPGRADE.md). Security reports: [SECURITY.md](SECURITY.md).

## License

MIT. Made by [Wilder Amorim](https://github.com/wilderamorim).
