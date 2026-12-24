<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('swap_lead_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('swap_lead_id')->constrained('swap_leads')->cascadeOnDelete();
            $table->string('direction', 16); // incoming, outgoing, note
            $table->text('body');
            $table->string('sender_label')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->boolean('from_paste')->default(false);
            $table->timestamps();

            $table->index(['swap_lead_id', 'sent_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('swap_lead_messages');
    }
};
