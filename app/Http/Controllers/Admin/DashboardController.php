<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Driver;
use App\Models\PricingRule;
use App\Models\User;
use App\Models\VehicleCategory;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'operations' => [
                'active_bookings' => Booking::whereNotIn('status', ['completed', 'cancelled'])->count(),
                'completed_today' => Booking::where('status', 'completed')
                    ->where('completed_at', '>=', now()->startOfDay())
                    ->count(),
                'drivers_online' => Driver::where('verification_status', 'approved')->where('is_online', true)->count(),
                'drivers_pending' => Driver::where('verification_status', 'pending_review')->count(),
                'open_complaints' => Complaint::whereIn('status', Complaint::OPEN_STATUSES)->count(),
            ],
            'metrics' => [
                'users' => User::count(),
                'passengers' => User::whereHas('role', fn ($q) => $q->where('name', 'passenger'))->count(),
                'admins' => User::whereHas('role', fn ($q) => $q->whereIn('name', ['super_admin', 'admin_operator']))->count(),
                'categories' => VehicleCategory::where('is_active', true)->count(),
                'categories_without_fare' => VehicleCategory::where('is_active', true)->whereNull('base_fare')->count(),
                'pricing_rules' => PricingRule::active()->count(),
            ],
            'recentLogs' => AuditLog::with('user')->latest('id')->limit(8)->get(),
        ]);
    }
}
