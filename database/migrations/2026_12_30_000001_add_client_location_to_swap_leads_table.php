<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('swap_leads', function (Blueprint $table) {
            $table->string('city')->nullable()->after('meeting_location')->index();
            $table->text('location_details')->nullable()->after('city');
        });
    }

    public function down(): void
    {
        Schema::table('swap_leads', function (Blueprint $table) {
            $table->dropIndex(['city']);
            $table->dropColumn(['city', 'location_details']);
        });
    }
};
