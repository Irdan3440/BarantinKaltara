<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Species;
use App\Models\Tank;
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
     * Menggunakan Cache::remember agar waktu muat < 2 detik saat dipindai banyak pengunjung.
     */
    public function show(string $slug): View
    {
        $species = Cache::remember(
            "species.{$slug}",
            now()->addMinutes(30),
            fn (): ?Species => Species::query()
                ->with(['tank', 'images', 'primaryImage', 'latestLog.user'])
                ->where('slug', $slug)
                ->first()
        );

        abort_if($species === null, 404);

        return view('public.species.show', compact('species'));
    }
}
