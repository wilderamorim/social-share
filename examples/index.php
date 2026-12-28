<?php

declare(strict_types=1);

// Run: docker compose run --rm -p 8000:8000 php php -S 0.0.0.0:8000 -t examples
require __DIR__ . '/../vendor/autoload.php';

use ElePHPant\SocialShare\Share;

$page = Share::page('https://github.com/wilderamorim/social-share', 'Social share links for PHP');
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>elephpant/social-share</title>
</head>
<body>
    <h1><?= $escape($page->title) ?></h1>
    <ul>
        <?php foreach ($page->links() as $link): ?>
            <li><a href="<?= $escape($link->url) ?>" target="_blank" rel="noopener"><?= $escape($link->name) ?></a></li>
        <?php endforeach ?>
    </ul>
</body>
</html>
