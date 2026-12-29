<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Configuration changes have no staff subject. They name what changed in target.
        Schema::table('admin_audit_logs', function (Blueprint $table): void {
            $table->unsignedBigInteger('subject_id')->nullable()->change();
            $table->string('target', 320)->nullable();
        });

        Schema::table('documents', function (Blueprint $table): void {
            $table->unsignedInteger('version')->default(1);
        });

        // Revision 2 requires these tables in core. Group routing stays unavailable until Phase 2.
        Schema::create('groups', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('group_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('group_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['group_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_members');
        Schema::dropIfExists('groups');

        Schema::table('documents', function (Blueprint $table): void {
            $table->dropColumn('version');
        });

        // subject_id stays nullable so configuration entries already in the log are kept.
        Schema::table('admin_audit_logs', function (Blueprint $table): void {
            $table->dropColumn('target');
        });
    }
};
