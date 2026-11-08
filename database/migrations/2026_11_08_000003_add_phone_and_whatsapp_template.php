<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('name');
            $table->unsignedTinyInteger('max_pax')->nullable()->after('phone');
        });

        Schema::table('invitations', function (Blueprint $table) {
            // Editable WhatsApp template used by the guest share button.
            $table->text('whatsapp_template')->nullable()->after('story');
        });
    }

    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->dropColumn('whatsapp_template');
        });

        Schema::table('guests', function (Blueprint $table) {
            $table->dropColumn(['phone', 'max_pax']);
        });
    }
};
