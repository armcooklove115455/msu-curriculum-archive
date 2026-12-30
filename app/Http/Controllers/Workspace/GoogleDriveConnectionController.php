<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\GoogleDriveConnection;
use App\Services\GoogleDriveClientFactory;
use App\Services\GoogleDriveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class GoogleDriveConnectionController extends Controller
{
    private const OAUTH_STATE_SESSION_KEY = 'google_drive_oauth_state';

    public function index(): View
    {
        $connection = GoogleDriveConnection::query()
            ->where(
                'connection_key',
                GoogleDriveConnection::CONNECTION_KEY_PRIMARY,
            )
            ->first();

        $pickerConfigured = filled(config('services.google_drive.picker_api_key'))
            && filled(config('services.google_drive.project_number'));

        return view('workspace.settings.google-drive', [
            'connection' => $connection,
            'pickerConfigured' => $pickerConfigured,
        ]);
    }

    /**
     * Redirect the IT Admin to Google's OAuth consent screen.
     */
    public function redirect(
        Request $request,
        GoogleDriveClientFactory $clientFactory,
    ): RedirectResponse {
        try {
            $state = Str::random(64);

            $client = $clientFactory->make();
            $client->setState($state);

            $authorizationUrl = $client->createAuthUrl();

            $request->session()->put(
                self::OAUTH_STATE_SESSION_KEY,
                $state,
            );

            return redirect()->away($authorizationUrl);
        } catch (Throwable $exception) {
            Log::warning('Unable to start Google Drive OAuth.', [
                'exception_class' => $exception::class,
            ]);

            return redirect()
                ->route('workspace.settings.google-drive.index')
                ->with('error', 'ไม่สามารถเริ่มต้นการเชื่อมต่อ Google Drive ได้ กรุณาตรวจสอบการตั้งค่า OAuth');
        }
    }

    /**
     * Handle Google's OAuth callback and save the central account.
     */
    public function callback(
        Request $request,
        GoogleDriveClientFactory $clientFactory,
    ): RedirectResponse {
        $expectedState = $request->session()->pull(
            self::OAUTH_STATE_SESSION_KEY,
        );

        $returnedState = $request->query('state');

        if (
            ! is_string($expectedState)
            || $expectedState === ''
            || ! is_string($returnedState)
            || ! hash_equals($expectedState, $returnedState)
        ) {
            return redirect()
                ->route('workspace.settings.google-drive.index')
                ->with('error', 'OAuth State ไม่ถูกต้องหรือหมดอายุ กรุณาเริ่มเชื่อมต่อใหม่');
        }

        if (filled($request->query('error'))) {
            return redirect()
                ->route('workspace.settings.google-drive.index')
                ->with('error', 'คุณยกเลิกการอนุญาตหรือ Google ไม่สามารถดำเนินการเชื่อมต่อได้');
        }

        $code = $request->query('code');

        if (! is_string($code) || $code === '') {
            return redirect()
                ->route('workspace.settings.google-drive.index')
                ->with('error', 'ไม่พบ Authorization Code จาก Google');
        }

        try {
            $client = $clientFactory->make();

            $token = $client->fetchAccessTokenWithAuthCode($code);

            if (
                ! is_array($token)
                || isset($token['error'])
                || ! isset($token['access_token'])
            ) {
                throw new RuntimeException('Google OAuth token exchange failed.');
            }

            $idToken = $token['id_token'] ?? null;

            if (! is_string($idToken) || $idToken === '') {
                throw new RuntimeException('Google ID Token is missing.');
            }

            $claims = $client->verifyIdToken($idToken);

            if (! is_array($claims)) {
                throw new RuntimeException('Google ID Token verification failed.');
            }

            $googleAccountId = trim((string) ($claims['sub'] ?? ''));
            $accountEmail = strtolower(
                trim((string) ($claims['email'] ?? ''))
            );

            $emailVerified = filter_var(
                $claims['email_verified'] ?? false,
                FILTER_VALIDATE_BOOLEAN,
            );

            if (
                $googleAccountId === ''
                || ! filter_var($accountEmail, FILTER_VALIDATE_EMAIL)
                || ! $emailVerified
            ) {
                throw new RuntimeException('Google account identity is invalid or unverified.');
            }

            $existingConnection = GoogleDriveConnection::query()
                ->where(
                    'connection_key',
                    GoogleDriveConnection::CONNECTION_KEY_PRIMARY,
                )
                ->first();

            $receivedRefreshToken = $token['refresh_token'] ?? null;

            if (
                is_string($receivedRefreshToken)
                && trim($receivedRefreshToken) !== ''
            ) {
                $refreshToken = $receivedRefreshToken;
            } elseif (
                $existingConnection
                && $existingConnection->google_account_id === $googleAccountId
                && filled($existingConnection->refresh_token)
            ) {
                // Google may omit a new refresh token for an already authorized account.
                $refreshToken = $existingConnection->refresh_token;
            } else {
                throw new RuntimeException('Google did not provide a refresh token for this account.');
            }

            $scopeString = $token['scope'] ?? null;

            $scopes = is_string($scopeString) && trim($scopeString) !== ''
                ? preg_split('/\s+/', trim($scopeString))
                : $client->getScopes();

            $scopes = array_values(array_filter(
                $scopes,
                static fn (mixed $scope): bool => is_string($scope) && $scope !== '',
            ));

            DB::transaction(function () use (
                $googleAccountId,
                $accountEmail,
                $refreshToken,
                $scopes,
                $request,
            ): void {
                $connection = GoogleDriveConnection::query()->firstOrNew([
                    'connection_key' => GoogleDriveConnection::CONNECTION_KEY_PRIMARY,
                ]);

                $accountChanged = $connection->exists
                    && $connection->google_account_id !== $googleAccountId;

                if ($accountChanged) {
                    // A folder selected from the previous account must not be reused.
                    $connection->selected_folder_id = null;
                    $connection->selected_folder_name = null;
                }

                $connection->google_account_id = $googleAccountId;
                $connection->account_email = $accountEmail;
                $connection->refresh_token = $refreshToken;
                $connection->scopes = $scopes;
                $connection->connected_by = $request->user()->getAuthIdentifier();
                $connection->connected_at = now();
                $connection->last_verified_at = now();

                $connection->save();
            });

            return redirect()
                ->route('workspace.settings.google-drive.index')
                ->with('status', "เชื่อมต่อ Google Drive บัญชี {$accountEmail} สำเร็จ");
        } catch (Throwable $exception) {
            Log::warning('Google Drive OAuth callback failed.', [
                'exception_class' => $exception::class,
            ]);

            return redirect()
                ->route('workspace.settings.google-drive.index')
                ->with('error', 'ไม่สามารถยืนยันบัญชีหรือบันทึกการเชื่อมต่อ Google Drive ได้ กรุณาลองใหม่อีกครั้ง');
        }
    }

    /**
     * Remove the central Google Drive connection.
     */
    public function disconnect(
        GoogleDriveClientFactory $clientFactory,
    ): RedirectResponse {
        $connection = GoogleDriveConnection::query()
            ->where(
                'connection_key',
                GoogleDriveConnection::CONNECTION_KEY_PRIMARY,
            )
            ->first();

        if (! $connection) {
            return redirect()
                ->route('workspace.settings.google-drive.index')
                ->with('status', 'ไม่มีบัญชี Google Drive ที่เชื่อมต่ออยู่');
        }

        $revoked = false;

        try {
            $client = $clientFactory->make();
            $revoked = $client->revokeToken($connection->refresh_token);
        } catch (Throwable $exception) {
            Log::warning('Google Drive token revocation could not be confirmed.', [
                'exception_class' => $exception::class,
            ]);
        }

        // Remove local credentials even if Google's revocation endpoint is unavailable.
        $connection->delete();

        $response = redirect()
            ->route('workspace.settings.google-drive.index')
            ->with('status', 'ลบข้อมูลการเชื่อมต่อ Google Drive ออกจากระบบแล้ว');

        if (! $revoked) {
            $response->with(
                'warning',
                'ระบบไม่สามารถยืนยันการเพิกถอนสิทธิ์กับ Google ได้ กรุณาตรวจสอบสิทธิ์แอปในบัญชี Google ด้วย',
            );
        }

        return $response;
    }

    /**
     * Return short-lived credentials required by Google Picker.
     */
    public function pickerToken(
        GoogleDriveService $driveService,
    ): JsonResponse {
        $developerKey = config('services.google_drive.picker_api_key');
        $appId = config('services.google_drive.project_number');

        if (
            ! is_string($developerKey) || trim($developerKey) === ''
            || ! is_string($appId) || trim($appId) === ''
        ) {
            return response()->json([
                'message' => 'Google Picker is not configured.',
            ], 503);
        }

        try {
            $accessToken = $driveService->getAccessTokenForPicker();

            return response()->json([
                'access_token' => $accessToken,
                'developer_key' => $developerKey,
                'app_id' => $appId,
            ])->header('Cache-Control', 'no-store, private');
        } catch (Throwable $exception) {
            Log::warning('Unable to prepare Google Picker credentials.', [
                'exception_class' => $exception::class,
            ]);

            return response()->json([
                'message' => 'ไม่สามารถเตรียมข้อมูลสำหรับ Google Picker ได้',
            ], 409);
        }
    }

    
    /**
     * Save a folder after verifying it through Google Drive API.
     */
    public function saveFolder(
        Request $request,
        GoogleDriveService $driveService,
    ): JsonResponse {
        $validated = $request->validate([
            'folder_id' => ['required', 'string', 'max:255'],
        ]);

        $connection = GoogleDriveConnection::query()
            ->where(
                'connection_key',
                GoogleDriveConnection::CONNECTION_KEY_PRIMARY,
            )
            ->first();

        if (! $connection) {
            return response()->json([
                'message' => 'ยังไม่มีบัญชี Google Drive ที่เชื่อมต่ออยู่',
            ], 409);
        }

        try {
            $folder = $driveService->getFolderMetadata(
                $validated['folder_id'],
            );

            $folderId = $folder->getId();
            $folderName = $folder->getName();

            if (! is_string($folderId) || $folderId === '') {
                throw new RuntimeException(
                    'Google Drive returned an invalid folder ID.'
                );
            }

            $connection->selected_folder_id = $folderId;
            $connection->selected_folder_name = is_string($folderName)
                ? $folderName
                : 'Unnamed folder';

            $connection->save();

            return response()->json([
                'message' => 'บันทึกโฟลเดอร์ Google Drive สำเร็จ',
                'folder' => [
                    'id' => $folderId,
                    'name' => $connection->selected_folder_name,
                ],
            ]);
        } catch (Throwable $exception) {
            Log::warning('Unable to save selected Google Drive folder.', [
                'exception_class' => $exception::class,
            ]);

            return response()->json([
                'message' => 'ไม่สามารถตรวจสอบหรือบันทึกโฟลเดอร์ได้ กรุณาเลือกโฟลเดอร์ใหม่',
            ], 422);
        }
    }

    /**
     * Test the central Google Drive connection.
     */
    public function test(
        GoogleDriveService $driveService,
    ): RedirectResponse {
        $connection = GoogleDriveConnection::query()
            ->where(
                'connection_key',
                GoogleDriveConnection::CONNECTION_KEY_PRIMARY,
            )
            ->first();

        if (! $connection) {
            return redirect()
                ->route('workspace.settings.google-drive.index')
                ->with('error', 'ยังไม่มีบัญชี Google Drive ที่เชื่อมต่ออยู่');
        }

        try {
            if (filled($connection->selected_folder_id)) {
                $folder = $driveService->getFolderMetadata(
                    $connection->selected_folder_id,
                );

                $message = sprintf(
                    'เชื่อมต่อ Google Drive สำเร็จ และอ่านโฟลเดอร์ "%s" ได้',
                    $folder->getName(),
                );
            } else {
                $driveService->getAccessTokenForPicker();

                $message = 'เชื่อมต่อ Google Drive สำเร็จ แต่ยังไม่ได้เลือกโฟลเดอร์ทดสอบ';
            }

            return redirect()
                ->route('workspace.settings.google-drive.index')
                ->with('status', $message);
        } catch (Throwable $exception) {
            Log::warning('Google Drive connection test failed.', [
                'exception_class' => $exception::class,
            ]);

            return redirect()
                ->route('workspace.settings.google-drive.index')
                ->with('error', 'ทดสอบการเชื่อมต่อ Google Drive ไม่สำเร็จ กรุณาตรวจสอบสิทธิ์และการเชื่อมต่อ');
        }
    }
}
