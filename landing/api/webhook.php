<?php
declare(strict_types=1);

/*
 * Telegram webhook: CodinityBot (o'zbek va rus tillarida) orqali bosqichma-bosqich forma
 * va erkin matnli fikrlarni qabul qiladi, so'ng CodinityForm guruhiga yuboradi.
 * Webhook'ni api/set-webhook.php orqali ulang.
 */

require __DIR__ . '/bootstrap.php';

// Faqat Telegram yuborgan so'rovlar (secret_token sarlavhasi)
$secret = (string) cfg('webhook_secret');
$given = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '';
if ($secret === '' || ! hash_equals($secret, $given)) {
    http_response_code(403);
    exit;
}

const STEPS = ['name', 'role', 'rating', 'liked', 'likes', 'issues', 'wishes', 'contact'];

const ROLES_RU = ['Только начинаю программировать', 'Junior-разработчик', 'Middle-разработчик', 'Senior-разработчик', 'Наставник / ментор', 'Другое'];
const LIKED_RU = ['Задания', 'Проекты', 'Академия', 'Вопросы для собеседования', 'Форум', 'XP и уровни', 'Дизайн'];

// ---------- tarjimalar ----------

const TEXT = [
    'uz' => [
        'skip' => 'O\'tkazib yuborish ➡️', 'cancel' => 'Bekor qilish ✖️', 'done' => 'Tayyor ➡️',
        'name_tg' => 'Ismim: %s',
        'q_name' => "Ismingiz nima?\nIsmni yozing yoki tugmani bosing.",
        'q_role' => 'Siz kimsiz?',
        'q_rating' => 'Platformaga umumiy bahoyingiz? (1 — yomon, 5 — a\'lo)',
        'q_liked' => 'Qaysi imkoniyatlar yoqdi? Bir nechtasini tanlab, «Tayyor» ni bosing.',
        'q_likes' => '✅ Yana nima yoqdi? Matn yozing.',
        'q_issues' => '⚠️ Qanday kamchiliklar bor? Nima noqulay yoki tushunarsiz bo\'ldi?',
        'q_wishes' => '💡 Qanday imkoniyatlar qo\'shilsin?',
        'q_contact' => '📬 Aloqa uchun Telegram yoki email qoldirasizmi? (ixtiyoriy)',
        'begin' => "Boshladik! 🚀 Har bir savolni o'tkazib yuborishingiz mumkin. Jarayonni istalgan vaqtda /cancel bilan to'xtatasiz.",
        'empty' => 'Hech qanday fikr kiritilmadi, shuning uchun hech narsa yuborilmadi. Qayta boshlash: /feedback',
        'toomany' => 'Juda ko\'p xabar yubordingiz. Birozdan so\'ng yana yozing.',
        'thanks' => 'Rahmat! Fikringiz qabul qilindi. 🙌',
        'thanks_free' => "Rahmat! Fikringiz qabul qilindi. 🙌\nBatafsilroq yozmoqchi bo'lsangiz: /feedback",
        'saved_fail' => 'Fikringiz saqlandi, lekin yetkazishda vaqtincha muammo bo\'ldi. Rahmat!',
        'welcome' => "Salom! 👋 Men <b>Codinity</b> botiman.\n\nPlatforma haqidagi fikringizni bosqichma-bosqich qoldirishingiz mumkin: nima yoqdi, qanday kamchiliklar bor va yana nimalar qo'shilsin.\n\nYoki oddiy xabar sifatida yozing, u ham jamoaga yetkaziladi.\n\nTilni almashtirish: /lang",
        'start_btn' => '📝 Fikr qoldirish',
        'stale' => 'Bu so\'rov eskirgan. Qayta boshlash: /feedback',
        'cancelled' => 'Bekor qilindi. Qayta boshlash uchun /feedback ni yuboring.',
        'use_buttons' => 'Iltimos, yuqoridagi tugmalardan birini tanlang yoki /skip yuboring.',
        'no_form' => 'Hozir to\'ldirilayotgan forma yo\'q. Boshlash: /feedback',
        'unknown' => 'Bu buyruq tanilmadi. Fikr qoldirish: /feedback',
        'only_text' => 'Hozircha faqat matnli xabarlar qabul qilinadi.',
        'lang_pick' => 'Tilni tanlang / Выберите язык:',
        'lang_set' => 'Til o\'zgartirildi: O\'zbekcha ✅',
    ],
    'ru' => [
        'skip' => 'Пропустить ➡️', 'cancel' => 'Отмена ✖️', 'done' => 'Готово ➡️',
        'name_tg' => 'Меня зовут: %s',
        'q_name' => "Как вас зовут?\nНапишите имя или нажмите кнопку.",
        'q_role' => 'Кто вы?',
        'q_rating' => 'Ваша общая оценка платформы? (1 — плохо, 5 — отлично)',
        'q_liked' => 'Какие возможности понравились? Выберите несколько и нажмите «Готово».',
        'q_likes' => '✅ Что ещё понравилось? Напишите текстом.',
        'q_issues' => '⚠️ Какие есть недостатки? Что было неудобным или непонятным?',
        'q_wishes' => '💡 Какие возможности стоит добавить?',
        'q_contact' => '📬 Оставите Telegram или email для связи? (необязательно)',
        'begin' => "Начинаем! 🚀 На любой вопрос можно не отвечать. Остановить процесс можно в любой момент командой /cancel.",
        'empty' => 'Ничего не введено, поэтому ничего не отправлено. Начать заново: /feedback',
        'toomany' => 'Вы отправили слишком много сообщений. Попробуйте чуть позже.',
        'thanks' => 'Спасибо! Ваш отзыв принят. 🙌',
        'thanks_free' => "Спасибо! Ваш отзыв принят. 🙌\nЕсли хотите написать подробнее: /feedback",
        'saved_fail' => 'Ваш отзыв сохранён, но при доставке возникла временная проблема. Спасибо!',
        'welcome' => "Привет! 👋 Я бот <b>Codinity</b>.\n\nВы можете оставить отзыв о платформе шаг за шагом: что понравилось, какие есть недостатки и что ещё стоит добавить.\n\nИли просто напишите сообщение, оно тоже дойдёт до команды.\n\nСменить язык: /lang",
        'start_btn' => '📝 Оставить отзыв',
        'stale' => 'Этот запрос устарел. Начать заново: /feedback',
        'cancelled' => 'Отменено. Чтобы начать заново, отправьте /feedback.',
        'use_buttons' => 'Пожалуйста, выберите одну из кнопок выше или отправьте /skip.',
        'no_form' => 'Сейчас нет заполняемой формы. Начать: /feedback',
        'unknown' => 'Эта команда не распознана. Оставить отзыв: /feedback',
        'only_text' => 'Пока принимаются только текстовые сообщения.',
        'lang_pick' => 'Tilni tanlang / Выберите язык:',
        'lang_set' => 'Язык изменён: Русский ✅',
    ],
];

function lang_file(int $chat): string
{
    $dir = STORAGE . '/lang';
    if (! is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return $dir . '/' . $chat . '.txt';
}

function L(int $chat): string
{
    $f = lang_file($chat);
    $l = is_file($f) ? trim((string) file_get_contents($f)) : '';
    return isset(TEXT[$l]) ? $l : 'uz';
}

function lang_set(int $chat, string $l): void
{
    if (isset(TEXT[$l])) {
        @file_put_contents(lang_file($chat), $l, LOCK_EX);
    }
}

/** Birinchi murojaatda Telegram til kodidan tilni aniqlaydi. */
function lang_detect(int $chat, array $from): void
{
    if (! is_file(lang_file($chat))) {
        lang_set($chat, in_array($from['language_code'] ?? '', ['ru', 'be', 'uk', 'kk'], true) ? 'ru' : 'uz');
    }
}

function t(int $chat, string $key, string ...$args): string
{
    $s = TEXT[L($chat)][$key] ?? $key;
    return $args ? vsprintf($s, $args) : $s;
}

function role_label(int $chat, int $i): string
{
    return L($chat) === 'ru' ? ROLES_RU[$i] : ROLES[$i];
}

function liked_label(int $chat, int $i): string
{
    return L($chat) === 'ru' ? LIKED_RU[$i] : LIKED[$i];
}

// ---------- yordamchilar ----------

function kb(array $rows): string
{
    return json_encode(['inline_keyboard' => array_values(array_filter($rows))], JSON_UNESCAPED_UNICODE);
}

function say(int $chat, string $html, ?string $markup = null): void
{
    $p = ['chat_id' => $chat, 'text' => $html, 'parse_mode' => 'HTML'];
    if ($markup !== null) {
        $p['reply_markup'] = $markup;
    }
    tg('sendMessage', $p);
}

function state_file(int $chat): string
{
    $dir = STORAGE . '/state';
    if (! is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return $dir . '/' . $chat . '.json';
}

function state_get(int $chat): ?array
{
    $f = state_file($chat);
    if (! is_file($f)) {
        return null;
    }
    $s = json_decode((string) file_get_contents($f), true);
    if (! is_array($s) || ($s['at'] ?? 0) < time() - 86400) {
        @unlink($f);
        return null;
    }
    return $s;
}

function state_put(int $chat, array $s): void
{
    $s['at'] = time();
    @file_put_contents(state_file($chat), json_encode($s, JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function state_drop(int $chat): void
{
    @unlink(state_file($chat));
}

function skip_row(int $chat): array
{
    return [['text' => t($chat, 'skip'), 'callback_data' => 'skip'], ['text' => t($chat, 'cancel'), 'callback_data' => 'cancel']];
}

function lang_row(): array
{
    return [['text' => '🇺🇿 O\'zbekcha', 'callback_data' => 'lang:uz'], ['text' => '🇷🇺 Русский', 'callback_data' => 'lang:ru']];
}

function liked_markup(int $chat, array $selected): string
{
    $rows = [];
    foreach (array_chunk(array_keys(LIKED), 2) as $chunk) {
        $row = [];
        foreach ($chunk as $i) {
            $row[] = ['text' => (in_array($i, $selected, true) ? '✅ ' : '') . liked_label($chat, $i), 'callback_data' => 'liked:' . $i];
        }
        $rows[] = $row;
    }
    $rows[] = [['text' => t($chat, 'done'), 'callback_data' => 'liked_done'], ['text' => t($chat, 'cancel'), 'callback_data' => 'cancel']];
    return kb($rows);
}

/** Joriy bosqich savolini yuboradi. */
function ask(int $chat, array $s): void
{
    $n = array_search($s['step'], STEPS, true) + 1;
    $tag = '<i>' . $n . '/' . count(STEPS) . '</i>  ';
    switch ($s['step']) {
        case 'name':
            $first = (string) ($s['first'] ?? '');
            $row = $first !== '' ? [['text' => t($chat, 'name_tg', mb_substr($first, 0, 30)), 'callback_data' => 'name_tg']] : [];
            say($chat, $tag . t($chat, 'q_name'), kb([$row, skip_row($chat)]));
            break;
        case 'role':
            $rows = [];
            foreach (array_keys(ROLES) as $i) {
                $rows[] = [['text' => role_label($chat, $i), 'callback_data' => 'role:' . $i]];
            }
            $rows[] = skip_row($chat);
            say($chat, $tag . t($chat, 'q_role'), kb($rows));
            break;
        case 'rating':
            say($chat, $tag . t($chat, 'q_rating'), kb([
                array_map(fn ($i) => ['text' => (string) $i, 'callback_data' => 'rate:' . $i], range(1, 5)),
                skip_row($chat),
            ]));
            break;
        case 'liked':
            say($chat, $tag . t($chat, 'q_liked'), liked_markup($chat, $s['d']['liked_idx'] ?? []));
            break;
        default: // likes, issues, wishes, contact
            say($chat, $tag . t($chat, 'q_' . $s['step']), kb([skip_row($chat)]));
    }
}

function begin(int $chat, array $from): void
{
    $s = ['step' => 'name', 'd' => [], 'username' => (string) ($from['username'] ?? ''), 'first' => (string) ($from['first_name'] ?? '')];
    state_put($chat, $s);
    say($chat, t($chat, 'begin'));
    ask($chat, $s);
}

function advance(int $chat, array $s): void
{
    $i = array_search($s['step'], STEPS, true);
    if ($i === count(STEPS) - 1) {
        finish($chat, $s);
        return;
    }
    $s['step'] = STEPS[$i + 1];
    state_put($chat, $s);
    ask($chat, $s);
}

function finish(int $chat, array $s): void
{
    state_drop($chat);
    $d = $s['d'];
    // Guruh jamoasi uchun rol va imkoniyatlar doim o'zbekcha yoziladi
    $d['liked'] = array_map(fn ($i) => LIKED[$i], $d['liked_idx'] ?? []);
    $d['username'] = $s['username'] ?? '';
    $d['lang'] = L($chat);
    $empty = ($d['likes'] ?? '') === '' && ($d['issues'] ?? '') === '' && ($d['wishes'] ?? '') === '' && ($d['rating'] ?? 0) === 0;
    if ($empty) {
        say($chat, t($chat, 'empty'));
        return;
    }
    if (! allow('bot:' . $chat, (int) cfg('bot_per_hour', 10))) {
        say($chat, t($chat, 'toomany'));
        return;
    }
    save_feedback(['source' => 'bot-form', 'tg_id' => $chat] + $d);
    if (send_to_group(format_feedback($d, 'CodinityBot'))) {
        say($chat, t($chat, 'thanks'));
    } else {
        log_line('delivery_failed', ['source' => 'bot-form']);
        say($chat, t($chat, 'saved_fail'));
    }
}

function welcome(int $chat): void
{
    say($chat, t($chat, 'welcome'), kb([[['text' => t($chat, 'start_btn'), 'callback_data' => 'start']], lang_row()]));
}

// ---------- ishlovchilar ----------

function handle_callback(int $chat, string $data, int $msgId, array $from): void
{
    if (str_starts_with($data, 'lang:')) {
        lang_set($chat, substr($data, 5));
        $s = state_get($chat);
        say($chat, t($chat, 'lang_set'));
        $s !== null ? ask($chat, $s) : welcome($chat);
        return;
    }
    if ($data === 'start') {
        begin($chat, $from);
        return;
    }
    $s = state_get($chat);
    if ($s === null) {
        say($chat, t($chat, 'stale'));
        return;
    }
    if ($data === 'cancel') {
        state_drop($chat);
        say($chat, t($chat, 'cancelled'));
        return;
    }
    $step = $s['step'];

    if ($data === 'liked_done' && $step === 'liked') {
        advance($chat, $s);
        return;
    }
    if (str_starts_with($data, 'liked:') && $step === 'liked') {
        $i = (int) substr($data, 6);
        if (! isset(LIKED[$i])) {
            return;
        }
        $sel = $s['d']['liked_idx'] ?? [];
        $sel = in_array($i, $sel, true) ? array_values(array_diff($sel, [$i])) : array_merge($sel, [$i]);
        $s['d']['liked_idx'] = $sel;
        state_put($chat, $s);
        tg('editMessageReplyMarkup', ['chat_id' => $chat, 'message_id' => $msgId, 'reply_markup' => liked_markup($chat, $sel)]);
        return;
    }
    if ($data === 'skip') {
        advance($chat, $s);
        return;
    }
    if ($data === 'name_tg' && $step === 'name') {
        $s['d']['name'] = clean($s['first'] ?? '', 80);
        advance($chat, $s);
        return;
    }
    if (str_starts_with($data, 'role:') && $step === 'role') {
        $i = (int) substr($data, 5);
        if (isset(ROLES[$i])) {
            $s['d']['role'] = ROLES[$i];
            advance($chat, $s);
        }
        return;
    }
    if (str_starts_with($data, 'rate:') && $step === 'rating') {
        $r = (int) substr($data, 5);
        if ($r >= 1 && $r <= 5) {
            $s['d']['rating'] = $r;
            advance($chat, $s);
        }
    }
}

function handle_message(int $chat, array $from, string $text): void
{
    $cmd = str_starts_with($text, '/') ? strtolower(strtok($text, " @\n")) : '';

    if ($cmd === '/cancel') {
        state_drop($chat);
        say($chat, t($chat, 'cancelled'));
        return;
    }
    if ($cmd === '/feedback') {
        begin($chat, $from);
        return;
    }
    if ($cmd === '/lang') {
        say($chat, t($chat, 'lang_pick'), kb([lang_row()]));
        return;
    }
    if ($cmd === '/start' || $cmd === '/help') {
        welcome($chat);
        return;
    }
    if ($cmd === '/skip') {
        $s = state_get($chat);
        $s !== null ? advance($chat, $s) : say($chat, t($chat, 'no_form'));
        return;
    }
    if ($cmd !== '') {
        say($chat, t($chat, 'unknown'));
        return;
    }
    if ($text === '') {
        say($chat, t($chat, 'only_text'));
        return;
    }

    // Forma jarayonida matn javob sifatida qabul qilinadi
    $s = state_get($chat);
    if ($s !== null) {
        $step = $s['step'];
        if (in_array($step, ['role', 'rating', 'liked'], true)) {
            say($chat, t($chat, 'use_buttons'));
            return;
        }
        $limit = ['name' => 80, 'contact' => 120][$step] ?? 1000;
        $s['d'][$step] = clean($text, $limit);
        advance($chat, $s);
        return;
    }

    // Forma boshlanmagan: erkin matn to'g'ridan-to'g'ri fikr sifatida yuboriladi
    if (! allow('bot:' . $chat, (int) cfg('bot_per_hour', 10))) {
        say($chat, t($chat, 'toomany'));
        return;
    }
    $d = [
        'name' => clean(trim(($from['first_name'] ?? '') . ' ' . ($from['last_name'] ?? '')), 80),
        'username' => clean($from['username'] ?? '', 64),
        'lang' => L($chat),
        'likes' => '', 'issues' => '', 'wishes' => '', 'contact' => '',
    ];
    save_feedback(['source' => 'bot', 'tg_id' => $chat, 'text' => $text] + $d);
    $html = format_feedback($d, 'CodinityBot') . "\n\n💬 <b>Xabar:</b>\n" . e(mb_substr($text, 0, 2500));
    if (send_to_group($html)) {
        say($chat, t($chat, 'thanks_free'));
    } else {
        log_line('delivery_failed', ['source' => 'bot']);
        say($chat, t($chat, 'saved_fail'));
    }
}

// ---------- kirish ----------

$update = json_decode((string) file_get_contents('php://input'), true);
if (! is_array($update)) {
    http_response_code(200);
    exit;
}

if (isset($update['callback_query'])) {
    $cq = $update['callback_query'];
    tg('answerCallbackQuery', ['callback_query_id' => (string) ($cq['id'] ?? '')]);
    $m = $cq['message'] ?? [];
    if (($m['chat']['type'] ?? '') === 'private') {
        $chat = (int) $m['chat']['id'];
        lang_detect($chat, $cq['from'] ?? []);
        handle_callback($chat, (string) ($cq['data'] ?? ''), (int) ($m['message_id'] ?? 0), $cq['from'] ?? []);
    }
    http_response_code(200);
    exit;
}

$m = $update['message'] ?? null;
if (is_array($m) && ($m['chat']['type'] ?? '') === 'private') {
    $chat = (int) $m['chat']['id'];
    lang_detect($chat, $m['from'] ?? []);
    handle_message($chat, $m['from'] ?? [], clean($m['text'] ?? '', 3000));
}
http_response_code(200);
