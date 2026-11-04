<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;

/** Telegram bot orqali xabar yuborish — barcha joydan bitta nuqta. */
class Bot
{
    /** Mini app havolasi (inline tugmalardagi "Ochish" uchun). */
    public static function appUrl(): string
    {
        return 'https://t.me/'.config('services.telegram.bot_username')
            .'/'.config('services.telegram.app_short_name', 'shajara');
    }

    /** Telegram Bot API metodini chaqiradi; muvaffaqiyatda javob massivini qaytaradi. */
    public static function call(string $method, array $payload): ?array
    {
        $token = config('services.telegram.bot_token');
        if (! $token) {
            return null; // lokal/test muhitda token yo'q — jim o'tamiz
        }
        try {
            $r = Http::asJson()->post('https://api.telegram.org/bot'.$token.'/'.$method, $payload);

            return $r->ok() && $r->json('ok') === true ? ($r->json() ?? []) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function send($chatId, string $text, ?array $inlineKeyboard = null): bool
    {
        if (! $chatId) {
            return false;
        }
        $payload = ['chat_id' => $chatId, 'text' => $text];
        if ($inlineKeyboard) {
            $payload['reply_markup'] = ['inline_keyboard' => $inlineKeyboard];
        }

        return self::call('sendMessage', $payload) !== null;
    }

    /** Foydalanuvchiga (tg_id orqali) xabar. Bot unga yozolmasa false — xato emas. */
    public static function toUser(?User $user, string $text, ?array $inlineKeyboard = null): bool
    {
        return $user && $user->tg_id ? self::send($user->tg_id, $text, $inlineKeyboard) : false;
    }

    /** "Ochish" tugmali bitta qatorli klaviatura. */
    public static function openButton(): array
    {
        return [[['text' => '🌳 Ochish', 'url' => self::appUrl()]]];
    }
}
