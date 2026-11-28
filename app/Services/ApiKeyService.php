<?php

namespace App\Services;

use App\Enums\ApiScope;
use App\Models\ApiKey;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Str;

class ApiKeyService
{
    /**
     * @param  array<int, string>  $scopes
     * @return array{key: ApiKey, plaintext: string}
     */
    public function generate(User $actor, string $name, array $scopes, ?Project $project = null, ?string $expiresAt = null): array
    {
        $plaintext = $this->newPlaintext();
        $prefix = Str::before($plaintext, '.');

        $key = ApiKey::create([
            'name' => $name,
            'prefix' => $prefix,
            'key_hash' => $this->hash($plaintext),
            'scopes' => array_values(array_unique($scopes)),
            'project_id' => $project?->id,
            'created_by' => $actor->id,
            'expires_at' => $expiresAt,
        ]);

        return ['key' => $key, 'plaintext' => $plaintext];
    }

    /**
     * @return array{key: ApiKey, plaintext: string}
     */
    public function rotate(ApiKey $key): array
    {
        $plaintext = $this->newPlaintext();

        $key->forceFill([
            'prefix' => Str::before($plaintext, '.'),
            'key_hash' => $this->hash($plaintext),
            'last_used_at' => null,
        ])->save();

        return ['key' => $key->refresh(), 'plaintext' => $plaintext];
    }

    public function revoke(ApiKey $key): void
    {
        $key->forceFill(['revoked_at' => now()])->save();
    }

    public function authenticate(string $plaintext): ?ApiKey
    {
        if (! str_contains($plaintext, '.') || strlen($plaintext) < 40) {
            return null;
        }

        $key = ApiKey::query()
            ->where('key_hash', $this->hash($plaintext))
            ->with(['creator', 'project'])
            ->first();

        if ($key === null || ! $key->isActive()) {
            return null;
        }

        $key->forceFill(['last_used_at' => now()])->saveQuietly();

        return $key;
    }

    /**
     * @return array<int, string>
     */
    public function defaultScopes(): array
    {
        return ApiScope::values();
    }

    private function newPlaintext(): string
    {
        return 'pk_'.Str::lower(Str::random(10)).'.'.Str::lower(bin2hex(random_bytes(32)));
    }

    private function hash(string $plaintext): string
    {
        return hash('sha256', $plaintext);
    }
}
