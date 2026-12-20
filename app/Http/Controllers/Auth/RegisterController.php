<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:/^(\+62|0)8[1-9][0-9]{7,11}$/', 'unique:users,phone'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [
            'phone.regex' => 'Gunakan nomor telepon seluler Indonesia, misalnya 081234567890.',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => $data['password'],
            'role_id' => Role::where('name', 'passenger')->firstOrFail()->id,
            'is_active' => true,
        ]);

        Auth::login($user);

        // Akun sudah tersimpan. Gagal mengirim email verifikasi (mis. SMTP bermasalah)
        // tidak boleh berubah menjadi halaman error; pengguna bisa meminta kirim ulang.
        try {
            event(new Registered($user));
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('verification.notice')
                ->with('status', 'Akun dibuat, tetapi email verifikasi belum terkirim. Coba kirim ulang beberapa saat lagi.');
        }

        return redirect()->route('verification.notice');
    }
}
