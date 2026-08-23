<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('template_id')->constrained();
            $table->string('slug')->unique();
            $table->string('groom_name');
            $table->string('bride_name');
            $table->string('groom_nickname')->nullable();
            $table->string('bride_nickname')->nullable();
            $table->dateTime('akad_date')->nullable();
            $table->text('akad_location')->nullable();
            $table->dateTime('resepsi_date')->nullable();
            $table->text('resepsi_location')->nullable();
            $table->string('location_map_url')->nullable();
            $table->string('cover_image')->nullable();
            $table->json('gallery')->nullable();
            $table->text('story')->nullable();
            $table->string('music_url')->nullable();
            $table->boolean('is_published')->default(false);
            $table->date('expired_at')->nullable();
            $table->unsignedInteger('view_count')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};
