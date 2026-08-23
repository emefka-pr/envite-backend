<?php

namespace Database\Seeders;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $customer = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'password',
            'role' => 'customer',
            'phone' => '08123456789',
            'status' => 'active',
        ]);

        $template = Template::create([
            'name' => 'Classic Elegant',
            'slug' => 'classic-elegant',
            'preview_url' => 'https://example.com/templates/classic-elegant',
            'component_slug' => 'classic-elegant',
            'category' => 'classic',
            'is_premium' => false,
            'price' => null,
            'status' => 'active',
        ]);

        Invitation::create([
            'user_id' => $customer->id,
            'template_id' => $template->id,
            'slug' => 'budi-siti',
            'groom_name' => 'Budi Santoso',
            'bride_name' => 'Siti Rahayu',
            'groom_nickname' => 'Budi',
            'bride_nickname' => 'Siti',
            'akad_date' => now()->addMonth(),
            'akad_location' => 'Masjid Agung Bandung',
            'resepsi_date' => now()->addMonth()->addDay(),
            'resepsi_location' => 'Hotel Grand Bandung',
            'location_map_url' => 'https://maps.google.com/?q=Hotell+Grand+Bandung',
            'story' => 'Kami pertama bertemu di sebuah acara...',
            'is_published' => true,
        ]);
    }
}
