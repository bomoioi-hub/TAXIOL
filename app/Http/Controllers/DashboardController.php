<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        $user = $request->user();

        $target = match (true) {
            $user->hasRole('super_admin', 'admin_operator') => 'admin.dashboard',
            $user->hasRole('driver') => 'driver.dashboard',
            default => 'passenger.dashboard',
        };

        return redirect()->route($target);
    }
}
