<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use App\Support\PreviewToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreviewTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_preview_reveals_a_draft(): void
    {
        $invitation = $this->createInvitation(['is_published' => false]);
        $token = app(PreviewToken::class)->make($invitation->slug);

        $this->getJson("/api/invitations/{$invitation->slug}?preview={$token}")
            ->assertOk()
            ->assertJsonPath('slug', $invitation->slug);
    }

    public function test_draft_is_hidden_without_a_token(): void
    {
        $invitation = $this->createInvitation(['is_published' => false]);

        $this->getJson("/api/invitations/{$invitation->slug}")->assertStatus(404);
    }

    public function test_expired_token_is_rejected(): void
    {
        $invitation = $this->createInvitation(['is_published' => false]);
        $token = app(PreviewToken::class)->make($invitation->slug, -1);

        $this->getJson("/api/invitations/{$invitation->slug}?preview={$token}")
            ->assertStatus(404);
    }

    public function test_tampered_token_is_rejected(): void
    {
        $invitation = $this->createInvitation(['is_published' => false]);
        $token = app(PreviewToken::class)->make($invitation->slug);

        [$expires, $signature] = explode('.', $token);

        $tampered = $expires.'.'.str_repeat('a', strlen($signature));

        $this->getJson("/api/invitations/{$invitation->slug}?preview={$tampered}")
            ->assertStatus(404);
    }

    public function test_token_cannot_be_reused_for_another_invitation(): void
    {
        $first = $this->createCustomer();
        $second = $this->createCustomer('other@example.com');

        $mine = $this->createInvitation(['is_published' => false], $first);
        $other = $this->createInvitation([
            'slug' => 'someone-else',
            'groom_name' => 'Agus',
            'bride_name' => 'Dewi',
            'is_published' => false,
        ], $second);

        $token = app(PreviewToken::class)->make($mine->slug);

        $this->getJson("/api/invitations/{$other->slug}?preview={$token}")
            ->assertStatus(404);
    }

    public function test_preview_works_for_an_already_published_invitation(): void
    {
        $invitation = $this->createInvitation(['is_published' => true]);
        $token = app(PreviewToken::class)->make($invitation->slug);

        // Regression: the preview branch used to run only when the invitation
        // was not publicly visible, so pressing Preview on a live invitation
        // fell through to the guest-token requirement and answered 404.
        $this->getJson("/api/invitations/{$invitation->slug}?preview={$token}")
            ->assertOk()
            ->assertJsonPath('slug', $invitation->slug);
    }

    public function test_preview_without_a_guest_token_still_works_when_published(): void
    {
        $invitation = $this->createInvitation(['is_published' => true]);
        $token = app(PreviewToken::class)->make($invitation->slug);

        $this->getJson("/api/invitations/{$invitation->slug}?to=&preview={$token}")
            ->assertOk();
    }

    public function test_dashboard_preview_link_works_for_a_published_invitation(): void
    {
        $customer = $this->createCustomer();
        $invitation = $this->createInvitation(['is_published' => true], $customer);

        $url = app(PreviewToken::class)->make($invitation->slug);

        $this->getJson("/api/invitations/{$invitation->slug}?preview={$url}")->assertOk();
    }

    public function test_preview_does_not_count_as_an_open(): void
    {
        $invitation = $this->createInvitation(['is_published' => false]);
        $token = app(PreviewToken::class)->make($invitation->slug);

        $this->getJson("/api/invitations/{$invitation->slug}?preview={$token}")->assertOk();

        $this->assertSame(0, $invitation->refresh()->view_count);
    }

    public function test_guest_token_path_still_works_for_published_invitations(): void
    {
        $invitation = $this->createInvitation(['is_published' => true]);
        $guest = $invitation->guests()->create(['name' => 'Andi', 'slug_code' => 'andi-token']);

        $this->getJson("/api/invitations/{$invitation->slug}?to={$guest->slug_code}")
            ->assertOk();
    }

    public function test_dashboard_exposes_a_draft_preview_url(): void
    {
        $customer = $this->createCustomer();
        $invitation = $this->createInvitation([], $customer);

        $this->actingAs($customer)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('metrics.invitation.draft_preview_url', fn ($url) => is_string($url)
                    && str_contains($url, "/{$invitation->slug}?preview=")));
    }

    protected function createCustomer(string $email = 'customer@example.com'): User
    {
        $u = User::create([
            'name' => 'Customer',
            'email' => $email,
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);
        $u->markEmailAsVerified();

        return $u;
    }

    protected function createInvitation(array $overrides = [], ?User $user = null): Invitation
    {
        $user ??= $this->createCustomer();

        $template = Template::firstOrCreate(
            ['slug' => 'classic-elegant'],
            [
                'name' => 'Classic Elegant',
                'component_slug' => 'classic-elegant',
                'status' => 'active',
            ]
        );

        return Invitation::create(array_merge([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'slug' => 'budi-siti',
            'groom_name' => 'Budi',
            'bride_name' => 'Siti',
            'is_published' => true,
        ], $overrides));
    }
}
