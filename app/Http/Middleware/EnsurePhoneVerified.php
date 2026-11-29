<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePhoneVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->phone_verified_at) {
            return redirect()->route('otp.create')
                ->with('status', 'Verifikasi nomor WhatsApp Anda terlebih dahulu.');
        }

        return $next($request);
    }
}
