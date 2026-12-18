<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/** Tu bot de Telegram (lo creas con @BotFather). Solo habla con el chat configurado en FINANZAS_TELEGRAM_CHAT_ID. */
class TelegramBot
{
    public function enabled(): bool
    {
        return (bool) config('finanzas.telegram.enabled') && (string) config('finanzas.telegram.token') !== '';
    }

    public function chatId(): string
    {
        return (string) config('finanzas.telegram.chat_id');
    }

    private function url(string $method): string
    {
        return 'https://api.telegram.org/bot'.config('finanzas.telegram.token').'/'.$method;
    }

    /** Manda texto plano al dueño (o a $chatId). Devuelve true si Telegram lo aceptó. */
    public function send(string $text, ?string $chatId = null): bool
    {
        if (! $this->enabled() || ! ($chatId ??= $this->chatId())) {
            return false;
        }
        $ok = true;
        // Telegram corta en 4096 caracteres: los textos largos van en varios mensajes.
        foreach (mb_str_split($text, 3900) as $part) {
            try {
                $ok = Http::timeout(20)->post($this->url('sendMessage'), ['chat_id' => $chatId, 'text' => $part, 'disable_web_page_preview' => true])->successful() && $ok;
            } catch (\Throwable) {
                $ok = false;
            }
        }

        return $ok;
    }

    /** Long polling: espera hasta $wait segundos por mensajes nuevos. */
    public function updates(int $offset, int $wait = 50): array
    {
        $response = Http::timeout($wait + 15)->get($this->url('getUpdates'), ['offset' => $offset, 'timeout' => $wait, 'allowed_updates' => json_encode(['message'])]);

        return $response->successful() ? ($response->json('result') ?? []) : [];
    }
}
