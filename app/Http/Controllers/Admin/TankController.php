<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTankRequest;
use App\Http\Requests\Admin\UpdateTankRequest;
use App\Models\Tank;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TankController extends Controller
{
    public function index(Request $request): View
    {
        $tanks = Tank::query()
            ->withCount('species')
            ->when($request->filled('water_type'), function ($q) use ($request): void {
                $q->where('water_type', (string) $request->string('water_type'));
            })
            ->when($request->filled('search'), function ($q) use ($request): void {
                $search = trim((string) $request->string('search'));
                $q->where(function ($sub) use ($search): void {
                    $sub->where('tank_code', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->orderBy('tank_code')
            ->paginate(15)
            ->withQueryString();

        return view('admin.tanks.index', compact('tanks'));
    }

    public function create(): View
    {
        return view('admin.tanks.create');
    }

    public function store(StoreTankRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $tank = Tank::create($data);

        return redirect()
            ->route('admin.tanks.index')
            ->with('success', "Tangki {$tank->tank_code} berhasil ditambahkan.");
    }

    public function edit(Tank $tank): View
    {
        $tank->load(['species' => fn ($q) => $q->with('primaryImage')]);

        return view('admin.tanks.edit', compact('tank'));
    }

    public function update(UpdateTankRequest $request, Tank $tank): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', false);

        $tank->update($data);

        return redirect()
            ->route('admin.tanks.index')
            ->with('success', "Data tangki {$tank->tank_code} berhasil diperbarui.");
    }

    public function destroy(Tank $tank): RedirectResponse
    {
        if ($tank->species()->exists()) {
            return back()->with('error', "Tangki {$tank->tank_code} masih menampung spesies aktif. Pindahkan spesies terlebih dahulu.");
        }

        $code = $tank->tank_code;
        $tank->delete();

        return redirect()
            ->route('admin.tanks.index')
            ->with('success', "Tangki {$code} berhasil dihapus.");
    }
}
