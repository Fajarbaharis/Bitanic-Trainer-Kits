<?php

namespace App\Http\Controllers\Agronomy;

use App\Http\Controllers\Controller;
use App\Models\ActivitySchedule;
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
    public function index(Request $request, PlantConditionEvaluator $evaluator): View
    {
        $context = $this->resolveContext($request);
        $targetSchoolId = $context->targetSchoolId;
        $selectedSchoolId = $context->selectedSchoolId;
        $schools = $context->schools;
        $isSuperuser = $context->isSuperuser;

        $search = trim((string) $request->query('q', ''));
        $lowerSearch = mb_strtolower($search, 'UTF-8');
        $deviceIdFilter = $request->query('device_id');
        $scheduleIdFilter = $request->query('activity_schedule_id');

        $medias = Media::with(['device.latestReading', 'uploader', 'soilType', 'school', 'activitySchedule.classroom', 'activitySchedule.modulePracticum'])
            ->when($targetSchoolId !== null, fn ($q) => $q->where('school_id', $targetSchoolId))
            ->when($search !== '', function ($q) use ($lowerSearch) {
                $q->where(function ($sub) use ($lowerSearch) {
                    $sub->whereRaw('LOWER(name) LIKE ?', ["%{$lowerSearch}%"])
                        ->orWhereRaw('LOWER(CAST(plants AS TEXT)) LIKE ?', ["%{$lowerSearch}%"]);
                });
            })
            ->when(! empty($deviceIdFilter), fn ($q) => $q->where('device_id', (int) $deviceIdFilter))
            ->when(! empty($scheduleIdFilter), fn ($q) => $q->where('activity_schedule_id', (int) $scheduleIdFilter))
            ->latest()
            ->paginate($this->resolvePerPage($request, 10))
            ->withQueryString();

        $medias->getCollection()->each(function (Media $media) use ($evaluator): void {
            if ($media->device?->latestReading && ! empty($media->plants)) {
                $media->setAttribute(
                    'live_conditions',
                    $evaluator->evaluate($media->plants, $media->device->latestReading, $media->soilType, $media->school_id)
                );
            }
        });

        $activeMonitoringMediaIds = Media::query()
            ->when($targetSchoolId !== null, fn ($q) => $q->where('school_id', $targetSchoolId))
            ->whereNotNull('device_id')
            ->selectRaw('MAX(id) as latest_id')
            ->groupBy('device_id')
            ->pluck('latest_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $iotConnectedCount = Media::query()
            ->when($targetSchoolId !== null, fn ($q) => $q->where('school_id', $targetSchoolId))
            ->whereNotNull('device_id')
            ->count();

        $optimalPlotCount = 0;
        $attentionPlotCount = 0;
        foreach ($medias->getCollection() as $mediaItem) {
            $conds = $mediaItem->live_conditions ?? $mediaItem->plants_condition ?? [];
            if (empty($conds)) {
                continue;
            }
            $statuses = array_column($conds, 'status');
            if (in_array('critical', $statuses, true) || in_array('warning', $statuses, true)) {
                $attentionPlotCount++;
            } elseif (in_array('optimal', $statuses, true)) {
                $optimalPlotCount++;
            }
        }

        $devices = Device::where('is_active', true)
            ->when($targetSchoolId !== null, fn ($q) => $q->where('school_id', $targetSchoolId))
            ->orderBy('code')
            ->get();

        $schedules = $this->schedulesForSchool($targetSchoolId);

        return view('pages.media.index', compact(
            'medias',
            'devices',
            'schedules',
            'schools',
            'selectedSchoolId',
            'isSuperuser',
            'search',
            'deviceIdFilter',
            'scheduleIdFilter',
            'targetSchoolId',
            'activeMonitoringMediaIds',
            'iotConnectedCount',
            'optimalPlotCount',
            'attentionPlotCount'
        ));
    }

    public function create(Request $request): View
    {
        $this->authorize('manage', Media::class);
        $user = $request->user();
        $requestedDeviceId = $request->query('device_id');
        $requestedScheduleId = $request->query('activity_schedule_id');
        $context = $this->resolveContext($request);
        $targetSchoolId = $context->targetSchoolId;

        if ($user->isSuperuser() && ! $targetSchoolId && $requestedDeviceId) {
            $devSchoolId = Device::where('is_active', true)->whereKey((int) $requestedDeviceId)->value('school_id');
            if ($devSchoolId) {
                $targetSchoolId = (int) $devSchoolId;
            }
        }
        if ($user->isSuperuser() && ! $targetSchoolId && $requestedScheduleId) {
            $schedSchoolId = ActivitySchedule::whereKey((int) $requestedScheduleId)->value('school_id');
            if ($schedSchoolId) {
                $targetSchoolId = (int) $schedSchoolId;
            }
        }

        $targetSchoolId = $targetSchoolId ?? $user?->school_id ?? School::query()->where('status', 'active')->orderBy('id')->value('id');
        $schools = $context->schools;
        $isSuperuser = $context->isSuperuser;

        $devices = $this->devicesForSchool($targetSchoolId);
        $schedules = $this->schedulesForSchool($targetSchoolId);
        $cropTypes = CropType::forSchool($targetSchoolId)->orderBy('name')->get();
        $soilTypes = SoilType::forSchool($targetSchoolId)->orderBy('is_global', 'desc')->orderBy('name')->get();
        $preselectedScheduleId = $requestedScheduleId
            ? $schedules->first(fn ($s) => (string) $s->id === (string) $requestedScheduleId)?->id
            : null;
        $preselectedDeviceId = $requestedDeviceId
            ? $devices->first(fn ($d) => (string) $d->id === (string) $requestedDeviceId)?->id
            : null;
        if (! $preselectedDeviceId && $preselectedScheduleId) {
            $scheduleDeviceId = $schedules->firstWhere('id', $preselectedScheduleId)?->device_id;
            if ($scheduleDeviceId) {
                $preselectedDeviceId = $devices->first(fn ($d) => (string) $d->id === (string) $scheduleDeviceId)?->id;
            }
        }

        return view('pages.media.create', compact(
            'devices',
            'schedules',
            'cropTypes',
            'soilTypes',
            'schools',
            'isSuperuser',
            'targetSchoolId',
            'preselectedDeviceId',
            'preselectedScheduleId'
        ));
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
            'activity_schedule_id' => [
                'nullable',
                'integer',
                Rule::exists('activity_schedules', 'id')->where('school_id', $schoolId),
            ],
        ], [
            'name.required' => 'Nama media tanam wajib diisi.',
            'plants.required' => 'Daftar tanaman wajib dipilih.',
            'plants.array' => 'Daftar tanaman harus berupa array.',
            'device_id.exists' => 'Perangkat tidak ditemukan atau bukan milik sekolah Anda.',
            'activity_schedule_id.exists' => 'Jadwal praktikum tidak ditemukan atau bukan milik sekolah Anda.',
        ]);

        $deviceId = $validated['device_id'] ?? null;
        $soilTypeId = ! empty($validated['soil_type_id']) ? (int) $validated['soil_type_id'] : null;
        $scheduleId = ! empty($validated['activity_schedule_id']) ? (int) $validated['activity_schedule_id'] : null;
        $soilType = $soilTypeId ? SoilType::forSchool($schoolId)->find($soilTypeId) : null;
        $latestReading = $this->latestReadingForSchool($schoolId, $deviceId);
        $cleanPlants = array_values(array_unique(array_filter($validated['plants'])));
        $conditions = $evaluator->evaluate($cleanPlants, $latestReading, $soilType, $schoolId);

        Media::create([
            'school_id' => $schoolId,
            'name' => $validated['name'],
            'device_id' => $deviceId,
            'soil_type_id' => $soilTypeId,
            'activity_schedule_id' => $scheduleId,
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
        $schedules = $this->schedulesForSchool($schoolId);
        $cropTypes = CropType::forSchool($schoolId)->orderBy('name')->get();
        $soilTypes = SoilType::forSchool($schoolId)->orderBy('is_global', 'desc')->orderBy('name')->get();

        return view('pages.media.edit', compact('media', 'devices', 'schedules', 'cropTypes', 'soilTypes'));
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
            'activity_schedule_id' => [
                'nullable',
                'integer',
                Rule::exists('activity_schedules', 'id')->where('school_id', $schoolId),
            ],
        ], [
            'name.required' => 'Nama media tanam wajib diisi.',
            'plants.required' => 'Daftar tanaman wajib dipilih.',
            'plants.array' => 'Daftar tanaman harus berupa array.',
            'device_id.exists' => 'Perangkat tidak ditemukan atau bukan milik sekolah Anda.',
            'activity_schedule_id.exists' => 'Jadwal praktikum tidak ditemukan atau bukan milik sekolah Anda.',
        ]);

        $deviceId = $validated['device_id'] ?? null;
        $soilTypeId = ! empty($validated['soil_type_id']) ? (int) $validated['soil_type_id'] : null;
        $scheduleId = ! empty($validated['activity_schedule_id']) ? (int) $validated['activity_schedule_id'] : null;
        $soilType = $soilTypeId ? SoilType::forSchool($schoolId)->find($soilTypeId) : null;
        $latestReading = $this->latestReadingForSchool($schoolId, $deviceId);
        $cleanPlants = array_values(array_unique(array_filter($validated['plants'])));
        $conditions = $evaluator->evaluate($cleanPlants, $latestReading, $soilType, $schoolId);

        $media->update([
            'name' => $validated['name'],
            'device_id' => $deviceId,
            'soil_type_id' => $soilTypeId,
            'activity_schedule_id' => $scheduleId,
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

    /** @return Collection<int, ActivitySchedule> */
    private function schedulesForSchool(?int $schoolId): Collection
    {
        return ActivitySchedule::with(['classroom:id,name', 'modulePracticum:id,meeting_number,title'])
            ->when($schoolId !== null, fn ($q) => $q->where('school_id', $schoolId))
            ->orderByDesc('activity_date')
            ->orderBy('start_time')
            ->limit(60)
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
