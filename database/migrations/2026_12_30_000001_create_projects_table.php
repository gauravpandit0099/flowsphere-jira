<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /* create projects table */
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('code', 10)->unique();
            $table->string('title', 120);
            $table->text('description')->nullable();
            $table->string('board_style', 20)->default('scrum');
            $table->string('accent_color', 16)->default('#132836');
            $table->unsignedInteger('next_seq_no')->default(1);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index(['owner_id', 'archived_at']);
        });
    }

    /* drop projects table */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
