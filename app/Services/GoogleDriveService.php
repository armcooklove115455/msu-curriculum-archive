<?php

namespace App\Services;

use App\Models\GoogleDriveConnection;
use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Google\Service\Drive\FileList;
use InvalidArgumentException;
use RuntimeException;

class GoogleDriveService
{
    private const FILE_FIELDS = 'id,name,mimeType,webViewLink,parents,size,modifiedTime,trashed';

    private const FOLDER_MIME_TYPE = 'application/vnd.google-apps.folder';

    public function __construct(
        private GoogleDriveClientFactory $clientFactory,
    ) {}

    /**
     * Get a short-lived access token for Google Picker.
     */
    public function getAccessTokenForPicker(): string
    {
        $client = $this->makeAuthenticatedClient();
        $token = $client->getAccessToken();

        $accessToken = is_array($token)
            ? ($token['access_token'] ?? null)
            : null;

        if (! is_string($accessToken) || $accessToken === '') {
            throw new RuntimeException('Unable to retrieve Google Drive access token.');
        }

        return $accessToken;
    }

    /**
     * Get metadata for a Google Drive file.
     */
    public function getFileMetadata(string $fileId): DriveFile
    {
        $fileId = trim($fileId);

        if ($fileId === '') {
            throw new InvalidArgumentException('A Google Drive file ID is required.');
        }

        $drive = $this->makeDriveService();

        return $drive->files->get($fileId, [
            'fields' => self::FILE_FIELDS,
        ]);
    }

    /**
     * Get metadata and verify that the selected item is a folder.
     */
    public function getFolderMetadata(string $folderId): DriveFile
    {
        $folder = $this->getFileMetadata($folderId);

        if ($folder->getMimeType() !== self::FOLDER_MIME_TYPE) {
            throw new RuntimeException('The selected Google Drive item is not a folder.');
        }

        return $folder;
    }

    /**
     * List one page of files inside a Google Drive folder.
     */
    public function listFilesInFolder(
        string $folderId,
        int $pageSize = 100,
        ?string $pageToken = null,
    ): FileList {
        $folderId = trim($folderId);

        if ($folderId === '') {
            throw new InvalidArgumentException('A Google Drive folder ID is required.');
        }

        if ($pageSize < 1 || $pageSize > 1000) {
            throw new InvalidArgumentException('Page size must be between 1 and 1000.');
        }

        $escapedFolderId = addcslashes($folderId, "\\'");

        $parameters = [
            'q' => sprintf(
                "'%s' in parents and trashed = false",
                $escapedFolderId,
            ),
            'pageSize' => $pageSize,
            'spaces' => 'drive',
            'orderBy' => 'name',
            'fields' => sprintf(
                'nextPageToken, files(%s)',
                self::FILE_FIELDS,
            ),
        ];

        if ($pageToken !== null && $pageToken !== '') {
            $parameters['pageToken'] = $pageToken;
        }

        $drive = $this->makeDriveService();

        return $drive->files->listFiles($parameters);
    }

    /**
     * Create an authenticated Google Drive service instance.
     */
    private function makeDriveService(): Drive
    {
        return new Drive($this->makeAuthenticatedClient());
    }

    /**
     * Refresh the access token using the central account's refresh token.
     */
    private function makeAuthenticatedClient(): Client
    {
        $connection = GoogleDriveConnection::query()
            ->where(
                'connection_key',
                GoogleDriveConnection::CONNECTION_KEY_PRIMARY,
            )
            ->first();

        if (! $connection) {
            throw new RuntimeException('The primary Google Drive connection has not been configured.');
        }

        $refreshToken = $connection->refresh_token;

        if (! is_string($refreshToken) || trim($refreshToken) === '') {
            throw new RuntimeException('The primary Google Drive refresh token is missing.');
        }

        $client = $this->clientFactory->make();

        $token = $client->fetchAccessTokenWithRefreshToken($refreshToken);

        $accessToken = $token['access_token'] ?? null;

        if (
            isset($token['error'])
            || ! is_string($accessToken)
            || $accessToken === ''
        ) {
            throw new RuntimeException('Unable to refresh Google Drive access token.');
        }

        // Preserve a replacement refresh token if Google returns one.
        $newRefreshToken = $token['refresh_token'] ?? null;

        if (
            is_string($newRefreshToken)
            && $newRefreshToken !== ''
            && $newRefreshToken !== $refreshToken
        ) {
            $connection->refresh_token = $newRefreshToken;
        }

        $connection->last_verified_at = now();
        $connection->save();

        return $client;
    }
}
