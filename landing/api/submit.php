<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_out(405, ['ok' => false, 'error' => 'Faqat POST so\'rov qabul qilinadi.']);
}

// Bot tuzoq maydoni: odam to'ldirmaydi. Jimgina "muvaffaqiyat" deymiz.
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    json_out(200, ['ok' => true]);
}

$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
if (! allow('form:' . $ip, (int) cfg('form_per_hour', 5))) {
    json_out(429, ['ok' => false, 'error' => 'Juda ko\'p so\'rov yuborildi. Birozdan so\'ng qayta urinib ko\'ring.']);
}

$name = clean($_POST['name'] ?? '', 80);
$role = (string) ($_POST['role'] ?? '');
$role = in_array($role, ROLES, true) ? $role : '';
$rating = (int) ($_POST['rating'] ?? 0);
$rating = ($rating >= 1 && $rating <= 5) ? $rating : 0;
$liked = array_values(array_intersect(LIKED, array_map('strval', (array) ($_POST['liked'] ?? []))));
$likes = clean($_POST['likes'] ?? '', 1000);
$issues = clean($_POST['issues'] ?? '', 1000);
$wishes = clean($_POST['wishes'] ?? '', 1000);
$contact = clean($_POST['contact'] ?? '', 120);

if ($likes === '' && $issues === '' && $wishes === '' && $rating === 0) {
    json_out(422, ['ok' => false, 'error' => 'Iltimos, kamida bitta maydonni to\'ldiring.']);
}

save_feedback([
    'source' => 'form', 'name' => $name, 'role' => $role, 'rating' => $rating,
    'liked' => $liked, 'likes' => $likes, 'issues' => $issues, 'wishes' => $wishes, 'contact' => $contact,
]);

$lang = ($_POST['lang'] ?? '') === 'ru' ? 'ru' : 'uz';

$message = format_feedback(['lang' => $lang, 'name' => $name, 'role' => $role, 'rating' => $rating, 'liked' => $liked, 'likes' => $likes, 'issues' => $issues, 'wishes' => $wishes, 'contact' => $contact], 'sayt formasi');

if (! send_to_group($message)) {
    // Fikr zaxiraga saqlandi (storage/feedback.log); foydalanuvchiga xato ko'rsatmaymiz.
    log_line('delivery_failed', ['source' => 'form']);
}

json_out(200, ['ok' => true]);
