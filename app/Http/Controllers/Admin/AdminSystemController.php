<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CourierStatus;
use App\Http\Controllers\Controller;
use App\Models\Shipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminSystemController extends Controller
{
    public function index(): View
    {
        $pendingJobsCount = DB::table('jobs')->count();
        $failedJobsCount = DB::table('failed_jobs')->count();
        $failedJobs = DB::table('failed_jobs')
            ->orderByDesc('failed_at')
            ->limit(20)
            ->get(['id', 'uuid', 'queue', 'exception', 'failed_at']);

        $totalShipments = Shipment::withoutGlobalScopes()->count();
        $inTransitShipments = Shipment::withoutGlobalScopes()
            ->where('delivery_status', CourierStatus::InTransit->value)
            ->count();

        $shipmentsByCourier = Shipment::withoutGlobalScopes()
            ->select('courier_name', 'delivery_status', DB::raw('COUNT(*) as total'))
            ->groupBy('courier_name', 'delivery_status')
            ->orderBy('courier_name')
            ->get();

        return view('admin.system.index', [
            'pendingJobsCount' => $pendingJobsCount,
            'failedJobsCount' => $failedJobsCount,
            'failedJobs' => $failedJobs,
            'totalShipments' => $totalShipments,
            'inTransitShipments' => $inTransitShipments,
            'shipmentsByCourier' => $shipmentsByCourier,
        ]);
    }

    public function syncShipments(): RedirectResponse
    {
        Artisan::call('shipments:sync');

        return redirect()
            ->route('admin.system.index')
            ->with('active_tab', 'sync')
            ->with('toast', trim(Artisan::output()) ?: __('Shipment sync dispatched.'));
    }

    public function retryFailed(): RedirectResponse
    {
        Artisan::call('queue:retry', ['id' => ['all']]);

        return redirect()
            ->route('admin.system.index')
            ->with('active_tab', 'queue')
            ->with('toast', __('All failed jobs queued for retry.'));
    }
}
