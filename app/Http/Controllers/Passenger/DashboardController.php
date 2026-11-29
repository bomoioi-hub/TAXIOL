<?php

namespace App\Http\Controllers\Passenger;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $base = Booking::with('category')->where('passenger_id', $request->user()->id);

        return view('passenger.dashboard', [
            'active' => (clone $base)
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->latest('id')
                ->first(),
            'recent' => (clone $base)->latest('id')->limit(5)->get(),
        ]);
    }
}
