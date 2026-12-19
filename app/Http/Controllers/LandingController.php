<?php

namespace App\Http\Controllers;

use App\Models\Promotion;
use App\Models\Testimonial;
use App\Models\VehicleCategory;
use App\Services\PlatformStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(PlatformStats $stats): View
    {
        return view('landing.index', [
            'announcements' => Promotion::announced()->get(),
            'categories' => VehicleCategory::active()->get(),
            'testimonials' => Testimonial::published()->limit(6)->get(),
            'stats' => $stats->all(),
        ]);
    }

    public function search(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in(['now', 'schedule', 'daily'])],
            'pickup_address' => ['required', 'string', 'max:255'],
            'destination_address' => ['required', 'string', 'max:255', 'different:pickup_address'],
            'category_id' => ['required', Rule::exists('vehicle_categories', 'id')->where('is_active', true)],
            'scheduled_at' => ['nullable', 'required_if:mode,schedule,daily', 'date', 'after:now'],
            'rental_days' => ['nullable', 'required_if:mode,daily', 'integer', 'between:1,30'],
        ], [
            'destination_address.different' => 'Lokasi tujuan harus berbeda dari lokasi penjemputan.',
            'scheduled_at.required_if' => 'Pilih tanggal dan jam penjemputan.',
            'scheduled_at.after' => 'Waktu penjemputan harus setelah sekarang.',
            'rental_days.required_if' => 'Tentukan durasi sewa harian.',
            'category_id.exists' => 'Kategori kendaraan yang dipilih tidak tersedia.',
        ]);

        // Field yang tidak dipakai mode terpilih tidak ikut disimpan ke draft.
        if ($data['mode'] === 'now') {
            unset($data['scheduled_at'], $data['rental_days']);
        } elseif ($data['mode'] === 'schedule') {
            unset($data['rental_days']);
        }

        session(['booking_draft' => $data + ['saved_at' => now()->toIso8601String()]]);

        if (! Auth::check()) {
            // Setelah masuk, pengguna langsung dibawa ke halaman konfirmasi tarif.
            session()->put('url.intended', route('booking.confirm'));

            return redirect()
                ->route('login')
                ->with('status', 'Masuk atau daftar untuk melanjutkan pemesanan. Data pesanan Anda tersimpan sementara.');
        }

        if (! Auth::user()->hasRole('passenger')) {
            return redirect()
                ->route('dashboard')
                ->with('status', 'Pemesanan hanya dapat dilakukan dari akun penumpang.');
        }

        return redirect()->route('booking.confirm');
    }
}
