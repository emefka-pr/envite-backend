<?php

namespace Tests\Feature\Customer;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_phone_numbers_are_normalised(): void
    {
        $this->assertSame('628123456789', PhoneNumber::normalize('08123456789'));
        $this->assertSame('628123456789', PhoneNumber::normalize('+62 812-3456-789'));
        $this->assertSame('628123456789', PhoneNumber::normalize('628123456789'));
        $this->assertSame('628123456789', PhoneNumber::normalize('8123456789'));
        $this->assertSame('6281234567', PhoneNumber::normalize('0812 345 67'));
        $this->assertNull(PhoneNumber::normalize(''));
        $this->assertNull(PhoneNumber::normalize('not-a-number'));
        $this->assertNull(PhoneNumber::normalize('12345'));
    }

    public function test_bulk_import_creates_guests_and_normalises_phone(): void
    {
        $customer = $this->makeCustomer();
        $this->makeInvitation($customer);

        $this->actingAs($customer)->post('/invitation/guests/import', [
            'names' => "Ahmad Fauzi, 08123456789\nSiti Nurhaliza\n\n  Budi Santoso  ",
        ])->assertRedirect()->assertSessionHas('success');

        $invitation = Invitation::first();

        $this->assertSame(3, $invitation->guests()->count());
        $this->assertDatabaseHas('guests', [
            'invitation_id' => $invitation->id,
            'name' => 'Ahmad Fauzi',
            'phone' => '628123456789',
        ]);
        $this->assertDatabaseHas('guests', ['name' => 'Budi Santoso', 'phone' => null]);
    }

    public function test_duplicates_are_skipped_case_insensitively(): void
    {
        $customer = $this->makeCustomer();
        $invitation = $this->makeInvitation($customer);
        $invitation->guests()->create(['name' => 'Andi', 'slug_code' => 'andi-token']);

        $this->actingAs($customer)->post('/invitation/guests/import', [
            'names' => "andi\nAndi\nANDI\nBudi",
        ])->assertRedirect();

        $this->assertSame(2, $invitation->guests()->count());
        $this->assertDatabaseHas('guests', ['name' => 'Budi']);
    }

    public function test_import_is_limited_to_500_rows(): void
    {
        $customer = $this->makeCustomer();
        $this->makeInvitation($customer);

        $names = implode("\n", array_map(fn ($i) => "Tamu {$i}", range(1, 501)));

        $this->actingAs($customer)->post('/invitation/guests/import', ['names' => $names])
            ->assertSessionHasErrors('rows');

        $this->assertSame(0, Invitation::first()->guests()->count());
    }

    public function test_import_accepts_exactly_500_rows(): void
    {
        $customer = $this->makeCustomer();
        $invitation = $this->makeInvitation($customer);

        $names = implode("\n", array_map(fn ($i) => "Tamu {$i}", range(1, 500)));

        $this->actingAs($customer)->post('/invitation/guests/import', ['names' => $names])
            ->assertSessionHasNoErrors();

        $this->assertSame(500, $invitation->guests()->count());
    }

    public function test_import_requires_at_least_one_name(): void
    {
        $customer = $this->makeCustomer();
        $this->makeInvitation($customer);

        $this->actingAs($customer)->post('/invitation/guests/import', ['names' => "  \n \n"])
            ->assertSessionHasErrors('names');
    }

    public function test_single_guest_can_store_a_phone(): void
    {
        $customer = $this->makeCustomer();
        $this->makeInvitation($customer);

        $this->actingAs($customer)->post('/invitation/guests', [
            'name' => 'Dewi',
            'phone' => '081298765432',
        ])->assertRedirect();

        $this->assertDatabaseHas('guests', [
            'name' => 'Dewi',
            'phone' => '6281298765432',
        ]);
    }

    public function test_guests_page_exposes_phone_and_template(): void
    {
        $customer = $this->makeCustomer();
        $invitation = $this->makeInvitation($customer, ['whatsapp_template' => 'Hai {nama}']);
        $invitation->guests()->create([
            'name' => 'Andi',
            'phone' => '628123456789',
            'slug_code' => 'andi-token',
        ]);

        $this->actingAs($customer)
            ->get('/invitation/guests')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('invitation/guests')
                ->where('guests.0.phone', '628123456789')
                ->where('invitation.whatsapp_template', 'Hai {nama}'));
    }

    protected function makeCustomer(): User
    {
        $u = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);
        $u->markEmailAsVerified();

        return $u;
    }

    protected function makeInvitation(User $user, array $overrides = []): Invitation
    {
        $template = Template::create([
            'name' => 'Classic Elegant',
            'slug' => 'classic-elegant',
            'component_slug' => 'classic-elegant',
            'status' => 'active',
        ]);

        return Invitation::create(array_merge([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'slug' => 'budi-siti',
            'groom_name' => 'Budi',
            'bride_name' => 'Siti',
        ], $overrides));
    }
}
