<?php

namespace App\Http\Controllers\Otp;

use App\Http\Controllers\Controller;
use App\Services\Otp\PhoneOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PhoneVerificationController extends Controller
{
    public function __construct(private readonly PhoneOtpService $otp) {}

    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()->phone_verified_at) {
            return redirect()->route('dashboard')->with('status', 'Nomor WhatsApp Anda sudah terverifikasi.');
        }

        return view('otp.phone', ['user' => $request->user()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
        ]);

        try {
            $this->otp->request($request->user(), $data['phone']);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('otp.code')
            ->with('status', 'Kode verifikasi sudah dikirim ke WhatsApp Anda.');
    }

    public function codeForm(Request $request): View|RedirectResponse
    {
        if ($request->user()->phone_verified_at) {
            return redirect()->route('dashboard');
        }

        return view('otp.code');
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        try {
            $this->otp->verify($request->user(), $data['code']);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('dashboard')->with('status', 'Nomor WhatsApp berhasil diverifikasi.');
    }
}
