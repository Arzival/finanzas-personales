<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Analysis;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AnalysisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['finanzas.token' => str_repeat('t', 40), 'finanzas.analysis.background' => false, 'finanzas.analysis.claude_path' => base_path('tests/Fixtures/fake-claude.sh')]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/private/analyses'));
        parent::tearDown();
    }

    private function h(): array
    {
        return ['X-Finanzas-Token' => str_repeat('t', 40)];
    }

    public function test_analysis_runs_stores_result_and_recommendations(): void
    {
        $debito = Account::where('type', 'debito')->first();
        $month = now(config('finanzas.timezone'))->startOfMonth()->subMonth();
        $this->postJson('/api/v1/transactions', ['kind' => 'ingreso', 'amount' => 12000, 'account_id' => $debito->id, 'category_id' => Category::where('name', 'Nómina')->first()->id, 'occurred_on' => $month->copy()->day(15)->toDateString(), 'description' => 'Quincena'], $this->h())->assertCreated();
        $this->putJson('/api/v1/goals', ['goals' => 'Liquidar la deuda antes de diciembre'], $this->h())->assertOk();

        $res = $this->postJson('/api/v1/analyses', [], $this->h())->assertStatus(202);
        $this->assertSame('done', $res->json('analysis.status'));
        $this->assertSame($month->format('Y-m'), $res->json('analysis.period'));
        $id = $res->json('analysis.id');

        $show = $this->getJson("/api/v1/analyses/$id", $this->h())->assertOk();
        $this->assertSame('ajustado', $show->json('analysis.result.estado'));
        $this->assertCount(2, $show->json('analysis.recommendations'));
        $this->assertNull($show->json('analysis.input'));

        $prompt = File::get(storage_path("app/private/analyses/$id/prompt.txt"));
        $this->assertStringContainsString('Quincena', $prompt);
        $this->assertStringContainsString('Liquidar la deuda antes de diciembre', $prompt);

        $list = $this->getJson('/api/v1/analyses', $this->h())->assertOk();
        $this->assertSame(2, $list->json('analyses.0.pending_count'));
        $this->assertSame('Liquidar la deuda antes de diciembre', $list->json('goals'));
    }

    public function test_next_analysis_receives_previous_ones_and_recommendation_status(): void
    {
        $first = $this->postJson('/api/v1/analyses', ['month' => '2026-08'], $this->h())->assertStatus(202)->json('analysis.id');
        $rec = Analysis::find($first)->recommendations()->first();
        $this->putJson("/api/v1/analysis-recommendations/{$rec->id}", ['status' => 'hecha', 'status_note' => 'Ya aparto cada quincena'], $this->h())->assertOk();
        $this->putJson("/api/v1/analysis-recommendations/{$rec->id}", ['status' => 'otra'], $this->h())->assertUnprocessable();

        $second = $this->postJson('/api/v1/analyses', ['month' => '2026-09'], $this->h())->assertStatus(202)->json('analysis.id');
        $prompt = File::get(storage_path("app/private/analyses/$second/prompt.txt"));
        $this->assertStringContainsString('"periodo": "2026-08"', $prompt);
        $this->assertStringContainsString('Ya aparto cada quincena', $prompt);
        $this->assertStringContainsString('"estado_que_marco_el_dueno": "hecha"', $prompt);
        $this->assertStringContainsString('"id": '.$rec->id, $prompt);
    }

    public function test_failures_are_recorded_and_auto_runs_once_per_period(): void
    {
        config(['finanzas.analysis.claude_path' => base_path('tests/Fixtures/fake-claude-fail.sh')]);
        $res = $this->postJson('/api/v1/analyses', ['month' => '2026-09'], $this->h())->assertStatus(202);
        $this->assertSame('failed', $res->json('analysis.status'));
        $this->assertStringContainsString('límite de uso', $res->json('analysis.error'));
        config(['finanzas.analysis.claude_path' => base_path('tests/Fixtures/fake-claude.sh')]);

        $this->artisan('fin:analyze', ['--previous' => true, '--trigger' => 'auto'])->assertSuccessful();
        $this->artisan('fin:analyze', ['--previous' => true, '--trigger' => 'auto'])->expectsOutputToContain('ya tiene su análisis automático')->assertSuccessful();
        $this->assertSame(1, Analysis::where('trigger', 'auto')->count());

        Analysis::create(['period' => '2026-09', 'status' => 'running', 'started_at' => now()]);
        $this->postJson('/api/v1/analyses', [], $this->h())->assertStatus(409);
    }
}
