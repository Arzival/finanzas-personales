<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Services\Ledger;
use App\Services\QuickCapture;
use App\Services\TelegramBot;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * El bot de Finanzas escuchando (servicio finanzas-telegram). Cualquier texto es un movimiento ("café 45",
 * "$ ayer gasolina 600 con crédito"); además: deshacer, saldo, hoy y ayuda. Solo responde al chat del dueño.
 */
class TelegramListen extends Command
{
    protected $signature = 'fin:telegram-listen {--once : Una sola vuelta (pruebas)}';

    protected $description = 'Escucha el bot de Telegram de Finanzas';

    public const HELP = "Soy el bot de tus finanzas. Escríbeme un movimiento y lo registro:\n"
        ."• café 45\n• ayer gasolina 600 con crédito\n• 12000 abono de quincena (o: ingreso 5000 nómina)\n• 1000 abono a fondo de emergencia\n• aparté 500 al ahorro\n• saqué 1000 del ahorro para el súper\n\n"
        ."Otros comandos:\n• deshacer · borra el último que registré\n• saldo · cuánto tienes ahora\n• hoy · lo que llevas gastado hoy\n• ayuda · este mensaje";

    public function handle(TelegramBot $bot): int
    {
        if (! $bot->enabled()) {
            $this->error('Falta FINANZAS_TELEGRAM_TOKEN.');

            return self::FAILURE;
        }
        do {
            $offset = (int) Cache::get('finanzas_telegram_offset', 0);
            try {
                $updates = $bot->updates($offset, $this->option('once') ? 0 : 50);
            } catch (\Throwable $e) {
                $this->warn('Telegram: '.$e->getMessage());
                sleep(5);

                continue;
            }
            foreach ($updates as $update) {
                Cache::forever('finanzas_telegram_offset', $update['update_id'] + 1);
                $message = $update['message'] ?? null;
                if (! $message || ! isset($message['text'])) {
                    continue;
                }
                $chat = (string) $message['chat']['id'];
                if ($chat !== $bot->chatId()) {
                    continue; // bot privado: nadie más lo usa
                }
                $bot->send($this->reply(trim($message['text'])), $chat);
            }
        } while (! $this->option('once'));

        return self::SUCCESS;
    }

    /** Lo que responde el bot a un texto del dueño. */
    public function reply(string $text): string
    {
        $text = trim(preg_replace('/^\$\s*/u', '', $text)); // el "$" de antes sigue funcionando
        $lower = mb_strtolower($text);
        if ($lower === '' || in_array($lower, ['/start', '/ayuda', '/help', 'ayuda', 'help'], true)) {
            return self::HELP;
        }
        if (in_array($lower, ['deshacer', '/deshacer', 'undo', 'borrar', 'borra el último', 'borra el ultimo'], true)) {
            $u = app(QuickCapture::class)->undo('telegram');

            return $u ? '↩️ Borré #'.$u['id'].': '.($u['description'] ?? '').' $'.number_format((float) $u['amount'], 2).' del '.substr((string) $u['occurred_on'], 0, 10) : 'No hay movimientos de Telegram que deshacer.';
        }
        if (in_array($lower, ['saldo', '/saldo', 'resumen', '/resumen', 'cuanto tengo', 'cuánto tengo'], true)) {
            $s = app(Ledger::class)->summary();
            $money = fn ($n) => '$'.number_format((float) $n, 2);
            $lines = ['💳 Tus finanzas · '.$s['month'], 'Disponible: '.$money($s['available']), 'Ahorro: '.$money($s['savings'])];
            if ($s['debt'] > 0) {
                $lines[] = 'Deuda: '.$money($s['debt']);
            }
            $lines[] = 'Gastado este mes: '.$money($s['month_totals']['gastos'] ?? $s['month_totals']['gasto'] ?? 0);
            foreach ($s['accounts'] as $a) {
                $lines[] = "• {$a['name']}: ".$money($a['balance']);
            }

            return implode("\n", $lines);
        }
        if (in_array($lower, ['hoy', '/hoy'], true)) {
            $today = now(config('finanzas.timezone'))->toDateString();
            $txs = Transaction::query()->with('category:id,name')->whereDate('occurred_on', $today)->where('kind', 'gasto')->orderBy('id')->get();
            if ($txs->isEmpty()) {
                return 'Hoy no llevas gastos registrados.';
            }

            return "🧾 Hoy llevas \$".number_format((float) $txs->sum('amount'), 2)."\n".$txs->map(fn ($t) => "• {$t->description} \$".number_format((float) $t->amount, 2).' · '.($t->category->name ?? 'sin categoría'))->implode("\n");
        }
        try {
            ['parsed' => $p, 'transaction' => $tx] = app(QuickCapture::class)->record($text, 'telegram');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return '❓ '.$e->getMessage();
        }
        if (! $p['ok'] || ! $tx) {
            return '❓ '.($p['error'] ?? 'No entendí el movimiento. Ejemplo: café 45');
        }

        return QuickCapture::replyLine($p, $tx->toArray());
    }
}
