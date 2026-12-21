<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('office_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('section_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('role', 24)->default('staff');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('access_version')->default(1);
            $table->unsignedTinyInteger('failed_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->timestamp('last_login_at')->nullable();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedTinyInteger('system_admin_slot')->nullable()
                ->virtualAs("CASE WHEN role = 'system_admin' THEN 1 ELSE NULL END")->unique();
            $table->unsignedBigInteger('office_admin_slot')->nullable()
                ->virtualAs("CASE WHEN role = 'office_admin' THEN office_id ELSE NULL END")->unique();
        });

        Schema::create('admin_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('actor_office_id')->nullable()->constrained('offices')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 40);
            $table->json('details');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_audit_logs');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['system_admin_slot']);
            $table->dropUnique(['office_admin_slot']);
            $table->dropColumn(['system_admin_slot', 'office_admin_slot']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('office_id');
            $table->dropConstrainedForeignId('section_id');
            $table->dropColumn(['role', 'is_active', 'access_version', 'failed_attempts', 'locked_until', 'last_login_at']);
        });
    }
};
