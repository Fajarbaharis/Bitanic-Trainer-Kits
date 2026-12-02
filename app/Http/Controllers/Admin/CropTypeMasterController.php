<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CropType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CropTypeMasterController extends Controller
{
    /**
     * Display a listing of crop varieties in master data.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', CropType::class);

        $user = $request->user() ?? Auth::user();
        if (! $user) {
            abort(401);
        }

        $search = trim((string) $request->query('q', ''));
        $category = $request->query('category');
        $tab = $request->query('tab', $request->query('origin') === 'school' ? 'school' : 'national');
        if (! in_array($tab, ['national', 'school'], true)) {
            $tab = 'national';
        }

        $schoolFilter = $request->query('school_id');

        // Tab counts
        $nationalCount = CropType::query()
            ->global()
            ->varieties()
            ->count();

        $schoolCountQuery = CropType::query()->where('is_global', false);
        if ($user->isSuperuser()) {
            $schoolCountQuery->whereNotNull('school_id');
            if (! empty($schoolFilter)) {
                $schoolCountQuery->where('school_id', (int) $schoolFilter);
            }
        } else {
            $schoolCountQuery->where('school_id', $user->school_id);
        }
        $schoolCount = $schoolCountQuery->count();

        // All Level-1 parent groups (global) for dropdowns & auto-inherit
        $cropGroups = CropType::query()
            ->global()
            ->groups()
            ->orderBy('name')
            ->get();

        // Grouped hierarchy for Tab National
        $nationalGroupsQuery = CropType::query()
            ->global()
            ->groups()
            ->with(['children' => function ($q) use ($search) {
                $q->global()->orderBy('name');
                if ($search !== '') {
                    $tokens = array_filter(preg_split('/\s+/', $search));
                    foreach ($tokens as $token) {
                        $like = '%'.mb_strtolower($token, 'UTF-8').'%';
                        $q->where(function ($sub) use ($like) {
                            $sub->whereRaw('LOWER(name) LIKE ?', [$like])
                                ->orWhereRaw('LOWER(COALESCE(scientific_name, \'\')) LIKE ?', [$like])
                                ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$like]);
                        });
                    }
                }
            }])
            ->orderBy('name');

        if (! empty($category)) {
            $nationalGroupsQuery->where('category', $category);
        }

        $nationalGroups = $nationalGroupsQuery->get();
        if ($search !== '') {
            $lowerSearch = mb_strtolower($search, 'UTF-8');
            $nationalGroups = $nationalGroups->filter(function (CropType $grp) use ($lowerSearch): bool {
                if ($grp->children->isNotEmpty()) {
                    return true;
                }

                return str_contains(mb_strtolower($grp->name, 'UTF-8'), $lowerSearch)
                    || str_contains(mb_strtolower((string) $grp->description, 'UTF-8'), $lowerSearch);
            })->values();
        }

        // Main Query (used for Tab School or flat fallback)
        $query = CropType::query()->with(['school', 'parent'])->orderBy('name');

        if ($tab === 'national') {
            $query->global();
        } else {
            if ($user->isSuperuser()) {
                $query->where('is_global', false)->whereNotNull('school_id');
                if (! empty($schoolFilter)) {
                    $query->where('school_id', (int) $schoolFilter);
                }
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
                        ->orWhereRaw('LOWER(COALESCE(scientific_name, \'\')) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(category, \'\')) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$like]);
                });
            }
        }

        if (! empty($category)) {
            $query->where('category', $category);
        }

        $cropTypes = $query->paginate($this->resolvePerPage($request, 12))->withQueryString();

        $categories = $cropGroups->pluck('category')->filter()->unique()->values();

        $schools = $user->isSuperuser()
            ? \App\Models\School::orderBy('name')->get(['id', 'name'])
            : collect();

        return view('pages.master.crop-types.index', [
            'cropTypes' => $cropTypes,
            'nationalGroups' => $nationalGroups,
            'cropGroups' => $cropGroups,
            'search' => $search,
            'selectedCategory' => $category,
            'categories' => $categories,
            'tab' => $tab,
            'nationalCount' => $nationalCount,
            'schoolCount' => $schoolCount,
            'schoolFilter' => $schoolFilter,
            'schools' => $schools,
            'user' => $user,
        ]);
    }

    /**
     * Store a newly created crop type in master data.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', CropType::class);

        $user = $request->user() ?? Auth::user();
        if (! $user) {
            abort(401);
        }

        $isGlobal = $user->isSuperuser() && $request->input('target_scope', 'national') === 'national';
        $schoolId = $isGlobal ? null : (int) ($user->isSuperuser() ? $request->input('school_id') : $user->school_id);

        // Name uniqueness rule scoped to tenancy
        $nameRule = Rule::unique('crop_types', 'name');
        if ($isGlobal) {
            $nameRule->where(fn ($q) => $q->where('is_global', true)->orWhereNull('school_id'));
        } else {
            $nameRule->where(fn ($q) => $q->where('school_id', $schoolId));
        }

        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer', Rule::exists('crop_types', 'id')->whereNull('parent_id')],
            'name' => ['required', 'string', 'max:255', $nameRule],
            'scientific_name' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,webp,jpg', 'max:2048'],
            'description' => ['nullable', 'string', 'max:1000'],
            'growing_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'optimal_ph_min' => ['nullable', 'numeric', 'min:0', 'max:14'],
            'optimal_ph_max' => ['nullable', 'numeric', 'min:0', 'max:14', 'gte:optimal_ph_min'],
            'optimal_ec_min' => ['nullable', 'numeric', 'min:0'],
            'optimal_ec_max' => ['nullable', 'numeric', 'min:0', 'gte:optimal_ec_min'],
            'optimal_temp_min' => ['nullable', 'numeric'],
            'optimal_temp_max' => ['nullable', 'numeric', 'gte:optimal_temp_min'],
            'optimal_moisture_min' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'optimal_moisture_max' => ['nullable', 'numeric', 'min:0', 'max:100', 'gte:optimal_moisture_min'],
            'optimal_n_min' => ['nullable', 'numeric', 'min:0'],
            'optimal_n_max' => ['nullable', 'numeric', 'min:0'],
            'optimal_p_min' => ['nullable', 'numeric', 'min:0'],
            'optimal_p_max' => ['nullable', 'numeric', 'min:0'],
            'optimal_k_min' => ['nullable', 'numeric', 'min:0'],
            'optimal_k_max' => ['nullable', 'numeric', 'min:0'],
        ]);

        $parent = ! empty($validated['parent_id'])
            ? CropType::forSchool($schoolId)->groups()->find((int) $validated['parent_id'])
            : null;

        $photoPath = null;
        if ($request->hasFile('photo') && $request->file('photo')->isValid()) {
            $photoPath = $request->file('photo')->store('master-data/crop-types', 'public');
        }

        $cropType = CropType::create([
            'parent_id' => $parent?->id,
            'school_id' => $schoolId,
            'is_global' => $isGlobal,
            'name' => trim($validated['name']),
            'scientific_name' => ! empty($validated['scientific_name']) ? trim($validated['scientific_name']) : null,
            'category' => trim((string) ($validated['category'] ?? $parent?->category ?? 'Sayuran Buah')),
            'photo_path' => $photoPath,
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
            'growing_days' => ! empty($validated['growing_days']) ? (int) $validated['growing_days'] : $parent?->growing_days,
            'optimal_ph_min' => $validated['optimal_ph_min'] ?? $parent?->optimal_ph_min ?? 6.0,
            'optimal_ph_max' => $validated['optimal_ph_max'] ?? $parent?->optimal_ph_max ?? 6.8,
            'optimal_ec_min' => $validated['optimal_ec_min'] ?? $parent?->optimal_ec_min ?? 1200.0,
            'optimal_ec_max' => $validated['optimal_ec_max'] ?? $parent?->optimal_ec_max ?? 2200.0,
            'optimal_temp_min' => $validated['optimal_temp_min'] ?? $parent?->optimal_temp_min ?? 20.0,
            'optimal_temp_max' => $validated['optimal_temp_max'] ?? $parent?->optimal_temp_max ?? 30.0,
            'optimal_moisture_min' => $validated['optimal_moisture_min'] ?? $parent?->optimal_moisture_min ?? 55.0,
            'optimal_moisture_max' => $validated['optimal_moisture_max'] ?? $parent?->optimal_moisture_max ?? 75.0,
            'optimal_n_min' => $validated['optimal_n_min'] ?? $parent?->optimal_n_min ?? 50.0,
            'optimal_n_max' => $validated['optimal_n_max'] ?? $parent?->optimal_n_max ?? 150.0,
            'optimal_p_min' => $validated['optimal_p_min'] ?? $parent?->optimal_p_min ?? 20.0,
            'optimal_p_max' => $validated['optimal_p_max'] ?? $parent?->optimal_p_max ?? 60.0,
            'optimal_k_min' => $validated['optimal_k_min'] ?? $parent?->optimal_k_min ?? 80.0,
            'optimal_k_max' => $validated['optimal_k_max'] ?? $parent?->optimal_k_max ?? 200.0,
        ]);

        AuditLog::create([
            'user_id' => $user->id,
            'actor_name' => $user->name,
            'actor_role' => $user->role,
            'action' => 'CROP_TYPE_CREATED',
            'details' => ($isGlobal ? 'Menambahkan master data tanaman standar nasional: ' : 'Menambahkan varietas tanaman kustom sekolah: ')
                ."{$cropType->name} ({$cropType->scientific_name})",
            'ip_address' => request()->ip() ?? '127.0.0.1',
        ]);

        $msg = $isGlobal
            ? "Master data jenis tanaman '{$cropType->name}' berhasil ditambahkan ke Standar Nasional."
            : "Varietas tanaman '{$cropType->name}' berhasil ditambahkan ke koleksi sekolah Anda.";

        return redirect()->route('master.crop-types.index', ['tab' => $isGlobal ? 'national' : 'school'])->with('success', $msg);
    }

    /**
     * Update an existing crop type.
     */
    public function update(Request $request, CropType $cropType): RedirectResponse
    {
        $this->authorize('update', $cropType);

        $nameRule = Rule::unique('crop_types', 'name')->ignore($cropType->id);
        if ($cropType->is_global || empty($cropType->school_id)) {
            $nameRule->where(fn ($q) => $q->where('is_global', true)->orWhereNull('school_id'));
        } else {
            $nameRule->where(fn ($q) => $q->where('school_id', $cropType->school_id));
        }

        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer', Rule::exists('crop_types', 'id')->whereNull('parent_id')],
            'name' => ['required', 'string', 'max:255', $nameRule],
            'scientific_name' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,webp,jpg', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
            'growing_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'optimal_ph_min' => ['required', 'numeric', 'min:0', 'max:14'],
            'optimal_ph_max' => ['required', 'numeric', 'min:0', 'max:14', 'gte:optimal_ph_min'],
            'optimal_ec_min' => ['required', 'numeric', 'min:0'],
            'optimal_ec_max' => ['required', 'numeric', 'min:0', 'gte:optimal_ec_min'],
            'optimal_temp_min' => ['required', 'numeric'],
            'optimal_temp_max' => ['required', 'numeric', 'gte:optimal_temp_min'],
            'optimal_moisture_min' => ['required', 'numeric', 'min:0', 'max:100'],
            'optimal_moisture_max' => ['required', 'numeric', 'min:0', 'max:100', 'gte:optimal_moisture_min'],
            'optimal_n_min' => ['nullable', 'numeric', 'min:0'],
            'optimal_n_max' => ['nullable', 'numeric', 'min:0'],
            'optimal_p_min' => ['nullable', 'numeric', 'min:0'],
            'optimal_p_max' => ['nullable', 'numeric', 'min:0'],
            'optimal_k_min' => ['nullable', 'numeric', 'min:0'],
            'optimal_k_max' => ['nullable', 'numeric', 'min:0'],
        ]);

        $parentId = $request->has('parent_id')
            ? (! empty($validated['parent_id']) && (int) $validated['parent_id'] !== (int) $cropType->id ? (int) $validated['parent_id'] : null)
            : $cropType->parent_id;
        $parent = $parentId ? CropType::groups()->find($parentId) : null;

        $photoPath = $cropType->photo_path;

        if ($request->boolean('remove_photo')) {
            if ($cropType->photo_path && Storage::disk('public')->exists($cropType->photo_path)) {
                Storage::disk('public')->delete($cropType->photo_path);
            }
            $photoPath = null;
        }

        if ($request->hasFile('photo') && $request->file('photo')->isValid()) {
            if ($cropType->photo_path && Storage::disk('public')->exists($cropType->photo_path)) {
                Storage::disk('public')->delete($cropType->photo_path);
            }
            $photoPath = $request->file('photo')->store('master-data/crop-types', 'public');
        }

        $cropType->update([
            'parent_id' => $parent?->id,
            'name' => trim($validated['name']),
            'scientific_name' => ! empty($validated['scientific_name']) ? trim($validated['scientific_name']) : null,
            'category' => trim((string) ($validated['category'] ?? $parent?->category ?? $cropType->category)),
            'photo_path' => $photoPath,
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
            'growing_days' => ! empty($validated['growing_days']) ? (int) $validated['growing_days'] : null,
            'optimal_ph_min' => $validated['optimal_ph_min'],
            'optimal_ph_max' => $validated['optimal_ph_max'],
            'optimal_ec_min' => $validated['optimal_ec_min'],
            'optimal_ec_max' => $validated['optimal_ec_max'],
            'optimal_temp_min' => $validated['optimal_temp_min'],
            'optimal_temp_max' => $validated['optimal_temp_max'],
            'optimal_moisture_min' => $validated['optimal_moisture_min'],
            'optimal_moisture_max' => $validated['optimal_moisture_max'],
            'optimal_n_min' => $validated['optimal_n_min'] ?? $cropType->optimal_n_min,
            'optimal_n_max' => $validated['optimal_n_max'] ?? $cropType->optimal_n_max,
            'optimal_p_min' => $validated['optimal_p_min'] ?? $cropType->optimal_p_min,
            'optimal_p_max' => $validated['optimal_p_max'] ?? $cropType->optimal_p_max,
            'optimal_k_min' => $validated['optimal_k_min'] ?? $cropType->optimal_k_min,
            'optimal_k_max' => $validated['optimal_k_max'] ?? $cropType->optimal_k_max,
        ]);

        $tab = ($cropType->is_global || empty($cropType->school_id)) ? 'national' : 'school';

        return redirect()->route('master.crop-types.index', ['tab' => $tab])
            ->with('success', "Data jenis tanaman '{$cropType->name}' berhasil diperbarui.");
    }

    /**
     * Delete a crop type from master data.
     */
    public function destroy(CropType $cropType): RedirectResponse
    {
        $this->authorize('delete', $cropType);

        if ($cropType->photo_path && Storage::disk('public')->exists($cropType->photo_path)) {
            Storage::disk('public')->delete($cropType->photo_path);
        }

        $tab = ($cropType->is_global || empty($cropType->school_id)) ? 'national' : 'school';
        $name = $cropType->name;
        $cropType->delete();

        return redirect()->route('master.crop-types.index', ['tab' => $tab])
            ->with('success', "Jenis tanaman '{$name}' berhasil dihapus.");
    }
}
