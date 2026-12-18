<?php

namespace App\Console\Commands;

use App\Services\TelegramBot;
use Illuminate\Console\Command;

class TelegramSend extends Command
{
    protected $signature = 'fin:telegram-send {text : Texto a mandar al dueño por el bot de Finanzas}';

    protected $description = 'Manda un aviso por el bot de Telegram de Finanzas';

    public function handle(TelegramBot $bot): int
    {
        return $bot->send((string) $this->argument('text')) ? self::SUCCESS : self::FAILURE;
    }
}
