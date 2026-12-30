<?php

namespace App\Services;

use Google\Client;
use RuntimeException;

class GoogleDriveClientFactory
{
    public function make(): Client
    {
        $clientId = config('services.google.client_id');
        $clientSecret = config('services.google.client_secret');
        $redirectUri = config('services.google_drive.redirect');

        if (
            ! is_string($clientId) || trim($clientId) === ''
            || ! is_string($clientSecret) || trim($clientSecret) === ''
            || ! is_string($redirectUri) || trim($redirectUri) === ''
        ) {
            throw new RuntimeException(
                'Google Drive OAuth configuration is incomplete. Check GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET and GOOGLE_DRIVE_REDIRECT_URI.'
            );
        }

        $client = new Client;

        $client->setApplicationName((string) config('app.name'));
        $client->setClientId($clientId);
        $client->setClientSecret($clientSecret);
        $client->setRedirectUri($redirectUri);

        $client->setScopes([
            'openid',
            'email',
            'profile',
            'https://www.googleapis.com/auth/drive.file',
        ]);

        // Request an access token that can be refreshed later.
        $client->setAccessType('offline');

        // Ask the user to select the central Google account and grant consent.
        $client->setPrompt('consent select_account');

        return $client;
    }
}
