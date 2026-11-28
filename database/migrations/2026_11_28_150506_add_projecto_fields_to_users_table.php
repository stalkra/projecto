<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('viewer')->after('password');
            $table->string('title')->nullable()->after('role');
            $table->string('avatar_color', 20)->default('slate')->after('title');
            $table->boolean('is_dummy')->default(false)->after('avatar_color');
            $table->boolean('is_active')->default(true)->after('is_dummy');
            $table->index(['is_dummy', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['is_dummy', 'is_active']);
            $table->dropColumn(['role', 'title', 'avatar_color', 'is_dummy', 'is_active']);
        });
    }
};
