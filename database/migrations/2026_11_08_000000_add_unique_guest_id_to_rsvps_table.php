<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Enforce one RSVP per guest.
 *
 * Existing data may already contain several rows for the same guest; keep the
 * most recent one and drop the rest before adding the unique index.
 */
return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('rsvps')
            ->select('guest_id')
            ->whereNotNull('guest_id')
            ->groupBy('guest_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('guest_id');

        foreach ($duplicates as $guestId) {
            $keep = DB::table('rsvps')
                ->where('guest_id', $guestId)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->value('id');

            DB::table('rsvps')
                ->where('guest_id', $guestId)
                ->where('id', '!=', $keep)
                ->delete();
        }

        Schema::table('rsvps', function (Blueprint $table) {
            // Nullable, so RSVPs without a guest token are unaffected;
            // MySQL allows multiple NULLs in a unique index.
            $table->unique('guest_id');
        });
    }

    public function down(): void
    {
        Schema::table('rsvps', function (Blueprint $table) {
            $table->dropUnique(['guest_id']);
        });
    }
};
