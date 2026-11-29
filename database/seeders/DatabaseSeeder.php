<?php

namespace Database\Seeders;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(TemplateTierSeeder::class);
        $this->call(TemplateSeeder::class);

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'admin',
            'status' => 'active',
        ]);
        $admin->markEmailAsVerified();

        $customer = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'password',
            'role' => 'customer',
            'phone' => '08123456789',
            'status' => 'active',
        ]);
        $customer->markEmailAsVerified();

        $template = Template::where('slug', 'classic-elegant')->firstOrFail();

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
            'gift_accounts' => [
                [
                    'type' => 'bank',
                    'label' => 'Mempelai Pria',
                    'bank_name' => 'BCA',
                    'account_number' => '1234567890',
                    'account_holder' => 'Budi Santoso',
                ],
                [
                    'type' => 'ewallet',
                    'label' => 'Mempelai Wanita',
                    'bank_name' => 'DANA',
                    'account_number' => '081234567890',
                    'account_holder' => 'Siti Rahayu',
                ],
            ],
            'gift_address' => 'Jl. Merdeka No. 10, Bandung, Jawa Barat 40111',
            'is_published' => true,
        ]);

        $invitation = Invitation::where('slug', 'budi-siti')->firstOrFail();

        $guestNames = [
            'Ahmad Fauzi',
            'Siti Nurhaliza',
            'Bambang Pamungkas',
            'Dewi Lestari',
            'Rizky Pratama',
            'Nadia Safitri',
        ];

        foreach ($guestNames as $name) {
            $invitation->guests()->create([
                'name' => $name,
                'slug_code' => Str::random(16),
            ]);
        }
    }
}
