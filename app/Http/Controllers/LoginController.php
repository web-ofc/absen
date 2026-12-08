<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class LoginController extends Controller
{
    
    public function showLoginForm()
    {
        return view('auth.index');
    }

    public function login(Request $request)
    {
        // Validasi input
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $credentials = $request->only('email', 'password');

        // ✅ TAMBAHKAN: Cek credentials + is_active harus true (1)
        if (Auth::attempt(array_merge($credentials, ['is_active' => true]))) {
            $request->session()->regenerate();

            $user = Auth::user();
            
            // Redirect berdasarkan role
            if ($user->role === 'admin') {
                return redirect()->route('dashboard.admin');
            } elseif ($user->role === 'user') {
                return redirect()->route('dashboard.user');
            } elseif ($user->role === 'calon_karyawan') {
                return redirect()->route('manage-calonkaryawan.index');
            }
        }

        // ✅ OPSIONAL: Cek apakah user ada tapi tidak aktif
        $user = \App\Models\User::where('email', $request->email)->first();
        
        if ($user && !$user->is_active) {
            return back()->with('loginError', 'Akun Anda tidak aktif. Silakan hubungi admin.')
                        ->withInput($request->except('password'));
        }

        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ])->withInput($request->except('password'));
    }

    public function refreshCsrfToken()
{
    return response()->json([
        'token' => csrf_token(),
        'message' => 'Token refreshed successfully'
    ]);
}
     public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
