<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CropType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CropTypeMasterController extends Controller
{
    /**
     * Display a listing of crop varieties in master data.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $category = $request->query('category');

        $query = CropType::query()->orderBy('name');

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

        $cropTypes = $query->paginate($this->resolvePerPage($request, 10))->withQueryString();
        $categories = CropType::distinct()->pluck('category')->filter()->values();

        return view('pages.master.crop-types.index', [
            'cropTypes' => $cropTypes,
            'search' => $search,
            'selectedCategory' => $category,
            'categories' => $categories,
            'totalCount' => CropType::count(),
        ]);
    }

    /**
     * Store a newly created crop type in master data.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:crop_types,name'],
            'scientific_name' => ['nullable', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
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

        $cropType = CropType::create([
            'school_id' => null,
            'is_global' => true,
            'name' => trim($validated['name']),
            'scientific_name' => ! empty($validated['scientific_name']) ? trim($validated['scientific_name']) : null,
            'category' => trim($validated['category']),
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
            'optimal_n_min' => $validated['optimal_n_min'] ?? 50.0,
            'optimal_n_max' => $validated['optimal_n_max'] ?? 150.0,
            'optimal_p_min' => $validated['optimal_p_min'] ?? 20.0,
            'optimal_p_max' => $validated['optimal_p_max'] ?? 60.0,
            'optimal_k_min' => $validated['optimal_k_min'] ?? 80.0,
            'optimal_k_max' => $validated['optimal_k_max'] ?? 200.0,
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'actor_name' => Auth::user()?->name ?? 'Superuser',
            'actor_role' => Auth::user()?->role ?? 'superuser',
            'action' => 'CROP_TYPE_CREATED',
            'details' => "Menambahkan master data jenis tanaman: {$cropType->name} ({$cropType->scientific_name})",
            'ip_address' => request()->ip() ?? '127.0.0.1',
        ]);

        return redirect()->route('master.crop-types.index')
            ->with('success', "Master data jenis tanaman '{$cropType->name}' berhasil ditambahkan.");
    }

    /**
     * Update an existing crop type.
     */
    public function update(Request $request, CropType $cropType): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:crop_types,name,'.$cropType->id],
            'scientific_name' => ['nullable', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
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

        $cropType->update([
            'name' => trim($validated['name']),
            'scientific_name' => ! empty($validated['scientific_name']) ? trim($validated['scientific_name']) : null,
            'category' => trim($validated['category']),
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

        return redirect()->route('master.crop-types.index')
            ->with('success', "Master data jenis tanaman '{$cropType->name}' berhasil diperbarui.");
    }

    /**
     * Delete a crop type from master data.
     */
    public function destroy(CropType $cropType): RedirectResponse
    {
        $name = $cropType->name;
        $cropType->delete();

        return redirect()->route('master.crop-types.index')
            ->with('success', "Jenis tanaman '{$name}' berhasil dihapus.");
    }
}
