<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProvisionItAdminCommand extends Command
{
    protected $signature = 'users:it-admin
                            {email : Email address of the IT Administrator}
                            {name : Display name of the IT Administrator}';

    protected $description = 'Provision the initial IT Administrator account';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        $name = trim((string) $this->argument('name'));

        $validator = Validator::make([
            'email' => $email,
            'name' => $name,
        ], [
            'email' => ['required', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $existingAdmin = User::query()
            ->where('role', User::ROLE_IT_ADMIN)
            ->first();

        if (
            $existingAdmin !== null
            && strcasecmp($existingAdmin->email, $email) !== 0
        ) {
            $this->error(
                'An IT Administrator already exists. This command only provisions the initial IT Administrator.'
            );

            return self::FAILURE;
        }

        $user = User::query()->firstOrNew([
            'email' => $email,
        ]);

        $wasExisting = $user->exists;

        $user->name = $name;
        $user->role = User::ROLE_IT_ADMIN;
        $user->is_active = true;
        $user->save();

        $this->info(
            $wasExisting
            ? "Existing user updated as IT Administrator: {$email}"
            : "IT Administrator created successfully: {$email}"
        );

        return self::SUCCESS;
    }
}
