<?php

namespace Database\Seeders;

use App\Models\Template;
use Illuminate\Database\Seeder;

class TemplateSeeder extends Seeder
{
    /**
     * Seed the templates table with default templates (idempotent).
     */
    public function run(): void
    {
        $templates = [
            [
                'name' => 'Classic Elegant',
                'slug' => 'classic-elegant',
                'component_slug' => 'classic-elegant',
                'preview_url' => 'https://example.com/templates/classic-elegant',
                'category' => 'classic',
                'is_premium' => false,
                'price' => null,
                'status' => 'active',
            ],
            [
                'name' => 'Javanese Elegant',
                'slug' => 'javanese-elegant',
                'component_slug' => 'javanese-elegant',
                'preview_url' => 'https://example.com/templates/javanese-elegant',
                'category' => 'javanese',
                'is_premium' => true,
                'price' => 100000,
                'status' => 'active',
            ],
            [
                'name' => 'Mini Game Adventure',
                'slug' => 'mini-game',
                'component_slug' => 'mini-game',
                'preview_url' => 'https://example.com/templates/mini-game',
                'category' => 'game',
                'is_premium' => true,
                'price' => 150000,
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
