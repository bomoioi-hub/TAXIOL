<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $action = (string) $request->input('action');

        $logs = AuditLog::with('user')
            ->when($action !== '', fn ($q) => $q->where('action', 'like', $action.'%'))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.audit.index', ['logs' => $logs]);
    }
}
