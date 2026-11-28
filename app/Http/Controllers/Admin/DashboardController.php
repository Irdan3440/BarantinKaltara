<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MonitoringLog;
use App\Models\Species;
use App\Models\Tank;
use App\Services\SpeciesService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(SpeciesService $speciesService): View
    {
        $stats = [
            'total_species'   => Species::count(),
            'total_specimens' => (int) Species::sum('specimen_count'),
            'in_observation'  => Species::whereIn('quarantine_status', ['observasi', 'karantina_ketat'])->count(),
            'active_tanks'    => Tank::active()->count(),
        ];

        $alerts = $speciesService->getQuarantineAlerts();

        $recentLogs = MonitoringLog::query()
            ->with(['species.tank', 'user'])
            ->latest('checked_at')
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact('stats', 'alerts', 'recentLogs'));
    }
}
