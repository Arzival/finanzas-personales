<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\RecurringRule;
use App\Services\RecurringRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['finanzas.token' => str_repeat('t', 40)]);
        $this->seed();
    }

    private function h(): array
    {
        return ['X-Finanzas-Token' => str_repeat('t', 40)];
    }

    public function test_requires_token_and_seeds_defaults(): void
    {
        $this->getJson('/api/v1/summary')->assertForbidden();
        $r = $this->getJson('/api/v1/accounts', $this->h())->assertOk();
        $this->assertCount(4, $r->json('accounts'));
        $this->assertGreaterThan(10, count($this->getJson('/api/v1/categories', $this->h())->json('categories')));
    }

    public function test_balances_follow_transactions_and_transfers(): void
    {
        $debito = Account::where('type', 'debito')->first();
        $ahorro = Account::where('type', 'ahorro')->first();
        $comida = Category::where('name', 'Comida')->first();
        $this->postJson('/api/v1/transactions', ['kind' => 'ingreso', 'amount' => 10000, 'account_id' => $debito->id, 'category_id' => Category::where('kind', 'ingreso')->first()->id, 'occurred_on' => now()->toDateString()], $this->h())->assertCreated();
        $this->postJson('/api/v1/transactions', ['kind' => 'gasto', 'amount' => 250.5, 'account_id' => $debito->id, 'category_id' => $comida->id, 'occurred_on' => now()->toDateString(), 'description' => 'Tacos'], $this->h())->assertCreated();
        $this->postJson('/api/v1/transactions', ['kind' => 'transferencia', 'amount' => 2000, 'account_id' => $debito->id, 'to_account_id' => $ahorro->id, 'occurred_on' => now()->toDateString()], $this->h())->assertCreated();
        $this->postJson('/api/v1/transactions', ['kind' => 'transferencia', 'amount' => 5, 'account_id' => $debito->id, 'occurred_on' => now()->toDateString()], $this->h())->assertUnprocessable();
        $s = $this->getJson('/api/v1/summary', $this->h())->assertOk();
        $this->assertEquals(7749.5, $s->json('available'));
        $this->assertEquals(2000, $s->json('savings'));
        $this->assertEquals(10000, $s->json('month_totals.ingresos'));
        $this->assertEquals(250.5, $s->json('month_totals.gastos'));
        $this->assertSame('Comida', $s->json('by_category.0.name'));
        $this->assertCount(3, $s->json('recent'));
        $this->assertEquals(2000, $s->json('savings_month'));
        $this->assertEquals(0, $s->json('debt_month'));
        $this->assertCount(7, $s->json('cashflow'));
        $this->assertSame(now(config('finanzas.timezone'))->format('Y-m'), $s->json('cashflow.6.month'));
        $this->assertEquals(9749.5, $s->json('cashflow.6.balance'));
        $list = $this->getJson('/api/v1/transactions?kind=gasto&q=tac', $this->h())->assertOk();
        $this->assertSame(1, $list->json('total'));
    }

    public function test_budgets_report_state_against_spending(): void
    {
        $debito = Account::where('type', 'debito')->first();
        $comida = Category::where('name', 'Comida')->first();
        $this->postJson('/api/v1/budgets', ['category_id' => $comida->id, 'amount' => 1000], $this->h())->assertCreated();
        $this->postJson('/api/v1/transactions', ['kind' => 'gasto', 'amount' => 1200, 'account_id' => $debito->id, 'category_id' => $comida->id, 'occurred_on' => now()->toDateString()], $this->h())->assertCreated();
        $b = $this->getJson('/api/v1/budgets', $this->h())->assertOk()->json('budgets.0');
        $this->assertSame('excedido', $b['state']);
        $this->assertEquals(-200, $b['remaining']);
    }

    public function test_quick_text_is_parsed_and_can_be_confirmed(): void
    {
        $p = $this->postJson('/api/v1/quick', ['text' => 'café 45'], $this->h())->assertOk()->json();
        $this->assertSame('gasto', $p['kind']);
        $this->assertEquals(45, $p['amount']);
        $this->assertSame('Comida', $p['category']);
        $this->assertSame('Débito', $p['account']);
        $p = $this->postJson('/api/v1/quick', ['text' => 'ingreso 15000 nómina'], $this->h())->json();
        $this->assertSame('ingreso', $p['kind']);
        $this->assertSame('Nómina', $p['category']);
        $p = $this->postJson('/api/v1/quick', ['text' => 'transferencia 500 de débito a fondo de ahorro'], $this->h())->json();
        $this->assertSame('transferencia', $p['kind']);
        $this->assertSame('Fondo de ahorro', $p['to_account']);
        $p = $this->postJson('/api/v1/quick', ['text' => 'uber 120 con crédito'], $this->h())->json();
        $this->assertSame('Transporte', $p['category']);
        $this->assertSame('Crédito', $p['account']);
        $this->postJson('/api/v1/quick', ['text' => 'sin monto'], $this->h())->assertUnprocessable();
        $p = $this->postJson('/api/v1/quick', ['text' => 'ayer gasolina 600'], $this->h())->json();
        $this->assertSame(now(config('finanzas.timezone'))->subDay()->toDateString(), $p['occurred_on']);
        $this->assertSame('Transporte', $p['category']);
        $this->assertSame('Gasolina', $p['description']);
        $p = $this->postJson('/api/v1/quick', ['text' => 'renta 6000 el 2026-09-01'], $this->h())->json();
        $this->assertSame('2026-09-01', $p['occurred_on']);
        $p = $this->postJson('/api/v1/quick', ['text' => 'cena 300 el 15/09'], $this->h())->json();
        $this->assertSame(now(config('finanzas.timezone'))->year.'-09-15', $p['occurred_on']);
        $this->assertNull($this->postJson('/api/v1/quick', ['text' => 'café 45'], $this->h())->json('occurred_on'));
        $p = $this->postJson('/api/v1/quick', ['text' => 'café 45'], $this->h())->json();
        $this->assertContains('cuenta', $p['guessed']);
        $p = $this->postJson('/api/v1/quick', ['text' => 'ayer tacos 90 con efectivo'], $this->h())->json();
        $this->assertSame('Tacos', $p['description']);
        $this->assertSame('Efectivo', $p['account']);
        $p = $this->postJson('/api/v1/quick', ['text' => 'el 2 tacos 90'], $this->h())->json();
        $this->assertEquals(90, $p['amount']);
        $p = $this->postJson('/api/v1/quick', ['text' => 'saqué 500 del ahorro para la renta'], $this->h())->json();
        $this->assertSame('transferencia', $p['kind']);
        $this->assertSame('Fondo de ahorro', $p['account']);
        $this->assertSame('Débito', $p['to_account']);
        $this->assertSame('Retiro del ahorro: renta', $p['description']);
        $p = $this->postJson('/api/v1/quick', ['text' => 'aparté 2000'], $this->h())->json();
        $this->assertSame('Débito', $p['account']);
        $this->assertSame('Fondo de ahorro', $p['to_account']);
        $this->assertStringStartsWith('Abono a ', $p['description']); // antes «Ahorro apartado» (2026-10-30)
        foreach (Account::whereIn('type', ['efectivo', 'credito'])->get() as $a) {
            $a->update(['archived' => true]);
        }
        $p = $this->postJson('/api/v1/quick', ['text' => 'café 45'], $this->h())->json();
        $this->assertSame('Débito', $p['account']);
        $this->assertNotContains('cuenta', $p['guessed']);
        $c = $this->postJson('/api/v1/quick', ['text' => 'pizza 180', 'confirm' => true, 'source' => 'telegram'], $this->h())->assertCreated();
        $this->assertDatabaseHas('transactions', ['id' => $c->json('transaction.id'), 'source' => 'telegram', 'amount' => 180]);
        $c = $this->postJson('/api/v1/quick', ['text' => 'antier tacos 90', 'confirm' => true, 'source' => 'telegram'], $this->h())->assertCreated();
        $this->assertSame(now(config('finanzas.timezone'))->subDays(2)->toDateString(), $c->json('transaction.occurred_on'));
        $this->postJson('/api/v1/quick/undo', ['source' => 'telegram'], $this->h())->assertOk();
        $this->assertDatabaseMissing('transactions', ['id' => $c->json('transaction.id')]);
        $this->postJson('/api/v1/quick/undo', ['source' => 'importado'], $this->h())->assertNotFound();
    }

    public function test_recurring_rules_generate_due_transactions_and_advance(): void
    {
        $debito = Account::where('type', 'debito')->first();
        $casa = Category::where('name', 'Casa')->first();
        $rule = RecurringRule::create(['name' => 'Renta', 'kind' => 'gasto', 'amount' => 6000, 'account_id' => $debito->id, 'category_id' => $casa->id, 'frequency' => 'mensual', 'day_of_month' => 1, 'next_on' => now()->startOfMonth()->toDateString(), 'mode' => 'auto']);
        RecurringRule::create(['name' => 'Spotify', 'kind' => 'gasto', 'amount' => 129, 'account_id' => $debito->id, 'frequency' => 'mensual', 'next_on' => now()->addDays(3)->toDateString(), 'mode' => 'recordatorio']);
        $result = app(RecurringRunner::class)->run(Carbon::now(config('finanzas.timezone'))->startOfDay());
        $this->assertSame(1, $result['created']);
        $this->assertDatabaseHas('transactions', ['recurring_rule_id' => $rule->id, 'source' => 'recurrente', 'amount' => 6000]);
        $this->assertSame(now()->startOfMonth()->addMonthNoOverflow()->toDateString(), $rule->fresh()->next_on->toDateString());
        $this->artisan('fin:run-recurring')->assertSuccessful();
        $this->assertSame(1, \App\Models\Transaction::where('recurring_rule_id', $rule->id)->count());
    }

}
