<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /* add user profile columns */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 50)->nullable()->unique()->after('name');
            $table->string('job_title', 100)->nullable()->after('password');
            $table->string('avatar_path')->nullable()->after('job_title');
            $table->string('avatar_color', 16)->default('#4F46E5')->after('avatar_path');
            $table->string('account_status', 20)->default('active')->index()->after('avatar_color');
            $table->boolean('notify_by_email')->default(true)->after('account_status');
            $table->string('timezone', 64)->default('UTC')->after('notify_by_email');
            $table->timestamp('last_login_at')->nullable()->after('timezone');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->softDeletes()->after('updated_at');
        });
    }

    /* remove user profile columns */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropSoftDeletes();
            $table->dropColumn([
                'username',
                'job_title',
                'avatar_path',
                'avatar_color',
                'account_status',
                'notify_by_email',
                'timezone',
                'last_login_at',
                'last_login_ip',
            ]);
        });
    }
};
