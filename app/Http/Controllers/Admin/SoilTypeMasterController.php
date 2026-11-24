<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SoilType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SoilTypeMasterController extends Controller
{
    /**
     * Display a listing of soil types in master data.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $query = SoilType::query()->orderBy('name');

        if ($search !== '') {
            $tokens = array_filter(preg_split('/\s+/', $search));
            foreach ($tokens as $token) {
                $lowerToken = mb_strtolower($token, 'UTF-8');
                $like = "%{$lowerToken}%";
                $query->where(function ($q) use ($like) {
                    $q->whereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(code, \'\')) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(characteristics, \'\')) LIKE ?', [$like]);
                });
            }
        }

        $soilTypes = $query->paginate($this->resolvePerPage($request, 10))->withQueryString();

        return view('pages.master.soil-types.index', [
            'soilTypes' => $soilTypes,
            'search' => $search,
            'totalCount' => SoilType::count(),
        ]);
    }

    /**
     * Store a newly created soil type in master data.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', 'unique:soil_types,code'],
            'description' => ['nullable', 'string', 'max:1000'],
            'characteristics' => ['nullable', 'string', 'max:1000'],
            'ideal_ph_min' => ['required', 'numeric', 'min:0', 'max:14'],
            'ideal_ph_max' => ['required', 'numeric', 'min:0', 'max:14', 'gte:ideal_ph_min'],
            'ideal_ec_min' => ['required', 'numeric', 'min:0'],
            'ideal_ec_max' => ['required', 'numeric', 'min:0', 'gte:ideal_ec_min'],
            'ideal_moisture_min' => ['required', 'numeric', 'min:0', 'max:100'],
            'ideal_moisture_max' => ['required', 'numeric', 'min:0', 'max:100', 'gte:ideal_moisture_min'],
            'recommended_crops' => ['nullable', 'string'],
        ]);

        $cropsArray = null;
        if (! empty($validated['recommended_crops'])) {
            $cropsArray = array_values(array_filter(array_map('trim', explode(',', $validated['recommended_crops']))));
        }

        $soilType = SoilType::create([
            'school_id' => null,
            'is_global' => true,
            'name' => trim($validated['name']),
            'code' => ! empty($validated['code']) ? trim($validated['code']) : null,
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
            'characteristics' => ! empty($validated['characteristics']) ? trim($validated['characteristics']) : null,
            'ideal_ph_min' => $validated['ideal_ph_min'],
            'ideal_ph_max' => $validated['ideal_ph_max'],
            'ideal_ec_min' => $validated['ideal_ec_min'],
            'ideal_ec_max' => $validated['ideal_ec_max'],
            'ideal_moisture_min' => $validated['ideal_moisture_min'],
            'ideal_moisture_max' => $validated['ideal_moisture_max'],
            'recommended_crops' => $cropsArray,
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'actor_name' => Auth::user()?->name ?? 'Superuser',
            'actor_role' => Auth::user()?->role ?? 'superuser',
            'action' => 'SOIL_TYPE_CREATED',
            'details' => "Menambahkan master data jenis tanah: {$soilType->name} ({$soilType->code})",
            'ip_address' => request()->ip() ?? '127.0.0.1',
        ]);

        return redirect()->route('master.soil-types.index')
            ->with('success', "Master data jenis tanah '{$soilType->name}' berhasil ditambahkan.");
    }

    /**
     * Update an existing soil type.
     */
    public function update(Request $request, SoilType $soilType): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', 'unique:soil_types,code,'.$soilType->id],
            'description' => ['nullable', 'string', 'max:1000'],
            'characteristics' => ['nullable', 'string', 'max:1000'],
            'ideal_ph_min' => ['required', 'numeric', 'min:0', 'max:14'],
            'ideal_ph_max' => ['required', 'numeric', 'min:0', 'max:14', 'gte:ideal_ph_min'],
            'ideal_ec_min' => ['required', 'numeric', 'min:0'],
            'ideal_ec_max' => ['required', 'numeric', 'min:0', 'gte:ideal_ec_min'],
            'ideal_moisture_min' => ['required', 'numeric', 'min:0', 'max:100'],
            'ideal_moisture_max' => ['required', 'numeric', 'min:0', 'max:100', 'gte:ideal_moisture_min'],
            'recommended_crops' => ['nullable', 'string'],
        ]);

        $cropsArray = null;
        if (! empty($validated['recommended_crops'])) {
            $cropsArray = array_values(array_filter(array_map('trim', explode(',', $validated['recommended_crops']))));
        }

        $soilType->update([
            'name' => trim($validated['name']),
            'code' => ! empty($validated['code']) ? trim($validated['code']) : null,
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
            'characteristics' => ! empty($validated['characteristics']) ? trim($validated['characteristics']) : null,
            'ideal_ph_min' => $validated['ideal_ph_min'],
            'ideal_ph_max' => $validated['ideal_ph_max'],
            'ideal_ec_min' => $validated['ideal_ec_min'],
            'ideal_ec_max' => $validated['ideal_ec_max'],
            'ideal_moisture_min' => $validated['ideal_moisture_min'],
            'ideal_moisture_max' => $validated['ideal_moisture_max'],
            'recommended_crops' => $cropsArray,
        ]);

        return redirect()->route('master.soil-types.index')
            ->with('success', "Master data jenis tanah '{$soilType->name}' berhasil diperbarui.");
    }

    /**
     * Delete a soil type from master data.
     */
    public function destroy(SoilType $soilType): RedirectResponse
    {
        $name = $soilType->name;
        $soilType->delete();

        return redirect()->route('master.soil-types.index')
            ->with('success', "Jenis tanah '{$name}' berhasil dihapus.");
    }
}
