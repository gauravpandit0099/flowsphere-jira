<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /* create workflow stages table */
    public function up(): void
    {
        Schema::create('workflow_stages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('slug', 40);
            $table->string('name', 60);
            $table->string('accent_color', 16)->default('#64748b');
            $table->unsignedInteger('position')->default(0);
            $table->unsignedInteger('wip_limit')->nullable();
            $table->boolean('is_terminal')->default(false);
            $table->timestamps();

            $table->unique(['project_id', 'slug']);
            $table->index(['project_id', 'position']);
        });
    }

    /* drop workflow stages table */
    public function down(): void
    {
        Schema::dropIfExists('workflow_stages');
    }
};
