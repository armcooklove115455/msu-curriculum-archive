<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProvisionStaffCommand extends Command
{
    protected $signature = 'users:staff
                            {email : Email address of the Staff}
                            {name : Display name of the Staff}';

    protected $description = 'Provision a Staff account';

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

        $user = User::query()->firstOrNew([
            'email' => $email,
        ]);

        if ($user->exists && $user->isItAdmin()) {
            $this->error(
                'This email belongs to an IT Administrator. Cannot change the role to Staff.'
            );

            return self::FAILURE;
        }

        $wasExisting = $user->exists;

        $user->name = $name;
        $user->role = User::ROLE_STAFF;
        $user->is_active = true;
        $user->save();

        $this->info(
            $wasExisting
            ? "Existing user updated as Staff: {$email}"
            : "Staff created successfully: {$email}"
        );

        return self::SUCCESS;
    }
}
