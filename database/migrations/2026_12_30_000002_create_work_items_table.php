<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /* create work items table */
    public function up(): void
    {
        Schema::create('work_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->unsignedInteger('seq_no');
            $table->string('item_code', 24)->unique();
            $table->foreignId('creator_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assigned_to_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kind', 20)->default('task');
            $table->string('stage', 24)->default('todo')->index();
            $table->string('urgency', 20)->default('medium')->index();
            $table->string('title', 180);
            $table->text('details')->nullable();
            $table->unsignedTinyInteger('estimate_points')->nullable();
            $table->date('due_on')->nullable()->index();
            $table->timestamp('completed_at')->nullable()->index();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['project_id', 'seq_no']);
            $table->index(['assigned_to_id', 'stage']);
            $table->index(['creator_id', 'stage']);
        });
    }

    /* drop work items table */
    public function down(): void
    {
        Schema::dropIfExists('work_items');
    }
};
