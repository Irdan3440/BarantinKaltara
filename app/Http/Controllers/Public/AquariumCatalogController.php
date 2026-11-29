<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\MonitoringLog;
use App\Models\Species;
use App\Models\SpeciesImage;
use App\Models\Tank;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class AquariumCatalogController extends Controller
{
    /**
     * Beranda Katalog Interaktif (Public Showcase — tanpa login).
     * Mendukung pencarian real-time & filter cepat melalui AJAX maupun request normal.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = Species::query()
            ->with(['tank', 'primaryImage', 'latestLog'])
            ->when($request->filled('search'), function ($q) use ($request): void {
                $search = trim((string) $request->string('search'));
                $q->where(function ($sub) use ($search): void {
                    $sub->where('local_name', 'like', "%{$search}%")
                        ->orWhere('scientific_name', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('water_type'), function ($q) use ($request): void {
                $q->byWaterType((string) $request->string('water_type'));
            })
            ->when($request->filled('conservation_status'), function ($q) use ($request): void {
                $q->where('conservation_status', (string) $request->string('conservation_status'));
            })
            ->when($request->filled('tank_id'), function ($q) use ($request): void {
                $q->where('tank_id', $request->integer('tank_id'));
            })
            ->orderBy('local_name');

        $species = $query->paginate(12)->withQueryString();

        if ($request->ajax()) {
            return response()->json([
                'html'  => view('public.partials.species-grid', compact('species'))->render(),
                'total' => $species->total(),
            ]);
        }

        $tanks = Tank::active()->orderBy('tank_code')->get();

        return view('public.catalog.index', compact('species', 'tanks'));
    }

    /**
     * Halaman Detail Spesies (Target Scan QR `/spesies/{slug}`).
     * Menggunakan Cache::remember dengan array murni agar aman dari PHP Object Injection
     * dan tetap sangat cepat (< 2 detik) saat dipindai banyak pengunjung.
     */
    public function show(string $slug): View
    {
        $species = Cache::remember(
            "species.{$slug}",
            now()->addMinutes(30),
            function () use ($slug): ?array {
                $model = Species::query()
                    ->with(['tank', 'images', 'latestLog.user'])
                    ->where('slug', $slug)
                    ->first();

                if ($model === null) {
                    return null;
                }

                $disk = \Illuminate\Support\Facades\Storage::disk('public');
                $validImages = $model->images
                    ->filter(fn ($img): bool => $disk->exists($img->image_path))
                    ->values()
                    ->map(fn ($img): array => [
                        'image_url'  => $img->image_url,
                        'is_primary' => (bool) $img->is_primary,
                    ])
                    ->all();

                $latest = $model->latestLog;

                return [
                    'slug'                      => $model->slug,
                    'local_name'                => $model->local_name,
                    'scientific_name'           => $model->scientific_name,
                    'conservation_status'       => $model->conservation_status,
                    'conservation_status_label' => $model->conservation_status_label,
                    'quarantine_status'         => $model->quarantine_status,
                    'quarantine_status_label'   => $model->quarantine_status_label,
                    'specimen_count'            => $model->specimen_count,
                    'quarantine_days'           => $model->quarantine_days,
                    'description'               => $model->description,
                    'biosecurity_notes'         => $model->biosecurity_notes,
                    'taxonomy'                  => $model->taxonomy ?? [],
                    'ideal_water_params'        => $model->ideal_water_params ?? [],
                    'tank'                      => $model->tank ? [
                        'tank_code'        => $model->tank->tank_code,
                        'water_type_label' => $model->tank->water_type_label,
                        'location'         => $model->tank->location,
                    ] : null,
                    'images'                    => $validImages,
                    'latest_log'                => $latest ? [
                        'temperature'          => $latest->temperature,
                        'ph_level'             => $latest->ph_level,
                        'condition_label'      => $latest->condition_label,
                        'notes'                => $latest->notes,
                        'checked_at_formatted' => $latest->checked_at->translatedFormat('d M Y, H:i'),
                        'user_name'            => $latest->user?->name ?? '-',
                    ] : null,
                ];
            }
        );

        abort_if($species === null, 404);

        return view('public.species.show', compact('species'));
    }
}
