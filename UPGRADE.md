# Upgrading from 2.x to 3.0

3.0 needs PHP 8.3 and has a new API. `SocialShare` is gone.

| 2.x | 3.0 |
|---|---|
| `$share = new SocialShare($url, $text)` | `$page = Share::page($url, $title)` |
| `$share::facebook()` | `$page->facebook()` |
| `$share::twitter('@me')` | `$page->x(via: '@me')` |
| `$share::linkedin($summary, $source)` | `$page->linkedin()` (LinkedIn does not take them) |
| `$share::pinterest($image)` | `$page->pinterest(image: $image)` |
| `$share::email($recipient)` | `$page->email(to: $recipient)` |
| `whatsapp()`, `telegram()`, `reddit()` | same names |

Also different:

- A relative or non-web URL, an empty title or a malformed email now throws `InvalidArgumentException`.
- Spaces are encoded as `%20` instead of `+`.
- `telegram` uses `t.me`, and `twitter` uses `x.com`.
- Escape the URL when printing it, as the README shows.
