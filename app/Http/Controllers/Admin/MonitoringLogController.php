<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMonitoringLogRequest;
use App\Models\MonitoringLog;
use App\Models\Species;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class MonitoringLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = MonitoringLog::query()
            ->with(['species.tank', 'user'])
            ->when($request->filled('species_id'), function ($q) use ($request): void {
                $q->where('species_id', $request->integer('species_id'));
            })
            ->when($request->filled('condition'), function ($q) use ($request): void {
                $q->where('condition', (string) $request->string('condition'));
            })
            ->when($request->filled('date'), function ($q) use ($request): void {
                $q->whereDate('checked_at', (string) $request->string('date'));
            })
            ->latest('checked_at')
            ->paginate(20)
            ->withQueryString();

        $speciesList = Species::with('tank')->orderBy('local_name')->get();

        return view('admin.monitoring.index', compact('logs', 'speciesList'));
    }

    public function create(Request $request): View
    {
        $speciesList = Species::with('tank')->orderBy('local_name')->get();
        $selectedSpeciesId = $request->integer('species_id') ?: null;

        return view('admin.monitoring.create', compact('speciesList', 'selectedSpeciesId'));
    }

    public function store(StoreMonitoringLogRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $log = MonitoringLog::create([
            'species_id'  => $validated['species_id'],
            'user_id'     => Auth::id(),
            'temperature' => $validated['temperature'],
            'ph_level'    => $validated['ph_level'],
            'condition'   => $validated['condition'],
            'notes'       => $validated['notes'] ?? null,
            'checked_at'  => $validated['checked_at'] ?? now(),
        ]);

        // Segarkan cache halaman publik agar parameter air terbaru langsung tampil saat scan QR
        $species = Species::find($log->species_id);
        if ($species) {
            Cache::forget("species.{$species->slug}");
        }

        return redirect()
            ->route('admin.monitoring.index')
            ->with('success', 'Log pemantauan harian berhasil dicatat.');
    }

    public function destroy(MonitoringLog $monitoring): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || (! $user->isSuperAdmin() && $monitoring->user_id !== $user->id)) {
            abort(403, 'Anda hanya dapat menghapus log yang Anda buat sendiri.');
        }

        $species = $monitoring->species;
        $monitoring->delete();

        if ($species) {
            Cache::forget("species.{$species->slug}");
        }

        return redirect()
            ->route('admin.monitoring.index')
            ->with('success', 'Log pemantauan berhasil dihapus.');
    }
}
