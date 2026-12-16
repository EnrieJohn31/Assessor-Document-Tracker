<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 64)->nullable()->unique();
            $table->string('email')->nullable()->change();
            $table->boolean('must_change_password')->default(false);
        });

        DB::table('users')->select('id')->eachById(function (object $user): void {
            DB::table('users')->where('id', $user->id)->update([
                'username' => "staff-{$user->id}",
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 64)->change();
        });
    }

    public function down(): void
    {
        if (DB::table('users')->whereNull('email')->exists()) {
            throw new RuntimeException('Assign unique email addresses to staff before rolling back to email sign-in.');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'must_change_password']);
            $table->string('email')->change();
        });
    }
};
