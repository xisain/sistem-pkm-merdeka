<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Requests\Api\V1\Auth\StoreFcmTokenRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use App\Models\UserFcmToken;
use App\Services\Audit\ActivityAuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private readonly ActivityAuditService $activityAuditService,
    ) {}

    /**
     * Authenticate a mobile user with username & password and issue a Sanctum Bearer token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $username = trim((string) $validated['username']);
        $password = (string) $validated['password'];
        $deviceName = filled($validated['device_name'] ?? null)
            ? trim((string) $validated['device_name'])
            : 'flutter-mobile';

        $user = User::query()
            ->with([
                'role:id,nama,slug',
                'pegawai:id,user_id,jabatan_id,unit_id,nama,nip,shift_tim',
                'pegawai.jabatan:id,nama_jabatan',
                'pegawai.unit:id,nama_unit',
            ])
            ->where('username', $username)
            ->first();

        if ($user === null || ! Hash::check($password, (string) $user->password)) {
            $this->activityAuditService->record(
                modul: ModulAuditAktivitas::Auth,
                aksi: AksiAuditAktivitas::LoginGagal,
                actor: null,
                deskripsi: "Percobaan login API gagal untuk username \"{$username}\".",
                subjectLabel: $username,
                metadata: ['username' => $username, 'channel' => 'api', 'device_name' => $deviceName],
                request: $request,
            );

            throw ValidationException::withMessages([
                'username' => __('auth.failed'),
            ]);
        }

        $token = $user->createToken($deviceName)->plainTextToken;

        $this->activityAuditService->record(
            modul: ModulAuditAktivitas::Auth,
            aksi: AksiAuditAktivitas::Login,
            actor: $user,
            deskripsi: "{$user->name} berhasil login ke sistem melalui API ({$deviceName}).",
            subject: $user,
            subjectLabel: $user->username ?? $user->name,
            metadata: ['channel' => 'api', 'device_name' => $deviceName],
            request: $request,
        );

        return response()->json([
            'message' => 'Login berhasil.',
            'data' => [
                'token_type' => 'Bearer',
                'token' => $token,
                'user' => new UserResource($user),
            ],
        ]);
    }

    /**
     * Return the authenticated user's profile, role, and employee details.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->loadMissing([
            'role:id,nama,slug',
            'pegawai:id,user_id,jabatan_id,unit_id,nama,nip,shift_tim',
            'pegawai.jabatan:id,nama_jabatan',
            'pegawai.unit:id,nama_unit',
        ]);

        return response()->json([
            'data' => new UserResource($user),
        ]);
    }

    /**
     * Store or refresh the authenticated user's device FCM token for push notifications.
     */
    public function storeFcmToken(StoreFcmTokenRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $currentAccessToken = $user->currentAccessToken();
        $accessTokenId = is_object($currentAccessToken) && isset($currentAccessToken->id)
            ? (int) $currentAccessToken->id
            : null;

        UserFcmToken::query()->updateOrCreate(
            ['token' => $validated['fcm_token']],
            [
                'user_id' => $user->id,
                'personal_access_token_id' => $accessTokenId,
                'platform' => $validated['platform'] ?? 'android',
                'last_used_at' => now(),
            ],
        );

        return response()->json([
            'message' => 'FCM token berhasil disimpan.',
        ]);
    }

    /**
     * Revoke only the current Bearer access token and clean up its linked FCM token.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user !== null) {
            $currentAccessToken = $user->currentAccessToken();
            $accessTokenId = is_object($currentAccessToken) && isset($currentAccessToken->id)
                ? (int) $currentAccessToken->id
                : null;

            $fcmTokenInput = trim((string) $request->input('fcm_token', ''));

            if ($accessTokenId !== null) {
                $user->fcmTokens()
                    ->where('personal_access_token_id', $accessTokenId)
                    ->delete();
            }

            if ($fcmTokenInput !== '') {
                $user->fcmTokens()
                    ->where('token', $fcmTokenInput)
                    ->delete();
            }

            $this->activityAuditService->record(
                modul: ModulAuditAktivitas::Auth,
                aksi: AksiAuditAktivitas::Logout,
                actor: $user,
                deskripsi: "{$user->name} keluar (logout) dari API.",
                subject: $user,
                subjectLabel: $user->username ?? $user->name,
                metadata: ['channel' => 'api', 'scope' => 'current'],
                request: $request,
            );

            $currentAccessToken?->delete();
        }

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }

    /**
     * Revoke all Bearer access tokens and remove all FCM tokens issued to the authenticated user.
     */
    public function logoutAll(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user !== null) {
            $user->fcmTokens()->delete();

            $this->activityAuditService->record(
                modul: ModulAuditAktivitas::Auth,
                aksi: AksiAuditAktivitas::Logout,
                actor: $user,
                deskripsi: "{$user->name} keluar dari seluruh perangkat API.",
                subject: $user,
                subjectLabel: $user->username ?? $user->name,
                metadata: ['channel' => 'api', 'scope' => 'all'],
                request: $request,
            );

            $user->tokens()->delete();
        }

        return response()->json([
            'message' => 'Berhasil logout dari seluruh perangkat.',
        ]);
    }
}
