<?php

namespace Tests\Feature;

use App\Enums\ApiScope;
use App\Enums\ProjectRole;
use App\Models\ApiKey;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ApiKeyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_requests_without_a_bearer_token_are_rejected(): void
    {
        $this->getJson('/api/v1/projects')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'A Bearer API key is required.');
    }

    public function test_invalid_bearer_tokens_are_rejected(): void
    {
        $this->withToken('pk_invalid.'.str_repeat('a', 64))
            ->getJson('/api/v1/projects')
            ->assertUnauthorized();
    }

    public function test_revoked_keys_are_rejected(): void
    {
        [$key, $plaintext] = $this->apiKey([ApiScope::ProjectsRead]);

        $key->forceFill(['revoked_at' => now()])->save();

        $this->withToken($plaintext)->getJson('/api/v1/projects')->assertUnauthorized();
    }

    public function test_expired_keys_are_rejected(): void
    {
        [$key, $plaintext] = $this->apiKey([ApiScope::ProjectsRead]);

        $key->forceFill(['expires_at' => now()->subMinute()])->save();

        $this->withToken($plaintext)->getJson('/api/v1/projects')->assertUnauthorized();
    }

    public function test_keys_missing_a_required_scope_are_forbidden(): void
    {
        [$key, $plaintext] = $this->apiKey([ApiScope::ProjectsRead]);

        $this->withToken($plaintext)
            ->getJson('/api/v1/tickets')
            ->assertForbidden()
            ->assertJsonPath('message', 'This API key does not have the required scope: tickets:read.');
    }

    public function test_a_project_scoped_key_only_sees_its_own_project(): void
    {
        [$key, $plaintext] = $this->apiKey([ApiScope::ProjectsRead, ApiScope::TicketsRead], scopeToProject: true);

        $otherProject = Project::factory()->create();

        $this->withToken($plaintext)
            ->getJson('/api/v1/projects')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $key->project_id);

        $this->withToken($plaintext)
            ->getJson('/api/v1/projects/'.$otherProject->id)
            ->assertNotFound();

        $foreignTicket = Ticket::factory()->create(['project_id' => $otherProject->id]);

        $this->withToken($plaintext)
            ->getJson('/api/v1/tickets/'.$foreignTicket->key)
            ->assertNotFound();
    }

    public function test_a_key_still_respects_its_owner_project_membership(): void
    {
        $outsider = User::factory()->create();

        ['plaintext' => $plaintext] = app(ApiKeyService::class)->generate(
            $outsider,
            'Outsider agent',
            [ApiScope::ProjectsRead->value],
        );

        $this->withToken($plaintext)
            ->getJson('/api/v1/projects')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_api_requests_are_written_to_the_audit_log(): void
    {
        [$key, $plaintext] = $this->apiKey([ApiScope::ProjectsRead]);

        $this->withToken($plaintext)->getJson('/api/v1/projects')->assertOk();

        $this->assertDatabaseHas('api_request_logs', [
            'api_key_id' => $key->id,
            'user_id' => $key->created_by,
            'method' => 'GET',
            'path' => '/api/v1/projects',
            'status_code' => 200,
        ]);
    }

    public function test_api_requests_are_rate_limited_per_key(): void
    {
        config(['projecto.api.rate_limit_per_minute' => 2]);

        [, $plaintext] = $this->apiKey([ApiScope::ProjectsRead]);

        $this->withToken($plaintext)->getJson('/api/v1/projects')->assertOk();
        $this->withToken($plaintext)->getJson('/api/v1/projects')->assertOk();
        $this->withToken($plaintext)->getJson('/api/v1/projects')->assertTooManyRequests();
    }

    public function test_api_responses_use_a_consistent_error_envelope(): void
    {
        $this->getJson('/api/v1/projects')
            ->assertUnauthorized()
            ->assertJsonStructure(['message', 'errors']);
    }

    public function test_project_members_include_their_project_roles(): void
    {
        [$key, $plaintext] = $this->apiKey([ApiScope::ProjectsRead], scopeToProject: true);

        $developer = User::factory()->create();
        $key->project->projectMembers()->create([
            'user_id' => $developer->id,
            'role' => ProjectRole::Developer,
            'joined_at' => now(),
        ]);

        $this->withToken($plaintext)
            ->getJson('/api/v1/projects/'.$key->project_id.'/members')
            ->assertOk()
            ->assertJsonFragment([
                'role' => ProjectRole::Manager->value,
            ])
            ->assertJsonFragment([
                'role' => ProjectRole::Developer->value,
            ])
            ->assertJsonCount(2, 'data');
    }

    /**
     * @param  array<int, ApiScope>  $scopes
     * @return array{0: ApiKey, 1: string}
     */
    private function apiKey(array $scopes, bool $scopeToProject = false): array
    {
        $owner = User::factory()->projectManager()->create();
        $project = Project::factory()->create(['owner_id' => $owner->id]);

        $project->projectMembers()->updateOrCreate(
            ['user_id' => $owner->id],
            ['role' => ProjectRole::Manager, 'joined_at' => now()],
        );

        $result = app(ApiKeyService::class)->generate(
            $owner,
            'Test agent',
            array_map(fn (ApiScope $scope): string => $scope->value, $scopes),
            $scopeToProject ? $project : null,
        );

        return [$result['key'], $result['plaintext']];
    }
}
