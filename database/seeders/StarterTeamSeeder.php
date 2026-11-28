<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StarterTeamSeeder extends Seeder
{
    /**
     * Tables cleared before the starter team is created.
     *
     * @var array<int, string>
     */
    private const TABLES = [
        'api_request_logs',
        'api_keys',
        'ticket_activity_logs',
        'ticket_attachments',
        'ticket_comments',
        'ticket_relations',
        'ticket_labels',
        'tickets',
        'sprints',
        'project_members',
        'projects',
        'users',
    ];

    public function run(): void
    {
        $this->clearWorkspace();

        User::query()->create([
            'name' => 'Admin 1',
            'email' => 'admin1@projecto.test',
            'password' => 'password',
            'role' => UserRole::Admin,
            'title' => 'Administrator',
            'avatar_color' => 'indigo',
            'is_dummy' => false,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $teammates = [
            ['Project Manager 1', 'pm1@projecto.test', UserRole::ProjectManager, 'Project Manager', 'violet'],
            ['Programmer 1', 'programmer1@projecto.test', UserRole::Developer, 'Programmer', 'sky'],
            ['QA 1', 'qa1@projecto.test', UserRole::Qa, 'QA Engineer', 'amber'],
            ['Viewer 1', 'viewer1@projecto.test', UserRole::Viewer, 'Viewer', 'rose'],
        ];

        foreach ($teammates as [$name, $email, $role, $title, $color]) {
            User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => Str::random(40),
                'role' => $role,
                'title' => $title,
                'avatar_color' => $color,
                'is_dummy' => true,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
        }
    }

    private function clearWorkspace(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach (self::TABLES as $table) {
            DB::table($table)->truncate();
        }

        Schema::enableForeignKeyConstraints();

        Storage::disk(config('projecto.attachments.disk'))->deleteDirectory('attachments');
    }
}
