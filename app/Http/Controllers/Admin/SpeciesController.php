<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSpeciesRequest;
use App\Http\Requests\Admin\UpdateSpeciesRequest;
use App\Models\Species;
use App\Models\Tank;
use App\Services\QrCodeService;
use App\Services\SpeciesService;
use App\Services\TaxonomyAgentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\View\View;

class SpeciesController extends Controller
{
    public function __construct(
        private readonly SpeciesService $speciesService
    ) {}

    public function index(Request $request): View
    {
        $species = Species::query()
            ->with(['tank', 'primaryImage', 'latestLog', 'updatedByUser'])
            ->when($request->filled('search'), function ($q) use ($request): void {
                $search = trim((string) $request->string('search'));
                $q->where(function ($sub) use ($search): void {
                    $sub->where('local_name', 'like', "%{$search}%")
                        ->orWhere('scientific_name', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('quarantine_status'), function ($q) use ($request): void {
                $q->byQuarantineStatus((string) $request->string('quarantine_status'));
            })
            ->when($request->filled('tank_id'), function ($q) use ($request): void {
                $q->where('tank_id', $request->integer('tank_id'));
            })
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        $tanks = Tank::active()->orderBy('tank_code')->get();

        return view('admin.species.index', compact('species', 'tanks'));
    }

    public function create(): View
    {
        $tanks = Tank::active()->orderBy('tank_code')->get();

        return view('admin.species.create', compact('tanks'));
    }

    public function store(StoreSpeciesRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $species = $this->speciesService->createSpecies(
            $validated,
            $request->file('images', []),
            (int) ($validated['primary_index'] ?? 0)
        );

        return redirect()
            ->route('admin.species.edit', $species)
            ->with('success', "Spesies {$species->local_name} berhasil ditambahkan dan QR Code telah dibuat.");
    }

    public function edit(Species $species): View
    {
        $species->load(['tank', 'images', 'updatedByUser', 'latestLog']);
        $tanks = Tank::active()->orderBy('tank_code')->get();

        return view('admin.species.edit', compact('species', 'tanks'));
    }

    public function update(UpdateSpeciesRequest $request, Species $species): RedirectResponse
    {
        $validated = $request->validated();

        $this->speciesService->updateSpecies(
            $species,
            $validated,
            $request->file('images', []),
            $validated['delete_images'] ?? [],
            isset($validated['primary_image_id']) ? (int) $validated['primary_image_id'] : null
        );

        return redirect()
            ->route('admin.species.edit', $species->fresh())
            ->with('success', "Data spesies {$species->local_name} berhasil diperbarui.");
    }

    public function destroy(Species $species): RedirectResponse
    {
        $name = $species->local_name;
        $this->speciesService->deleteSpecies($species);

        return redirect()
            ->route('admin.species.index')
            ->with('success', "Spesies {$name} berhasil diarsipkan.");
    }

    /**
     * Endpoint AJAX untuk tombol "AI Auto-Fill Taksonomi".
     */
    public function autoFillTaxonomy(Request $request, TaxonomyAgentService $agent): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'min:2', 'max:255'],
        ], [
            'query.required' => 'Masukkan nama ilmiah atau nama lokal terlebih dahulu.',
        ]);

        $result = $agent->suggestByQuery($validated['query']);

        return response()->json([
            'status' => 'ok',
            'data'   => $result,
        ]);
    }

    /**
     * Mengunduh stiker QR Code format SVG siap cetak untuk spesies terkait.
     */
    public function downloadQr(Species $species, QrCodeService $qrCodeService): Response
    {
        $svg = $qrCodeService->getSvgContent($species);
        $filename = "qr-{$species->slug}.svg";

        return response($svg, 200, [
            'Content-Type'        => 'image/svg+xml',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Menampilkan halaman cetak massal stiker QR Code (Label Kaca Akuarium) siap tempel.
     */
    public function printQrSheet(Request $request, QrCodeService $qrCodeService): View
    {
        $speciesList = Species::query()
            ->with('tank')
            ->when($request->filled('ids'), function ($q) use ($request): void {
                $ids = array_filter((array) $request->input('ids'), 'is_numeric');
                if (! empty($ids)) {
                    $q->whereIn('id', $ids);
                }
            })
            ->when($request->filled('tank_id'), function ($q) use ($request): void {
                $q->where('tank_id', $request->integer('tank_id'));
            })
            ->orderBy('tank_id')
            ->orderBy('local_name')
            ->get()
            ->map(function (Species $species) use ($qrCodeService): Species {
                $species->setAttribute('inline_qr_svg', $qrCodeService->getSvgContent($species));
                return $species;
            });

        return view('admin.species.qr-print', compact('speciesList'));
    }
}
