<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('car_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('car_name'); // اسم العربية ونوعها
            $table->string('owner_phone', 30); // رقم تليفون صاحبها
            $table->json('body_paint'); // كشف البودي والدهان
            $table->json('mechanical'); // حالة الميكانيكا والأساسيات
            $table->text('general_notes')->nullable();
            $table->string('share_token', 64)->unique();
            $table->timestamps();

            $table->index('car_name');
            $table->index('owner_phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_inspections');
    }
};
