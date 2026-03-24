<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        AppSetting::setValue('setup_complete', 'true');
    }

    public function test_guest_cannot_access_projects(): void
    {
        $response = $this->get(route('projects.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_list_projects(): void
    {
        $user = User::factory()->create();
        Project::factory()->count(3)->create();

        $response = $this->actingAs($user)->get(route('projects.index'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('projects/index'));
    }

    public function test_authenticated_user_can_view_create_form(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('projects.create'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('projects/create'));
    }

    public function test_can_create_project_with_valid_data(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('projects.store'), [
            'name' => 'Test Project',
            'local_port' => 8000,
            'hostname' => 'test.example.com',
        ]);

        $response->assertRedirect(route('projects.index'));
        $this->assertDatabaseHas('projects', [
            'name' => 'Test Project',
            'local_port' => 8000,
            'hostname' => 'test.example.com',
        ]);
    }

    public function test_store_validates_required_fields(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('projects.store'), []);

        $response->assertSessionHasErrors(['name', 'local_port', 'hostname']);
    }

    public function test_store_validates_port_range(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('projects.store'), ['name' => 'Test', 'local_port' => 0, 'hostname' => 'test.com'])
            ->assertSessionHasErrors(['local_port']);

        $this->actingAs($user)
            ->post(route('projects.store'), ['name' => 'Test', 'local_port' => 99999, 'hostname' => 'test.com'])
            ->assertSessionHasErrors(['local_port']);

        $this->actingAs($user)
            ->post(route('projects.store'), ['name' => 'Test', 'local_port' => 3000, 'hostname' => 'test.com'])
            ->assertSessionHasNoErrors();
    }

    public function test_can_update_project(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $response = $this->actingAs($user)->put(route('projects.update', $project), [
            'name' => 'Updated Name',
            'local_port' => 9000,
            'hostname' => 'updated.example.com',
        ]);

        $response->assertRedirect(route('projects.index'));
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Updated Name',
        ]);
    }

    public function test_can_delete_project(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $response = $this->actingAs($user)->delete(route('projects.destroy', $project));

        $response->assertRedirect(route('projects.index'));
        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }
}
