<?php

namespace App\Http\Controllers\Agronomy;

use App\Http\Controllers\Controller;
use App\Models\CropType;
use App\Models\Device;
use App\Models\Media;
use App\Models\School;
use App\Models\SoilType;
use App\Models\TelemetryReading;
use App\Services\PlantConditionEvaluator;
use App\Services\Tenancy\ResolvedSchoolContext;
use App\Services\Tenancy\SchoolContextResolver;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlantingMediaController extends Controller
{
    public function index(Request $request): View
    {
        $context = $this->resolveContext($request);
        $targetSchoolId = $context->targetSchoolId;
        $selectedSchoolId = $context->selectedSchoolId;
        $schools = $context->schools;
        $isSuperuser = $context->isSuperuser;

        $search = trim((string) $request->query('q', ''));
        $lowerSearch = mb_strtolower($search, 'UTF-8');
        $deviceIdFilter = $request->query('device_id');

        $medias = Media::with(['device', 'uploader', 'soilType', 'school'])
            ->when($targetSchoolId !== null, fn ($q) => $q->where('school_id', $targetSchoolId))
            ->when($search !== '', function ($q) use ($lowerSearch) {
                $q->where(function ($sub) use ($lowerSearch) {
                    $sub->whereRaw('LOWER(name) LIKE ?', ["%{$lowerSearch}%"])
                        ->orWhereRaw('LOWER(CAST(plants AS TEXT)) LIKE ?', ["%{$lowerSearch}%"]);
                });
            })
            ->when(! empty($deviceIdFilter), fn ($q) => $q->where('device_id', (int) $deviceIdFilter))
            ->latest()
            ->paginate($this->resolvePerPage($request, 10))
            ->withQueryString();

        $devices = Device::where('is_active', true)
            ->when($targetSchoolId !== null, fn ($q) => $q->where('school_id', $targetSchoolId))
            ->orderBy('code')
            ->get();

        return view('pages.media.index', compact(
            'medias',
            'devices',
            'schools',
            'selectedSchoolId',
            'isSuperuser',
            'search',
            'deviceIdFilter',
            'targetSchoolId'
        ));
    }

    public function create(Request $request): View
    {
        $this->authorize('manage', Media::class);
        $context = $this->resolveContext($request);
        $targetSchoolId = $context->targetSchoolId ?? $request->user()?->school_id ?? School::query()->where('status', 'active')->orderBy('id')->value('id');
        $schools = $context->schools;
        $isSuperuser = $context->isSuperuser;

        $devices = $this->devicesForSchool($targetSchoolId);
        $cropTypes = CropType::forSchool($targetSchoolId)->orderBy('name')->get();
        $soilTypes = SoilType::forSchool($targetSchoolId)->orderBy('is_global', 'desc')->orderBy('name')->get();

        return view('pages.media.create', compact('devices', 'cropTypes', 'soilTypes', 'schools', 'isSuperuser', 'targetSchoolId'));
    }

    public function store(Request $request, PlantConditionEvaluator $evaluator): RedirectResponse
    {
        $this->authorize('manage', Media::class);
        $context = $this->resolveContext($request);
        $user = $request->user();

        if ($user->isSuperuser() && $request->filled('school_id')) {
            $schoolId = (int) $request->input('school_id');
        } else {
            $schoolId = $context->targetSchoolId ?? (int) $user->school_id;
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'plants' => ['required', 'array', 'min:1', 'max:20'],
            'plants.*' => ['required', 'string', 'max:100'],
            'school_id' => [
                'nullable',
                'integer',
                Rule::exists('schools', 'id')->where('status', 'active'),
            ],
            'device_id' => [
                'nullable',
                'integer',
                Rule::exists('devices', 'id')->where('school_id', $schoolId)->where('is_active', true),
            ],
            'soil_type_id' => [
                'nullable',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) use ($schoolId): void {
                    if ($value === null || $value === '') {
                        return;
                    }
                    if (! SoilType::forSchool($schoolId)->whereKey((int) $value)->exists()) {
                        $fail('Jenis tanah tidak ditemukan atau bukan milik sekolah Anda.');
                    }
                },
            ],
        ], [
            'name.required' => 'Nama media tanam wajib diisi.',
            'plants.required' => 'Daftar tanaman wajib dipilih.',
            'plants.array' => 'Daftar tanaman harus berupa array.',
            'device_id.exists' => 'Perangkat tidak ditemukan atau bukan milik sekolah Anda.',
        ]);

        $deviceId = $validated['device_id'] ?? null;
        $soilTypeId = ! empty($validated['soil_type_id']) ? (int) $validated['soil_type_id'] : null;
        $soilType = $soilTypeId ? SoilType::forSchool($schoolId)->find($soilTypeId) : null;
        $latestReading = $this->latestReadingForSchool($schoolId, $deviceId);
        $cleanPlants = array_values(array_unique(array_filter($validated['plants'])));
        $conditions = $evaluator->evaluate($cleanPlants, $latestReading, $soilType, $schoolId);

        Media::create([
            'school_id' => $schoolId,
            'name' => $validated['name'],
            'device_id' => $deviceId,
            'soil_type_id' => $soilTypeId,
            'plants' => $cleanPlants,
            'plants_condition' => $conditions,
            'uploaded_by' => $user->id,
        ]);

        $redirectParams = $user->isSuperuser() ? ['school_id' => $schoolId] : [];

        return redirect()->route('media.index', $redirectParams)->with('success', 'Media tanam baru berhasil ditambahkan.');
    }

    public function edit(Request $request, int $id): View
    {
        $media = Media::findOrFail($id);
        $this->authorize('manage', $media);

        $schoolId = (int) $media->school_id;
        $devices = $this->devicesForSchool($schoolId);
        $cropTypes = CropType::forSchool($schoolId)->orderBy('name')->get();
        $soilTypes = SoilType::forSchool($schoolId)->orderBy('is_global', 'desc')->orderBy('name')->get();

        return view('pages.media.edit', compact('media', 'devices', 'cropTypes', 'soilTypes'));
    }

    public function update(Request $request, int $id, PlantConditionEvaluator $evaluator): RedirectResponse
    {
        $media = Media::findOrFail($id);
        $this->authorize('manage', $media);
        $schoolId = (int) $media->school_id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'plants' => ['required', 'array', 'min:1', 'max:20'],
            'plants.*' => ['required', 'string', 'max:100'],
            'device_id' => [
                'nullable',
                'integer',
                Rule::exists('devices', 'id')->where('school_id', $schoolId)->where('is_active', true),
            ],
            'soil_type_id' => [
                'nullable',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) use ($schoolId): void {
                    if ($value === null || $value === '') {
                        return;
                    }
                    if (! SoilType::forSchool($schoolId)->whereKey((int) $value)->exists()) {
                        $fail('Jenis tanah tidak ditemukan atau bukan milik sekolah Anda.');
                    }
                },
            ],
        ], [
            'name.required' => 'Nama media tanam wajib diisi.',
            'plants.required' => 'Daftar tanaman wajib dipilih.',
            'plants.array' => 'Daftar tanaman harus berupa array.',
            'device_id.exists' => 'Perangkat tidak ditemukan atau bukan milik sekolah Anda.',
        ]);

        $deviceId = $validated['device_id'] ?? null;
        $soilTypeId = ! empty($validated['soil_type_id']) ? (int) $validated['soil_type_id'] : null;
        $soilType = $soilTypeId ? SoilType::forSchool($schoolId)->find($soilTypeId) : null;
        $latestReading = $this->latestReadingForSchool($schoolId, $deviceId);
        $cleanPlants = array_values(array_unique(array_filter($validated['plants'])));
        $conditions = $evaluator->evaluate($cleanPlants, $latestReading, $soilType, $schoolId);

        $media->update([
            'name' => $validated['name'],
            'device_id' => $deviceId,
            'soil_type_id' => $soilTypeId,
            'plants' => $cleanPlants,
            'plants_condition' => $conditions,
        ]);

        $redirectParams = $request->user()->isSuperuser() ? ['school_id' => $schoolId] : [];

        return redirect()->route('media.index', $redirectParams)->with('success', 'Media tanam berhasil diperbarui.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $media = Media::findOrFail($id);
        $this->authorize('manage', $media);
        $schoolId = (int) $media->school_id;
        $media->delete();

        $redirectParams = $request->user()->isSuperuser() ? ['school_id' => $schoolId] : [];

        return redirect()->route('media.index', $redirectParams)->with('success', 'Media tanam berhasil dihapus.');
    }

    private function resolveContext(Request $request): ResolvedSchoolContext
    {
        /** @var SchoolContextResolver $resolver */
        $resolver = app(SchoolContextResolver::class);

        return $resolver->resolve($request, $request->user());
    }

    private function resolveSchoolId(Request $request): int
    {
        $context = $this->resolveContext($request);

        if ($context->targetSchoolId !== null) {
            return (int) $context->targetSchoolId;
        }

        return (int) ($request->user()?->school_id ?? School::query()->where('status', 'active')->orderBy('id')->value('id') ?? -1);
    }

    /** @return Collection<int, Device> */
    private function devicesForSchool(?int $schoolId)
    {
        if ($schoolId === null) {
            return Device::where('is_active', true)->orderBy('code')->get();
        }

        return Device::where('school_id', $schoolId)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();
    }

    private function latestReadingForSchool(int $schoolId, ?int $deviceId): ?TelemetryReading
    {
        if ($deviceId === null) {
            return null;
        }

        // Defense in depth: validate the device's tenant again before reading its telemetry.
        $device = Device::whereKey($deviceId)
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->firstOrFail();

        return $device->telemetryReadings()->latest('recorded_at')->first();
    }
}
