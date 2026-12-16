<?php
declare(strict_types=1);

const STORAGE = __DIR__ . '/../storage';

function cfg(string $key, $default = '')
{
    static $c = null;
    $c ??= require __DIR__ . '/../config.php';
    return $c[$key] ?? $default;
}

function e(string $s): string
{
    return htmlspecialchars($s, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function clean(?string $s, int $max): string
{
    $s = trim((string) $s);
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $s) ?? '';
    return mb_substr($s, 0, $max);
}

/** Telegram Bot API chaqiruvi. Muvaffaqiyatda true, aks holda false qaytaradi. */
function tg(string $method, array $params): bool
{
    $token = (string) cfg('bot_token');
    if ($token === '' || ! function_exists('curl_init')) {
        return false;
    }
    $ch = curl_init("https://api.telegram.org/bot{$token}/{$method}");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $params,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    $out = curl_exec($ch);
    curl_close($ch);
    $j = is_string($out) ? json_decode($out, true) : null;
    if (! is_array($j) || empty($j['ok'])) {
        log_line('telegram_error', ['method' => $method, 'response' => $j['description'] ?? 'no response']);
        return false;
    }
    return true;
}

function send_to_group(string $html): bool
{
    $chat = (string) cfg('group_chat_id');
    if ($chat === '') {
        return false;
    }
    return tg('sendMessage', [
        'chat_id' => $chat,
        'text' => $html,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => 'true',
    ]);
}

function log_line(string $file, array $data): void
{
    if (! is_dir(STORAGE)) {
        @mkdir(STORAGE, 0775, true);
    }
    $data = ['at' => date('c')] + $data;
    @file_put_contents(STORAGE . "/{$file}.log", json_encode($data, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
}

/** Zaxira nusxa: Telegram ishlamasa ham fikrlar yo'qolmaydi. */
function save_feedback(array $row): void
{
    log_line('feedback', $row);
}

/** Oddiy fayl asosidagi limit. true — ruxsat berildi. */
function allow(string $key, int $perHour): bool
{
    $dir = STORAGE . '/rate';
    if (! is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $f = $dir . '/' . md5($key) . '.json';
    $now = time();
    $hits = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
    $hits = array_values(array_filter($hits, fn ($t) => $t > $now - 3600));
    if (count($hits) >= $perHour) {
        return false;
    }
    $hits[] = $now;
    @file_put_contents($f, json_encode($hits), LOCK_EX);
    return true;
}

const ROLES = [
    'Dasturlashni endi boshlayapman', 'Junior dasturchi', 'Middle dasturchi',
    'Senior dasturchi', 'Ustoz / mentor', 'Boshqa',
];
const LIKED = [
    'Topshiriqlar', 'Loyihalar', 'Akademiya', 'Intervyu savollari', 'Forum', 'XP va darajalar', 'Dizayn',
];

/** Forma va bot uchun yagona guruh xabari. $d kalitlari: name, username, role, rating, liked, likes, issues, wishes, contact */
function format_feedback(array $d, string $sourceLabel): string
{
    $name = (string) ($d['name'] ?? '');
    $user = (string) ($d['username'] ?? '');
    $lines = ['📝 <b>Yangi fikr</b> (' . e($sourceLabel) . ')', ''];
    $who = $name !== '' ? e($name) : 'ko\'rsatilmagan';
    $lines[] = '👤 <b>Ism:</b> ' . $who . ($user !== '' ? ' (@' . e($user) . ')' : '');
    if (($d['lang'] ?? '') !== '') {
        $lines[] = '🌐 <b>Til:</b> ' . ($d['lang'] === 'ru' ? 'Русский' : 'O\'zbekcha');
    }
    if (($d['role'] ?? '') !== '') {
        $lines[] = '🎓 <b>Daraja:</b> ' . e($d['role']);
    }
    if (($d['rating'] ?? 0) > 0) {
        $lines[] = '⭐ <b>Baho:</b> ' . (int) $d['rating'] . '/5';
    }
    if (! empty($d['liked'])) {
        $lines[] = '👍 <b>Yoqqan imkoniyatlar:</b> ' . e(implode(', ', $d['liked']));
    }
    foreach (['likes' => '✅ <b>Yoqqani:</b>', 'issues' => '⚠️ <b>Kamchiliklar:</b>', 'wishes' => '💡 <b>Takliflar:</b>'] as $k => $title) {
        if (($d[$k] ?? '') !== '') {
            $lines[] = "\n" . $title . "\n" . e($d[$k]);
        }
    }
    if (($d['contact'] ?? '') !== '') {
        $lines[] = "\n📬 <b>Aloqa:</b> " . e($d['contact']);
    }
    return implode("\n", $lines);
}

function json_out(int $code, array $data): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
