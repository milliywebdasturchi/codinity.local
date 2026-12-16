<?php
/*
 * Codinity landing sozlamalari. Bu faylni hech kimga ko'rsatmang va ommaviy joyga qo'ymang.
 *
 * bot_token       — @BotFather bergan CodinityBot tokeni (masalan 123456:ABC...)
 * group_chat_id   — CodinityForm guruhining chat ID si (odatda -100 bilan boshlanadi)
 * webhook_secret  — webhook uchun o'zingiz o'ylab topgan tasodifiy qator (harf/raqam/_/-)
 */
return [
    'bot_token'      => '',
    'group_chat_id'  => '',
    'webhook_secret' => '',

    // Bitta IP dan soatiga nechta forma qabul qilinadi
    'form_per_hour'  => 5,
    // Bitta Telegram foydalanuvchisidan soatiga nechta xabar botga qabul qilinadi
    'bot_per_hour'   => 10,
];
