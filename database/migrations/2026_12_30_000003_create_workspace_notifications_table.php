<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /* create workspace notifications table */
    public function up(): void
    {
        Schema::create('workspace_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('work_item_id')->nullable()->constrained('work_items')->nullOnDelete();
            $table->string('category', 32)->default('system');
            $table->string('title', 160);
            $table->string('message', 255)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['recipient_id', 'read_at', 'created_at']);
        });
    }

    /* drop workspace notifications table */
    public function down(): void
    {
        Schema::dropIfExists('workspace_notifications');
    }
};
