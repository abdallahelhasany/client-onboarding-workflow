<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_onboardings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('onboarding_template_id')->constrained()->restrictOnDelete();
            $table->string('client_name');
            $table->string('client_email');
            $table->date('start_date');
            $table->string('status')->default('active')->index();
            $table->foreignId('started_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_onboardings');
    }
};
