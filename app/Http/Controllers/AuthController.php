<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if ($user && !$user->is_active) {
            return back()->withErrors([
                'email' => 'Akun Anda telah dinonaktifkan oleh Founder. Silakan hubungi Founder untuk mengaktifkan kembali akun Anda.',
            ]);
        }

        $credentials['is_active'] = true;

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            ActivityLogger::log('AUTH_LOGIN', 'Pengguna ' . auth()->user()->name . ' berhasil login ke dalam sistem.');
            return redirect()->intended('/dashboard');
        }

        return back()->withErrors([
            'email' => 'Kredensial yang dimasukkan tidak cocok dengan data kami.',
        ]);
    }

    public function switchRole(Request $request, string $role)
    {
        if (!app()->environment(['local', 'testing'])) {
            abort(403, 'Fitur beralih peran hanya tersedia pada mode pengembangan.');
        }

        $currentUser = Auth::user();
        $impersonatorFounderId = $request->session()->get('impersonator_founder_id');
        $isAuthorizedImpersonator = $impersonatorFounderId
            && User::where('id', $impersonatorFounderId)->where('role', 'founder')->where('is_active', true)->exists();

        if (!$currentUser || (!$currentUser->isFounder() && !$isAuthorizedImpersonator)) {
            abort(403, 'Akses ditolak. Hanya Founder yang berhak menggunakan fitur beralih peran.');
        }

        $founderIdToPreserve = $currentUser->isFounder() ? $currentUser->id : $impersonatorFounderId;

        $user = User::where('role', $role)->where('is_active', true)->first();
        if ($user) {
            Auth::login($user);
            $request->session()->regenerate();
            if ($user->isFounder()) {
                $request->session()->forget('impersonator_founder_id');
            } else {
                $request->session()->put('impersonator_founder_id', $founderIdToPreserve);
            }
            ActivityLogger::log('AUTH_SWITCH_ROLE', 'Beralih peran menjadi: ' . strtoupper($role));
            return redirect()->route('dashboard')->with('success', 'Berhasil beralih peran sebagai: ' . strtoupper($role));
        }

        return redirect()->back()->with('error', 'User aktif dengan peran tersebut tidak ditemukan.');
    }

    public function logout(Request $request)
    {
        $userName = auth()->user()->name ?? 'Pengguna';
        ActivityLogger::log('AUTH_LOGOUT', "Pengguna {$userName} berhasil logout dari sistem.");

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
