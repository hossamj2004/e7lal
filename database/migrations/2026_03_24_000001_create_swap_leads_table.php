<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('swap_leads', function (Blueprint $table) {
            $table->id();
            $table->string('client_name');
            $table->string('phone', 32)->unique();
            $table->string('phone_normalized', 32)->nullable()->index();
            $table->string('source', 32)->default('manual'); // facebook, whatsapp, e7lal.com, manual
            $table->string('source_url')->nullable();
            $table->string('stage', 32)->default('new')->index();
            $table->timestamp('stage_entered_at')->nullable();
            $table->string('car_title');
            $table->text('car_specs')->nullable();
            $table->decimal('asking_price', 12, 2)->nullable();
            $table->string('swap_type', 32)->default('my_stock'); // my_stock, custom_request
            $table->foreignId('target_car_id')->nullable()->constrained('cars')->nullOnDelete();
            $table->string('wanted_car')->nullable();
            $table->timestamp('meeting_at')->nullable();
            $table->string('meeting_location')->nullable();
            $table->string('closed_reason')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('exchange_request_id')->nullable()->constrained('exchange_requests')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('swap_leads');
    }
};
