<?php

namespace Tests\Feature;

use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DemoTest extends TestCase
{
    use RefreshDatabase;

    private string $demoPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->demoPath = storage_path('framework/testing-demo.sqlite');
        File::delete($this->demoPath);
        config(['finanzas.token' => str_repeat('t', 40), 'database.connections.demo.database' => $this->demoPath]);
        DB::purge('demo');
    }

    protected function tearDown(): void
    {
        DB::purge('demo');
        File::delete($this->demoPath);
        parent::tearDown();
    }

    private function h(bool $demo = false): array
    {
        return ['X-Finanzas-Token' => str_repeat('t', 40)] + ($demo ? ['X-Finanzas-Demo' => '1'] : []);
    }

    public function test_demo_mode_uses_its_own_database_and_never_touches_the_real_one(): void
    {
        $realBefore = Transaction::count();
        $r = $this->getJson('/api/v1/summary', $this->h(true));
        $s = $r->assertOk()->assertHeader('X-Finanzas-Demo', '1');
        $this->assertGreaterThan(100, count($this->getJson('/api/v1/transactions?per_page=500', $this->h(true))->json('data')));
        $this->assertGreaterThan(0, $s->json('month_totals.gastos') + $s->json('cashflow.4.gastos'));
        $this->assertSame(['Mi dinero', 'Fondo de ahorro'], array_column($s->json('accounts'), 'name'));
        $this->assertCount(2, $this->getJson('/api/v1/analyses', $this->h(true))->json('analyses'));

        $this->postJson('/api/v1/quick', ['text' => 'café 45', 'confirm' => true], $this->h(true))->assertCreated();
        $this->assertSame($realBefore, Transaction::count());
        $this->assertSame(0, $this->getJson('/api/v1/transactions', $this->h())->json('total'));

        $this->postJson('/api/v1/analyses', [], $this->h(true))->assertStatus(409);
        $this->postJson('/api/v1/demo/reset', [], $this->h())->assertStatus(409);
        $this->postJson('/api/v1/demo/reset', [], $this->h(true))->assertOk();
    }
}
