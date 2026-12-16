<?php
declare(strict_types=1);

/*
 * Bir marta ishga tushiriladi (faqat buyruq satridan):
 *   php api/set-webhook.php https://sizning-domen.uz/landing/api/webhook.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/bootstrap.php';

$url = $argv[1] ?? '';
if (! str_starts_with($url, 'https://')) {
    fwrite(STDERR, "Webhook manzili https:// bilan boshlanishi kerak.\n");
    exit(1);
}
if (cfg('bot_token') === '' || cfg('webhook_secret') === '') {
    fwrite(STDERR, "config.php da bot_token va webhook_secret ni to'ldiring.\n");
    exit(1);
}

$ok = tg('setWebhook', [
    'url' => $url,
    'secret_token' => cfg('webhook_secret'),
    'allowed_updates' => json_encode(['message', 'callback_query']),
    'drop_pending_updates' => 'true',
]);

echo $ok ? "Webhook ulandi.\n" : "Xatolik. storage/telegram_error.log ni tekshiring.\n";
exit($ok ? 0 : 1);
