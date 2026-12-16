<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateStaffAccount extends Command
{
    protected $signature = 'tracker:create-account {username} {name} {--email=}';

    protected $description = 'Create a staff account and issue a one-time temporary password';

    public function handle(): int
    {
        $validator = Validator::make([
            'username' => Str::lower(trim($this->argument('username'))),
            'name' => trim($this->argument('name')),
            'email' => $this->option('email') ?: null,
        ], [
            'username' => ['required', 'regex:/^[a-z0-9][a-z0-9._-]*$/D', 'min:3', 'max:64', 'unique:users,username'],
            'name' => ['required', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $temporaryPassword = Str::password(24);
        $user = new User([...$validator->validated(), 'password' => $temporaryPassword]);
        $user->must_change_password = true;

        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            $this->error('The username or email is already in use.');

            return self::FAILURE;
        }

        $this->info("Staff account created for {$user->username}.");
        $this->line("Temporary password (shown once): {$temporaryPassword}");

        return self::SUCCESS;
    }
}
