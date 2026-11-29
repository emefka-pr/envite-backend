<?php

namespace Database\Seeders;

use App\Models\Template;
use App\Models\TemplateTier;
use Illuminate\Database\Seeder;

class TemplateSeeder extends Seeder
{
    /**
     * Seed the templates table with default templates (idempotent).
     */
    public function run(): void
    {
        $tiers = TemplateTier::pluck('id', 'slug');

        $templates = [
            [
                'name' => 'Classic Elegant',
                'slug' => 'classic-elegant',
                'component_slug' => 'classic-elegant',
                'preview_url' => 'https://example.com/templates/classic-elegant',
                'category' => 'classic',
                'tier_id' => $tiers['free'],
                'status' => 'active',
            ],
            [
                'name' => 'Javanese Elegant',
                'slug' => 'javanese-elegant',
                'component_slug' => 'javanese-elegant',
                'preview_url' => 'https://example.com/templates/javanese-elegant',
                'category' => 'javanese',
                'tier_id' => $tiers['exclusive'],
                'status' => 'active',
            ],
            [
                'name' => 'Retro',
                'slug' => 'retro',
                'component_slug' => 'retro',
                'preview_url' => 'https://example.com/templates/retro',
                'category' => 'retro',
                'tier_id' => $tiers['free'],
                'status' => 'active',
            ],
            [
                'name' => 'Mini Game Adventure',
                'slug' => 'mini-game',
                'component_slug' => 'mini-game',
                'preview_url' => 'https://example.com/templates/mini-game',
                'category' => 'game',
                'tier_id' => $tiers['signature'],
                'status' => 'active',
            ],
        ];

        foreach ($templates as $template) {
            Template::updateOrCreate(
                ['slug' => $template['slug']],
                $template,
            );
        }
    }
}
