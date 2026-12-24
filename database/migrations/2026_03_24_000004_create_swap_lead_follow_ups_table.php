<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('swap_lead_follow_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('swap_lead_id')->constrained('swap_leads')->cascadeOnDelete();
            $table->timestamp('due_at');
            $table->text('note')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['due_at', 'completed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('swap_lead_follow_ups');
    }
};
