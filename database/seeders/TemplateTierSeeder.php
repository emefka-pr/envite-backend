<?php

namespace Database\Seeders;

use App\Models\TemplateTier;
use Illuminate\Database\Seeder;

class TemplateTierSeeder extends Seeder
{
    /**
     * Seed the pricing tiers (idempotent).
     */
    public function run(): void
    {
        $tiers = [
            [
                'name' => 'Gratis',
                'slug' => 'free',
                'level' => 0,
                'price' => 0,
                'description' => 'Template dasar tanpa biaya.',
                'is_active' => true,
            ],
            [
                'name' => 'Signature',
                'slug' => 'signature',
                'level' => 1,
                'price' => 150000,
                'description' => 'Desain khas dengan sentuhan personal.',
                'is_active' => true,
            ],
            [
                'name' => 'Exclusive',
                'slug' => 'exclusive',
                'level' => 2,
                'price' => 250000,
                'description' => 'Desain paling lengkap dan mewah.',
                'is_active' => true,
            ],
        ];

        foreach ($tiers as $tier) {
            TemplateTier::updateOrCreate(['slug' => $tier['slug']], $tier);
        }
    }
}
