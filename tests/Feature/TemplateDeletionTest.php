<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use App\Services\TemplateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TemplateDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_template_in_use_cannot_be_deleted_and_thumbnail_survives(): void
    {
        $admin = $this->makeAdmin();
        $template = $this->makeTemplate(['thumbnail' => 'template-thumbnails/keep-me.png']);
        $this->makeInvitation($template);

        $this->actingAs($admin)
            ->delete("/admin/templates/{$template->id}")
            ->assertSessionHasErrors('template');

        $this->assertDatabaseHas('templates', ['id' => $template->id]);
        $this->assertDatabaseHas('templates', [
            'id' => $template->id,
            'thumbnail' => 'template-thumbnails/keep-me.png',
        ]);
    }

    public function test_unused_template_can_be_deleted(): void
    {
        $admin = $this->makeAdmin();
        $template = $this->makeTemplate();

        $this->actingAs($admin)
            ->delete("/admin/templates/{$template->id}")
            ->assertRedirect(route('admin.templates.index'));

        $this->assertDatabaseMissing('templates', ['id' => $template->id]);
    }

    public function test_service_refuses_to_delete_a_used_template(): void
    {
        $template = $this->makeTemplate();
        $this->makeInvitation($template);

        $this->expectException(ValidationException::class);

        app(TemplateService::class)->delete($template);
    }

    protected function makeAdmin(): User
    {
        $u = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'admin',
            'status' => 'active',
        ]);
        $u->markEmailAsVerified();

        return $u;
    }

    protected function makeTemplate(array $overrides = []): Template
    {
        return Template::create(array_merge([
            'name' => 'Classic Elegant',
            'slug' => 'classic-elegant',
            'component_slug' => 'classic-elegant',
            'status' => 'active',
        ], $overrides));
    }

    protected function makeInvitation(Template $template): Invitation
    {
        $customer = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);

        return Invitation::create([
            'user_id' => $customer->id,
            'template_id' => $template->id,
            'slug' => 'budi-siti',
            'groom_name' => 'Budi',
            'bride_name' => 'Siti',
        ]);
    }
}
