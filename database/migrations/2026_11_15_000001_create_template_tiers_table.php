<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Templates are priced by tier instead of per template.
     *
     * `templates.tier_id` is NOT NULL with a default pointing at the free tier:
     * MySQL cannot add a NOT NULL column to a populated table without a
     * default, and defaulting to "free" is the correct fail-safe anyway.
     */
    public function up(): void
    {
        Schema::create('template_tiers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedTinyInteger('level')->unique();
            $table->decimal('price', 12, 2)->default(0);
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();

        DB::table('template_tiers')->insert([
            [
                'name' => 'Gratis',
                'slug' => 'free',
                'level' => 0,
                'price' => 0,
                'description' => 'Template dasar tanpa biaya.',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Signature',
                'slug' => 'signature',
                'level' => 1,
                'price' => 150000,
                'description' => 'Desain khas dengan sentuhan personal.',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Exclusive',
                'slug' => 'exclusive',
                'level' => 2,
                'price' => 250000,
                'description' => 'Desain paling lengkap dan mewah.',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $freeTierId = $this->tierId('free');

        Schema::table('templates', function (Blueprint $table) use ($freeTierId) {
            $table->foreignId('tier_id')
                ->default($freeTierId)
                ->after('category')
                ->constrained('template_tiers')
                ->restrictOnDelete();
        });

        foreach ($this->templateTierMap() as $templateSlug => $tierSlug) {
            DB::table('templates')
                ->where('slug', $templateSlug)
                ->update(['tier_id' => $this->tierId($tierSlug)]);
        }

        Schema::table('templates', function (Blueprint $table) {
            $table->dropColumn('is_premium');
        });

        Schema::table('templates', function (Blueprint $table) {
            $table->dropColumn('price');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('tier_name')->nullable()->after('template_id');
            $table->unsignedTinyInteger('tier_level')->nullable()->after('tier_name');
        });

        $this->snapshotOrderTiers();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('tier_name');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('tier_level');
        });

        Schema::table('templates', function (Blueprint $table) {
            $table->boolean('is_premium')->default(false)->after('category');
            $table->decimal('price', 12, 2)->nullable()->after('is_premium');
        });

        DB::table('templates')->orderBy('id')->chunkById(200, function ($templates) {
            foreach ($templates as $template) {
                $tier = DB::table('template_tiers')->where('id', $template->tier_id)->first();

                DB::table('templates')->where('id', $template->id)->update([
                    'is_premium' => $tier !== null && (float) $tier->price > 0,
                    'price' => $tier?->price,
                ]);
            }
        });

        Schema::table('templates', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tier_id');
        });

        Schema::dropIfExists('template_tiers');
    }

    protected function tierId(string $slug): int
    {
        return (int) DB::table('template_tiers')->where('slug', $slug)->value('id');
    }

    /**
     * Backfill for the templates that shipped before tiers existed.
     */
    protected function templateTierMap(): array
    {
        return [
            'classic-elegant' => 'free',
            'mini-game' => 'signature',
            'javanese-elegant' => 'exclusive',
        ];
    }

    /**
     * Orders keep a snapshot so later tier edits never rewrite history.
     */
    protected function snapshotOrderTiers(): void
    {
        DB::table('orders')
            ->whereNotNull('template_id')
            ->orderBy('id')
            ->chunkById(200, function ($orders) {
                foreach ($orders as $order) {
                    $tier = DB::table('templates')
                        ->join('template_tiers', 'template_tiers.id', '=', 'templates.tier_id')
                        ->where('templates.id', $order->template_id)
                        ->select('template_tiers.name', 'template_tiers.level')
                        ->first();

                    if (! $tier) {
                        continue;
                    }

                    DB::table('orders')->where('id', $order->id)->update([
                        'tier_name' => $tier->name,
                        'tier_level' => $tier->level,
                    ]);
                }
            });
    }
};
