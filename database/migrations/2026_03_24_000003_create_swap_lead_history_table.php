<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('swap_lead_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('swap_lead_id')->constrained('swap_leads')->cascadeOnDelete();
            $table->string('from_stage', 32)->nullable();
            $table->string('to_stage', 32);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['swap_lead_id', 'created_at']);
            $table->index(['from_stage', 'to_stage', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('swap_lead_history');
    }
};
