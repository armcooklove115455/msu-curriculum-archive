<?php

namespace Database\Factories;

use App\Models\GoogleDriveConnection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GoogleDriveConnection>
 */
class GoogleDriveConnectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'connection_key' => GoogleDriveConnection::CONNECTION_KEY_PRIMARY,
            'google_account_id' => fake()->numerify('#####################'),
            'account_email' => fake()->safeEmail(),
            'refresh_token' => 'test-refresh-token',
            'scopes' => [
                'openid',
                'email',
                'profile',
                'https://www.googleapis.com/auth/drive.file',
            ],
            'selected_folder_id' => null,
            'selected_folder_name' => null,
            'connected_by' => null,
            'connected_at' => now(),
            'last_verified_at' => null,
        ];
    }
}
