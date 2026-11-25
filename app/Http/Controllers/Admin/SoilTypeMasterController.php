<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CropType;
use App\Models\SoilType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SoilTypeMasterController extends Controller
{
    /**
     * Display a listing of soil types in master data.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', SoilType::class);

        $user = $request->user() ?? Auth::user();
        if (! $user) {
            abort(401);
        }

        $search = trim((string) $request->query('q', ''));
        $origin = $request->query('origin', 'all');

        $query = SoilType::query()->with('school')->orderBy('name');

        // Tenancy scoping: non-superusers can only see global + their own school's soil types
        if (! $user->isSuperuser()) {
            $query->forSchool($user->school_id);
        }

        // Origin filter
        if ($origin === 'global') {
            $query->where(function (Builder $q) {
                $q->where('is_global', true)->orWhereNull('school_id');
            });
        } elseif ($origin === 'school') {
            if ($user->isSuperuser()) {
                $query->where('is_global', false)->whereNotNull('school_id');
            } else {
                $query->where('is_global', false)->where('school_id', $user->school_id);
            }
        }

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

        // Available crops for recommendation dropdown
        $availableCropsQuery = CropType::query();
        if (! $user->isSuperuser()) {
            $availableCropsQuery->forSchool($user->school_id);
        }
        $availableCrops = $availableCropsQuery->orderBy('name')->pluck('name')->unique()->values();

        // Scoped count
        $totalCountQuery = SoilType::query();
        if (! $user->isSuperuser()) {
            $totalCountQuery->forSchool($user->school_id);
        }

        return view('pages.master.soil-types.index', [
            'soilTypes' => $soilTypes,
            'search' => $search,
            'selectedOrigin' => $origin,
            'totalCount' => $totalCountQuery->count(),
            'availableCrops' => $availableCrops,
            'user' => $user,
        ]);
    }

    /**
     * Store a newly created soil type in master data.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', SoilType::class);

        $user = $request->user() ?? Auth::user();
        if (! $user) {
            abort(401);
        }

        $isGlobal = $user->isSuperuser();
        $schoolId = $isGlobal ? null : (int) $user->school_id;

        $codeRule = Rule::unique('soil_types', 'code');
        if ($isGlobal) {
            $codeRule->where(fn ($q) => $q->where('is_global', true)->orWhereNull('school_id'));
        } else {
            $codeRule->where(fn ($q) => $q->where('school_id', $schoolId));
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', $codeRule],
            'description' => ['nullable', 'string', 'max:1000'],
            'characteristics' => ['nullable', 'string', 'max:1000'],
            'ideal_ph_min' => ['required', 'numeric', 'min:0', 'max:14'],
            'ideal_ph_max' => ['required', 'numeric', 'min:0', 'max:14', 'gte:ideal_ph_min'],
            'ideal_ec_min' => ['required', 'numeric', 'min:0'],
            'ideal_ec_max' => ['required', 'numeric', 'min:0', 'gte:ideal_ec_min'],
            'ideal_moisture_min' => ['required', 'numeric', 'min:0', 'max:100'],
            'ideal_moisture_max' => ['required', 'numeric', 'min:0', 'max:100', 'gte:ideal_moisture_min'],
            'recommended_crops' => ['nullable'],
        ]);

        $cropsArray = null;
        if (! empty($validated['recommended_crops'])) {
            if (is_array($validated['recommended_crops'])) {
                $cropsArray = array_values(array_filter(array_map('trim', $validated['recommended_crops'])));
            } else {
                $cropsArray = array_values(array_filter(array_map('trim', explode(',', (string) $validated['recommended_crops']))));
            }
        }

        $soilType = SoilType::create([
            'school_id' => $schoolId,
            'is_global' => $isGlobal,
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
            'user_id' => $user->id,
            'actor_name' => $user->name,
            'actor_role' => $user->role,
            'action' => 'SOIL_TYPE_CREATED',
            'details' => ($isGlobal ? 'Menambahkan master data jenis tanah standar nasional: ' : 'Menambahkan racikan media tanam/tanah kustom sekolah: ')
                ."{$soilType->name} ({$soilType->code})",
            'ip_address' => request()->ip() ?? '127.0.0.1',
        ]);

        $msg = $isGlobal
            ? "Master data jenis tanah '{$soilType->name}' berhasil ditambahkan ke Standar Nasional."
            : "Data jenis tanah '{$soilType->name}' berhasil ditambahkan ke koleksi sekolah Anda.";

        return redirect()->route('master.soil-types.index')->with('success', $msg);
    }

    /**
     * Update an existing soil type.
     */
    public function update(Request $request, SoilType $soilType): RedirectResponse
    {
        $this->authorize('update', $soilType);

        $codeRule = Rule::unique('soil_types', 'code')->ignore($soilType->id);
        if ($soilType->is_global || empty($soilType->school_id)) {
            $codeRule->where(fn ($q) => $q->where('is_global', true)->orWhereNull('school_id'));
        } else {
            $codeRule->where(fn ($q) => $q->where('school_id', $soilType->school_id));
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', $codeRule],
            'description' => ['nullable', 'string', 'max:1000'],
            'characteristics' => ['nullable', 'string', 'max:1000'],
            'ideal_ph_min' => ['required', 'numeric', 'min:0', 'max:14'],
            'ideal_ph_max' => ['required', 'numeric', 'min:0', 'max:14', 'gte:ideal_ph_min'],
            'ideal_ec_min' => ['required', 'numeric', 'min:0'],
            'ideal_ec_max' => ['required', 'numeric', 'min:0', 'gte:ideal_ec_min'],
            'ideal_moisture_min' => ['required', 'numeric', 'min:0', 'max:100'],
            'ideal_moisture_max' => ['required', 'numeric', 'min:0', 'max:100', 'gte:ideal_moisture_min'],
            'recommended_crops' => ['nullable'],
        ]);

        $cropsArray = null;
        if (! empty($validated['recommended_crops'])) {
            if (is_array($validated['recommended_crops'])) {
                $cropsArray = array_values(array_filter(array_map('trim', $validated['recommended_crops'])));
            } else {
                $cropsArray = array_values(array_filter(array_map('trim', explode(',', (string) $validated['recommended_crops']))));
            }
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
        $this->authorize('delete', $soilType);

        $name = $soilType->name;
        $soilType->delete();

        return redirect()->route('master.soil-types.index')
            ->with('success', "Jenis tanah '{$name}' berhasil dihapus.");
    }
}
