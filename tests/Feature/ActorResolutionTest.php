<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use App\Services\ActorResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActorResolutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_acting_user_selector(): void
    {
        $this->get('/')->assertRedirect(route('acting.select'));
    }

    public function test_a_dummy_user_can_be_selected_and_act_in_the_workspace(): void
    {
        $dummy = User::factory()->dummy()->create(['role' => UserRole::Developer]);

        $this->get(route('acting.select'))->assertOk()->assertSee($dummy->name);

        $this->post(route('acting.store', $dummy))->assertRedirect(route('dashboard'));

        $this->assertSame($dummy->id, session(ActorResolver::SESSION_KEY));
        $this->get(route('dashboard'))->assertOk()->assertSee($dummy->name);
    }

    public function test_real_authentication_takes_precedence_over_a_dummy_session(): void
    {
        $dummy = User::factory()->dummy()->create();
        $real = User::factory()->admin()->create();

        $this->withSession([ActorResolver::SESSION_KEY => $dummy->id]);

        $this->actingAs($real)->get(route('dashboard'))->assertOk();

        $this->assertFalse(app(ActorResolver::class)->isUsingDummy());
    }

    public function test_inactive_dummy_users_cannot_be_impersonated(): void
    {
        $dummy = User::factory()->dummy()->create(['is_active' => false]);

        $this->post(route('acting.store', $dummy))->assertNotFound();
    }

    public function test_dummy_simulation_can_be_disabled_by_configuration(): void
    {
        config(['projecto.dummy_users_enabled' => false]);

        $dummy = User::factory()->dummy()->create();

        $this->get(route('acting.select'))->assertOk()->assertSee('Dummy users are disabled');
        $this->post(route('acting.store', $dummy))->assertForbidden();
    }

    public function test_only_dummy_users_are_listed_in_the_selector(): void
    {
        $dummy = User::factory()->dummy()->create();
        $real = User::factory()->create();

        $response = $this->get(route('acting.select'))->assertOk();

        $response->assertSee($dummy->name);
        $response->assertDontSee($real->email);
    }

    public function test_non_members_cannot_view_a_project(): void
    {
        $outsider = User::factory()->create(['role' => UserRole::Developer]);
        $project = Project::factory()->create();

        $this->actingAs($outsider)->get(route('projects.show', $project))->assertForbidden();
    }
}
