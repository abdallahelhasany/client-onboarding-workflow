<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('onboarding_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_onboarding_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('position');
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->date('due_date');
            $table->string('status')->default('pending')->index();
            $table->string('auto_condition')->nullable();
            $table->json('checklist');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['client_onboarding_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('onboarding_stages');
    }
};
