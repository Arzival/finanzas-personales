<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            // efectivo, debito, credito, ahorro (apartado/fondo), inversion
            $table->string('type')->default('debito');
            $table->string('currency', 3)->default('MXN');
            $table->decimal('initial_balance', 14, 2)->default(0);
            // Para apartados: meta de ahorro; null si no aplica.
            $table->decimal('target_amount', 14, 2)->nullable();
            // Para crédito: límite, para saber el disponible.
            $table->decimal('credit_limit', 14, 2)->nullable();
            $table->string('color', 9)->default('#e6c364');
            $table->boolean('include_in_total')->default(true);
            $table->boolean('archived')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('kind'); // ingreso, gasto
            $table->string('icon', 16)->nullable();
            $table->string('color', 9)->default('#8b7cbf');
            $table->json('keywords')->nullable(); // para la captura rápida por texto
            $table->boolean('archived')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
        Schema::create('budgets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('period')->default('mensual'); // mensual, semanal
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['category_id', 'period']);
        });
        Schema::create('recurring_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('kind'); // ingreso, gasto, transferencia
            $table->decimal('amount', 14, 2);
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->foreignId('to_account_id')->nullable()->constrained('accounts')->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('frequency'); // semanal, quincenal, mensual, anual
            $table->unsignedTinyInteger('day_of_month')->nullable(); // mensual/anual
            $table->unsignedTinyInteger('month_of_year')->nullable(); // anual
            $table->unsignedTinyInteger('weekday')->nullable(); // semanal: 0 domingo … 6 sábado
            $table->date('next_on');
            $table->date('ends_on')->nullable();
            // auto: se registra solo; recordatorio: solo avisa y espera confirmación.
            $table->string('mode')->default('auto');
            $table->boolean('active')->default(true);
            $table->timestamp('last_run_at')->nullable();
            $table->timestamps();
        });
        Schema::create('transactions', function (Blueprint $table): void {
            $table->id();
            $table->string('kind'); // ingreso, gasto, transferencia
            $table->decimal('amount', 14, 2);
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            // Solo en transferencias: cuenta destino.
            $table->foreignId('to_account_id')->nullable()->constrained('accounts')->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->date('occurred_on');
            $table->string('description')->nullable();
            $table->text('notes')->nullable();
            $table->json('tags')->nullable();
            $table->string('source')->default('manual'); // manual, telegram, recurrente, importado
            $table->foreignId('recurring_rule_id')->nullable()->constrained('recurring_rules')->nullOnDelete();
            $table->timestamps();
            $table->index(['occurred_on', 'kind']);
            $table->index(['account_id', 'occurred_on']);
        });
        Schema::create('settings', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('recurring_rules');
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('accounts');
    }
};
