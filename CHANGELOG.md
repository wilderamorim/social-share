# Changelog

## 3.0.0 (2026-12-28)

- New API: `Share::page($url, $title)` with one method per network and `links()`. No shared static state.
- New networks: Bluesky, Threads and Mastodon. Twitter is now X.
- Options: X hashtags, WhatsApp phone, email body and several recipients.
- Input is validated; everything is percent-encoded.
- Requires PHP 8.3. See UPGRADE.md.

## 2.0.2 (2026-12-28)

- Security: the email link encodes recipient, subject and body. Before, a title could add mail headers or break out
  of the HTML attribute.
- `twitter()` without a username no longer raises a deprecation.
