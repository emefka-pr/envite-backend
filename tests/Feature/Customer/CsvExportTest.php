<?php

namespace Tests\Feature\Customer;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\CreatesTemplateTiers;
use Tests\TestCase;

class CsvExportTest extends TestCase
{
    use CreatesTemplateTiers;
    use RefreshDatabase;

    public function test_customer_can_download_guests_csv(): void
    {
        $customer = $this->makeUser('customer', 'customer@example.com');
        $invitation = $this->makeInvitation($customer, $this->makeTemplate());
        $invitation->guests()->create([
            'name' => 'Ahmad Fauzi',
            'phone' => '081234567890',
            'slug_code' => Str::random(16),
        ]);
        $invitation->guests()->create([
            'name' => 'Siti Nurhaliza',
            'slug_code' => Str::random(16),
        ]);

        $response = $this->actingAs($customer)->get('/invitation/guests/export');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $response->assertHeader('Content-Disposition', 'attachment; filename="guests-budi-siti.csv"');

        $csv = $this->stripBom($response->getContent() ?? '');
        $lines = array_values(array_filter(array_map('trim', explode("\n", $csv))));

        $this->assertCount(3, $lines);
        $this->assertStringContainsString('name,phone,max_pax,is_attending,has_opened,first_opened_at,open_count,share_link', $lines[0]);
        $this->assertStringContainsString('Ahmad Fauzi', $lines[1]);
        $this->assertStringContainsString('Siti Nurhaliza', $lines[2]);
    }

    public function test_customer_can_download_rsvps_csv(): void
    {
        $customer = $this->makeUser('customer', 'customer@example.com');
        $invitation = $this->makeInvitation($customer, $this->makeTemplate(), ['is_published' => true]);
        $guest = $invitation->guests()->create([
            'name' => 'Ahmad Fauzi',
            'slug_code' => Str::random(16),
        ]);
        $invitation->rsvps()->create([
            'guest_id' => $guest->id,
            'name' => $guest->name,
            'attendance' => 'hadir',
            'guests' => 2,
            'message' => 'Selamat!',
        ]);

        $response = $this->actingAs($customer)->get('/invitation/rsvps/export');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $response->assertHeader('Content-Disposition', 'attachment; filename="rsvps-budi-siti.csv"');

        $csv = $this->stripBom($response->getContent() ?? '');
        $lines = array_values(array_filter(array_map('trim', explode("\n", $csv))));

        $this->assertCount(2, $lines);
        $this->assertStringContainsString('hadir', $lines[1]);
        $this->assertStringContainsString('Selamat!', $lines[1]);
    }

    public function test_customer_without_invitation_gets_404(): void
    {
        $customer = $this->makeUser('customer', 'customer@example.com');

        $this->actingAs($customer)->get('/invitation/guests/export')->assertNotFound();
        $this->actingAs($customer)->get('/invitation/rsvps/export')->assertNotFound();
    }

    public function test_customer_cannot_download_other_customers_csv(): void
    {
        $owner = $this->makeUser('customer', 'owner@example.com');
        $other = $this->makeUser('customer', 'other@example.com');
        $invitation = $this->makeInvitation($owner, $this->makeTemplate());
        $invitation->guests()->create([
            'name' => 'Ahmad Fauzi',
            'slug_code' => Str::random(16),
        ]);

        // `other` has no invitation of their own, so export is 404 (not 200 with owner's data).
        $this->actingAs($other)->get('/invitation/guests/export')->assertNotFound();
    }

    protected function stripBom(string $content): string
    {
        return Str::startsWith($content, "\xEF\xBB\xBF") ? substr($content, 3) : $content;
    }

    protected function makeUser(string $role, string $email): User
    {
        $user = User::create([
            'name' => ucfirst($role),
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'status' => 'active',
        ]);
        $user->markEmailAsVerified();

        return $user;
    }

    protected function makeTemplate(): Template
    {
        return Template::create([
            'name' => 'Classic Elegant',
            'slug' => 'classic-elegant',
            'component_slug' => 'classic-elegant',
            'status' => 'active',
            'tier_id' => $this->freeTier()->id,
        ]);
    }

    protected function makeInvitation(User $user, Template $template, array $overrides = []): Invitation
    {
        return Invitation::create(array_merge([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'slug' => 'budi-siti',
            'groom_name' => 'Budi',
            'bride_name' => 'Siti',
        ], $overrides));
    }
}
