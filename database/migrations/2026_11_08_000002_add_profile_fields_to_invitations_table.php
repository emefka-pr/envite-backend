<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->text('groom_parents')->nullable()->after('groom_nickname');
            $table->text('bride_parents')->nullable()->after('bride_nickname');
            $table->string('venue_name')->nullable()->after('resepsi_location');
        });
    }

    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->dropColumn(['groom_parents', 'bride_parents', 'venue_name']);
        });
    }
};
