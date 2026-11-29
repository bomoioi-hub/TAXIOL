<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function bookings(Request $request): StreamedResponse
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $from = Carbon::parse($data['from'] ?? now()->subDays(30)->toDateString())->startOfDay();
        $to = Carbon::parse($data['to'] ?? now()->toDateString())->endOfDay();

        return response()->streamDownload(function () use ($from, $to) {
            $out = fopen('php://output', 'w');

            // BOM supaya Excel membaca huruf Indonesia dengan benar.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Kode', 'Tanggal', 'Status', 'Kategori', 'Tarif (Rp)', 'Sumber tarif']);

            Booking::with('category')
                ->whereBetween('created_at', [$from, $to])
                ->orderBy('id')
                ->chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $booking) {
                        fputcsv($out, [
                            $booking->booking_code,
                            $booking->created_at->format('d/m/Y H:i'),
                            $booking->status->label(),
                            $booking->category?->name,
                            $booking->final_fare ?? $booking->estimated_fare,
                            $booking->fare_source,
                        ]);
                    }
                });

            fclose($out);
        }, 'pesanan-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
