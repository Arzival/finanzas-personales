<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analyses', function (Blueprint $table): void {
            $table->id();
            $table->string('period', 7); // YYYY-MM analizado
            $table->string('trigger')->default('manual'); // manual, auto
            $table->string('status')->default('queued'); // queued, running, done, failed
            $table->boolean('notify')->default(false);
            $table->string('model')->nullable();
            $table->json('input')->nullable(); // datos que vio la IA (para comparar después)
            $table->json('result')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();
            $table->index(['period', 'status']);
        });
        Schema::create('analysis_recommendations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('analysis_id')->constrained('analyses')->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('title');
            $table->text('detail')->nullable();
            $table->decimal('amount', 14, 2)->nullable();
            $table->string('deadline')->nullable();
            $table->string('priority')->default('media'); // alta, media, baja
            $table->string('status')->default('pendiente'); // pendiente, hecha, ignorada
            $table->string('status_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analysis_recommendations');
        Schema::dropIfExists('analyses');
    }
};
