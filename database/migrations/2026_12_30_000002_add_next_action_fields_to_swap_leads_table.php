<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('swap_leads', function (Blueprint $table) {
            $table->string('next_action_override', 64)->nullable()->after('notes');
            $table->timestamp('next_action_due_at')->nullable()->after('next_action_override');
            $table->string('priority_override', 16)->nullable()->after('next_action_due_at');
            $table->timestamp('next_action_completed_at')->nullable()->after('priority_override');
        });
    }

    public function down(): void
    {
        Schema::table('swap_leads', function (Blueprint $table) {
            $table->dropColumn([
                'next_action_override',
                'next_action_due_at',
                'priority_override',
                'next_action_completed_at',
            ]);
        });
    }
};
