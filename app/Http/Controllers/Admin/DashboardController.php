<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Platform\Tenant;
use App\Models\Tenant\SyncJob;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin Dashboard Controller
 *
 * Main dashboard for the Metronic admin panel.
 */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $stats = [
            'total_tenants' => Tenant::count(),
            'active_tenants' => Tenant::where('status', Tenant::STATUS_ACTIVE)->count(),
            'recent_sync_jobs' => SyncJob::orderByDesc('created_at')->limit(10)->get(),
            'sync_jobs_today' => SyncJob::whereDate('created_at', today())->count(),
        ];

        return view('admin.dashboard', compact('stats'));
    }

    public function settings(Request $request): View
    {
        return view('admin.settings');
    }
}
