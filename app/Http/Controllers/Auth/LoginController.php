<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Http\Controllers\Controller;
use App\Services\Audit\ActivityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function __construct(private readonly ActivityAuditService $activityAuditService) {}

    public function loginPage(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            $this->activityAuditService->record(
                modul: ModulAuditAktivitas::Auth,
                aksi: AksiAuditAktivitas::LoginGagal,
                actor: null,
                deskripsi: "Percobaan login gagal untuk username \"{$credentials['username']}\".",
                subjectLabel: $credentials['username'],
                metadata: ['username' => $credentials['username']],
                request: $request,
            );

            throw ValidationException::withMessages([
                'username' => __('auth.failed'),
            ]);
        }

        $request->session()->regenerate();

        $user = $request->user()->loadMissing('role');

        $this->activityAuditService->record(
            modul: ModulAuditAktivitas::Auth,
            aksi: AksiAuditAktivitas::Login,
            actor: $user,
            deskripsi: "{$user->name} berhasil login ke sistem.",
            subject: $user,
            subjectLabel: $user->username ?? $user->name,
            request: $request,
        );

        return redirect()->intended($user->homeUrl());
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            $this->activityAuditService->record(
                modul: ModulAuditAktivitas::Auth,
                aksi: AksiAuditAktivitas::Logout,
                actor: $user,
                deskripsi: "{$user->name} keluar (logout) dari sistem.",
                subject: $user,
                subjectLabel: $user->username ?? $user->name,
                request: $request,
            );
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function destroy(Request $request): RedirectResponse
    {
        return $this->logout($request);
    }
}
