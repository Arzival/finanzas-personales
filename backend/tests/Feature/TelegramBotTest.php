<?php

namespace Tests\Feature;

use App\Console\Commands\TelegramListen;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramBotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function reply(string $text): string
    {
        return app(TelegramListen::class)->reply($text);
    }

    public function test_any_text_is_a_movement_with_or_without_dollar(): void
    {
        $this->assertStringContainsString('💸 Gasto de $45.00', $this->reply('café 45'));
        $this->assertStringContainsString('💸 Gasto de $120.00', $this->reply('$ uber 120 con crédito'));
        $this->assertSame(2, Transaction::where('source', 'telegram')->count());
        $this->assertStringStartsWith('❓', $this->reply('sin monto'));
    }

    public function test_undo_balance_today_and_help(): void
    {
        $this->reply('café 45');
        $this->assertStringContainsString('↩️ Borré', $this->reply('deshacer'));
        $this->assertSame(0, Transaction::where('source', 'telegram')->count());
        $this->assertSame('No hay movimientos de Telegram que deshacer.', $this->reply('deshacer'));
        $this->reply('tacos 90');
        $this->assertStringContainsString('Disponible:', $this->reply('saldo'));
        $this->assertStringContainsString('Hoy llevas $90.00', $this->reply('hoy'));
        $this->assertSame(TelegramListen::HELP, $this->reply('/start'));
    }

    public function test_listener_only_answers_the_owner_chat(): void
    {
        config(['finanzas.telegram.enabled' => true]);
        Http::fake([
            '*/getUpdates*' => Http::response(['ok' => true, 'result' => [
                ['update_id' => 1, 'message' => ['chat' => ['id' => 999], 'text' => 'café 45']],
                ['update_id' => 2, 'message' => ['chat' => ['id' => 111], 'text' => 'café 50']],
            ]]),
            '*/sendMessage' => Http::response(['ok' => true]),
        ]);
        $this->artisan('fin:telegram-listen', ['--once' => true])->assertSuccessful();
        $this->assertSame(1, Transaction::where('source', 'telegram')->count()); // el extraño no registra nada
        Http::assertSent(fn ($r) => str_contains($r->url(), 'sendMessage') && $r['chat_id'] === '111');
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'sendMessage') && $r['chat_id'] === '999');
    }

    public function test_deposits_to_savings_and_paychecks_are_not_expenses(): void
    {
        // 2026-10-30: "abono a fondo de emergencia" y "abono de quincena" se registraban como gasto en Deudas.
        $mine = \App\Models\Account::query()->create(['name' => 'Mi dinero', 'type' => 'debito', 'currency' => 'MXN', 'initial_balance' => 0]);
        \App\Models\Account::query()->create(['name' => 'Fondo de ahorro', 'type' => 'ahorro', 'currency' => 'MXN', 'initial_balance' => 0]);
        $emergency = \App\Models\Account::query()->create(['name' => 'Fondo de emergencias', 'type' => 'ahorro', 'currency' => 'MXN', 'initial_balance' => 0]);
        $p = app(\App\Services\QuickParser::class);
        $r = $p->parse('$1000 abono a fondo de emergencia');
        $this->assertSame(['transferencia', 1000.0, 'debito', $emergency->id, 'Abono a fondo de emergencias'], [$r['kind'], $r['amount'], \App\Models\Account::find($r['account_id'])->type, $r['to_account_id'], $r['description']]);
        $this->assertSame('ingreso', $p->parse('12000 abono de quincena')['kind']);
        $this->assertSame('Fondo de ahorro', $p->parse('aparté 500 al ahorro')['to_account']);
    }
}
