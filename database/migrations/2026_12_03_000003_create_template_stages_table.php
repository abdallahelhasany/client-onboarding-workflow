<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('template_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('onboarding_template_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('position');
            $table->unsignedInteger('offset_days')->default(0);
            $table->foreignId('default_owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('auto_condition')->nullable();
            $table->json('checklist');
            $table->timestamps();

            $table->unique(['onboarding_template_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('template_stages');
    }
};
