<?php

namespace Tests\Feature;

use App\Enums\ApiScope;
use App\Enums\ProjectRole;
use App\Models\ApiKey;
use App\Models\Project;
use App\Models\User;
use App\Services\ApiKeyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiKeyManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_generated_keys_store_only_a_hash_and_show_the_plaintext_once(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('settings.api-keys.store'), [
            'name' => 'CI agent',
            'scopes' => [ApiScope::ProjectsRead->value, ApiScope::TicketsRead->value],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('new_api_key');

        $plaintext = session('new_api_key');
        $key = ApiKey::query()->firstOrFail();

        $this->assertStringContainsString('.', $plaintext);
        $this->assertNotSame($plaintext, $key->key_hash);
        $this->assertSame(hash('sha256', $plaintext), $key->key_hash);
        $this->assertSame([ApiScope::ProjectsRead->value, ApiScope::TicketsRead->value], $key->scopes);

        $this->assertDatabaseMissing('api_keys', ['key_hash' => $plaintext]);
    }

    public function test_rotating_a_key_invalidates_the_previous_secret(): void
    {
        $admin = User::factory()->admin()->create();

        ['key' => $key, 'plaintext' => $oldPlaintext] = app(ApiKeyService::class)->generate(
            $admin,
            'Rotating agent',
            [ApiScope::ProjectsRead->value],
        );

        $this->withToken($oldPlaintext)->getJson('/api/v1/projects')->assertOk();

        $this->actingAs($admin)
            ->patch(route('settings.api-keys.rotate', $key))
            ->assertRedirect()
            ->assertSessionHas('new_api_key');

        $newPlaintext = session('new_api_key');

        $this->assertNotSame($oldPlaintext, $newPlaintext);
        $this->withToken($oldPlaintext)->getJson('/api/v1/projects')->assertUnauthorized();
        $this->withToken($newPlaintext)->getJson('/api/v1/projects')->assertOk();
    }

    public function test_revoking_a_key_blocks_further_requests(): void
    {
        $admin = User::factory()->admin()->create();

        ['key' => $key, 'plaintext' => $plaintext] = app(ApiKeyService::class)->generate(
            $admin,
            'Revocable agent',
            [ApiScope::ProjectsRead->value],
        );

        $this->actingAs($admin)
            ->post(route('settings.api-keys.revoke', $key))
            ->assertRedirect();

        $this->assertNotNull($key->refresh()->revoked_at);
        $this->withToken($plaintext)->getJson('/api/v1/projects')->assertUnauthorized();
    }

    public function test_only_admins_can_manage_global_keys(): void
    {
        $developer = User::factory()->create();

        $this->actingAs($developer)->get(route('settings.api-keys.index'))->assertForbidden();
        $this->actingAs($developer)->post(route('settings.api-keys.store'), [
            'name' => 'Nope',
            'scopes' => [ApiScope::ProjectsRead->value],
        ])->assertForbidden();
    }

    public function test_project_managers_can_manage_project_keys(): void
    {
        $manager = User::factory()->projectManager()->create();
        $project = Project::factory()->create(['owner_id' => $manager->id]);

        $this->actingAs($manager)
            ->get(route('projects.api-keys.index', $project))
            ->assertOk();

        $this->actingAs($manager)
            ->post(route('projects.api-keys.store', $project), [
                'name' => 'Project agent',
                'scopes' => [ApiScope::TicketsRead->value],
            ])
            ->assertRedirect()
            ->assertSessionHas('new_api_key');

        $this->assertSame($project->id, ApiKey::query()->firstOrFail()->project_id);
    }

    public function test_project_developers_cannot_manage_project_keys(): void
    {
        $manager = User::factory()->projectManager()->create();
        $project = Project::factory()->create(['owner_id' => $manager->id]);
        $developer = User::factory()->create();
        $project->projectMembers()->create([
            'user_id' => $developer->id,
            'role' => ProjectRole::Developer,
            'joined_at' => now(),
        ]);

        $this->actingAs($developer)
            ->get(route('projects.api-keys.index', $project))
            ->assertForbidden();
    }

    public function test_the_api_documentation_page_renders(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('docs.api'))
            ->assertOk()
            ->assertSee('Projecto API v1');
    }

    public function test_a_created_key_can_actually_authenticate(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('settings.api-keys.store'), [
            'name' => 'Working agent',
            'scopes' => [ApiScope::ProjectsRead->value],
        ]);

        $plaintext = session('new_api_key');

        $this->withToken($plaintext)->getJson('/api/v1/projects')->assertOk();
    }
}
