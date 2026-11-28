<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sprint_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('tickets')->nullOnDelete();
            $table->unsignedInteger('number');
            $table->string('key', 24)->unique();
            $table->string('title');
            $table->longText('description')->nullable();
            $table->string('type')->default('task');
            $table->string('priority')->default('medium');
            $table->string('status')->default('todo');
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable();
            $table->decimal('estimate', 6, 2)->nullable();
            $table->json('acceptance_criteria')->nullable();
            $table->longText('technical_notes')->nullable();
            $table->longText('expected_behavior')->nullable();
            $table->longText('actual_behavior')->nullable();
            $table->longText('steps_to_reproduce')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['project_id', 'number']);
            $table->index(['project_id', 'status', 'archived_at']);
            $table->index(['project_id', 'sprint_id']);
            $table->index(['project_id', 'assignee_id']);
            $table->index(['project_id', 'type']);
            $table->index(['parent_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
