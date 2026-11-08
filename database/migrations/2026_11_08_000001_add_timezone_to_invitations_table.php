<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            // Stored wall-clock times keep their meaning; the timezone only
            // tells the API how to serialise them as an absolute offset.
            $table->string('timezone', 64)->default('Asia/Jakarta')->after('music_url');
        });
    }

    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->dropColumn('timezone');
        });
    }
};
