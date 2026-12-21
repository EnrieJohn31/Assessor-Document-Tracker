<?php

namespace App\Console\Commands;

use App\Modules\Directory\Models\Office;
use App\Modules\Identity\StaffAccounts;
use App\Modules\Identity\StaffRole;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateStaffAccount extends Command
{
    protected $signature = 'tracker:create-account {username} {name} {--email=} {--office=} {--system-admin}';

    protected $description = 'Create a staff account and issue a one-time temporary password';

    public function handle(StaffAccounts $accounts): int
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

        $systemAdmin = $this->option('system-admin');
        $officeCode = $this->option('office');
        $office = $officeCode === null ? null : Office::query()->active()->where('code', Str::upper($officeCode))->first();

        if (($systemAdmin && $officeCode !== null) || (! $systemAdmin && ! $office)) {
            $this->error('Use --office with an active office code for staff, or --system-admin for the designated administrator.');

            return self::FAILURE;
        }

        try {
            [$user, $temporaryPassword] = $accounts->create([
                ...$validator->validated(),
                'role' => $systemAdmin ? StaffRole::SystemAdmin->value : StaffRole::Staff->value,
                'office_id' => $office?->id,
            ]);
        } catch (ValidationException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } catch (UniqueConstraintViolationException) {
            $this->error('An account with this username, email, or administrator assignment already exists.');

            return self::FAILURE;
        }

        $this->info("Account created for {$user->username}.");
        $this->line("Temporary password (shown once): {$temporaryPassword}");

        return self::SUCCESS;
    }
}
