<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stage_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('onboarding_stage_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kind');
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['onboarding_stage_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stage_events');
    }
};
