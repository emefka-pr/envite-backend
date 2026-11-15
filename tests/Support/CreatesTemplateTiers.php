<?php

namespace Tests\Support;

use App\Models\TemplateTier;

trait CreatesTemplateTiers
{
    /**
     * The migration seeds Gratis/Signature/Exclusive, so look them up first.
     * Tests that need a specific price pass it in $overrides.
     */
    protected function makeTier(array $overrides = []): TemplateTier
    {
        $slug = $overrides['slug'] ?? 'free';

        return TemplateTier::updateOrCreate(
            ['slug' => $slug],
            array_merge([
                'name' => ucfirst($slug),
                'level' => 0,
                'price' => 0,
                'description' => null,
                'is_active' => true,
            ], $overrides),
        );
    }

    protected function freeTier(): TemplateTier
    {
        return $this->makeTier([
            'slug' => 'free',
            'name' => 'Gratis',
            'level' => 0,
            'price' => 0,
        ]);
    }

    protected function paidTier(int $level = 1, float $price = 150000, string $slug = 'signature'): TemplateTier
    {
        return $this->makeTier([
            'slug' => $slug,
            'name' => ucfirst($slug),
            'level' => $level,
            'price' => $price,
        ]);
    }
}
