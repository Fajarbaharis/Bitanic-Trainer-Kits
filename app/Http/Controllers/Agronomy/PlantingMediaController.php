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
use App\Services\Academic\ScheduleContextResolver;
use App\Services\Hardware\DeviceAvailabilityResolver;
use App\Services\PlantConditionEvaluator;
use App\Services\Tenancy\ResolvedSchoolContext;
use App\Services\Tenancy\SchoolContextResolver;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlantingMediaController extends Controller
{
    public function index(
        Request $request,
        PlantConditionEvaluator $evaluator,
        ScheduleContextResolver $scheduleResolver,
        DeviceAvailabilityResolver $availabilityResolver
    ): View {
        $context = $this->resolveContext($request);
        $targetSchoolId = $context->targetSchoolId;
        $selectedSchoolId = $context->selectedSchoolId;
        $schools = $context->schools;
        $isSuperuser = $context->isSuperuser;

        $search = trim((string) $request->query('q', ''));
        $lowerSearch = mb_strtolower($search, 'UTF-8');
        $deviceIdFilter = $request->query('device_id');
        $scheduleIdFilter = $request->query('activity_schedule_id');
        $slotFilter = $request->query('media_slot');
        $placementFilter = (string) $request->query('placement', '');

        $requestedTab = (string) $request->query('tab', session('media_tab', ''));
        $hasCatalogQuery = $search !== ''
            || $placementFilter !== ''
            || ! empty($deviceIdFilter)
            || ! empty($scheduleIdFilter)
            || ! empty($slotFilter);
        $activeTab = in_array($requestedTab, ['placements', 'catalog'], true)
            ? $requestedTab
            : ($hasCatalogQuery ? 'catalog' : 'placements');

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
            ->when(in_array((string) $slotFilter, ['1', '2', '3'], true), fn ($q) => $q->where('media_slot', (int) $slotFilter))
            ->when($placementFilter === 'available', fn ($q) => $q->whereNull('device_id'))
            ->when($placementFilter === 'assigned', fn ($q) => $q->whereNotNull('device_id'))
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

        $devices = Device::with(['latestReading', 'school'])
            ->where('is_active', true)
            ->when($targetSchoolId !== null, fn ($q) => $q->where('school_id', $targetSchoolId))
            ->orderBy('code')
            ->get();

        $activeSchedulesByDeviceId = $scheduleResolver->findActiveMapForDevices(
            $devices->pluck('id'),
            $targetSchoolId
        );

        $activeMonitoringMediaIds = [];
        $deviceCards = $devices->map(function (Device $dev) use (
            $evaluator,
            $activeSchedulesByDeviceId,
            $availabilityResolver,
            &$activeMonitoringMediaIds
        ): array {
            $sched = $activeSchedulesByDeviceId->get($dev->id);
            $slots = [];
            $filledSlots = 0;

            foreach ([1, 2, 3] as $slotNumber) {
                $resolved = $evaluator->resolveActiveMediaForDevice($dev, $sched, $slotNumber);
                /** @var Media|null $slotMedia */
                $slotMedia = $resolved['media'];

                if ($slotMedia) {
                    $filledSlots++;
                    $activeMonitoringMediaIds[] = (int) $slotMedia->id;

                    $liveConds = null;
                    if ($dev->latestReading && ! empty($slotMedia->plants)) {
                        $liveConds = $evaluator->evaluate($slotMedia->plants, $dev->latestReading, $slotMedia->soilType, $slotMedia->school_id);
                    }
                    $displayConds = $liveConds ?? $slotMedia->plants_condition ?? [];
                    $firstCond = is_array($displayConds) && ! empty($displayConds) ? $displayConds[0] : null;
                    $primaryPlant = ! empty($slotMedia->plants) ? (string) $slotMedia->plants[0] : null;

                    $slots[$slotNumber] = [
                        'slot' => $slotNumber,
                        'media' => $slotMedia,
                        'primary_plant' => $primaryPlant,
                        'plant_count' => is_array($slotMedia->plants) ? count($slotMedia->plants) : 0,
                        'resolution_mode' => $resolved['resolution_mode'],
                        'status' => $firstCond['status'] ?? 'pending',
                        'summary' => $firstCond['kondisi'] ?? null,
                        'is_live' => $liveConds !== null,
                        'growth_progress' => $evaluator->resolveGrowthProgress($slotMedia, $slotMedia->school_id),
                    ];
                } else {
                    $slots[$slotNumber] = [
                        'slot' => $slotNumber,
                        'media' => null,
                        'primary_plant' => null,
                        'plant_count' => 0,
                        'resolution_mode' => null,
                        'status' => null,
                        'summary' => null,
                        'is_live' => false,
                        'growth_progress' => null,
                    ];
                }
            }

            $defaultId = $evaluator->resolveActiveMediaForDevice($dev, $sched, null)['media']?->id;
            if ($defaultId) {
                $activeMonitoringMediaIds[] = (int) $defaultId;
            }

            return [
                'device' => $dev,
                'is_online' => $availabilityResolver->isOnline($dev),
                'filled_slots' => $filledSlots,
                'slots' => $slots,
                'active_schedule' => $sched,
            ];
        })->values();

        $activeMonitoringMediaIds = array_values(array_unique($activeMonitoringMediaIds));

        $iotConnectedCount = Media::query()
            ->when($targetSchoolId !== null, fn ($q) => $q->where('school_id', $targetSchoolId))
            ->whereNotNull('device_id')
            ->count();

        $totalMediaCatalogCount = Media::query()
            ->when($targetSchoolId !== null, fn ($q) => $q->where('school_id', $targetSchoolId))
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

        $schedules = $this->schedulesForSchool($targetSchoolId);

        $createTargetSchoolId = $targetSchoolId
            ?? $request->user()?->school_id
            ?? School::query()->where('status', 'active')->orderBy('id')->value('id');
        $cropTypes = $this->selectableCropsForSchool($createTargetSchoolId);
        $soilTypes = SoilType::forSchool($createTargetSchoolId)->orderBy('is_global', 'desc')->orderBy('name')->get();
        $deviceSlotSummaries = $this->buildDeviceSlotSummaries($devices, $targetSchoolId);

        $assignableMedias = Media::with(['device:id,code,name', 'soilType:id,name,is_global'])
            ->when($targetSchoolId !== null, fn ($q) => $q->where('school_id', $targetSchoolId))
            ->orderByRaw('CASE WHEN device_id IS NULL THEN 0 ELSE 1 END')
            ->latest()
            ->get()
            ->map(function (Media $item): array {
                $plantsList = is_array($item->plants) ? array_values($item->plants) : [];

                return [
                    'id' => (int) $item->id,
                    'school_id' => (int) $item->school_id,
                    'name' => (string) $item->name,
                    'primary_plant' => $plantsList[0] ?? '—',
                    'plants' => $plantsList,
                    'soil_name' => $item->soilType?->name ?? 'Standar Umum',
                    'device_id' => $item->device_id ? (int) $item->device_id : null,
                    'device_code' => $item->device?->code,
                    'media_slot' => $item->media_slot ? (int) $item->media_slot : null,
                    'slot_label' => $item->slot_label,
                ];
            })
            ->values()
            ->all();

        return view('pages.media.index', compact(
            'medias',
            'devices',
            'deviceCards',
            'assignableMedias',
            'schedules',
            'schools',
            'selectedSchoolId',
            'isSuperuser',
            'search',
            'deviceIdFilter',
            'scheduleIdFilter',
            'slotFilter',
            'placementFilter',
            'activeTab',
            'targetSchoolId',
            'createTargetSchoolId',
            'cropTypes',
            'soilTypes',
            'deviceSlotSummaries',
            'activeMonitoringMediaIds',
            'iotConnectedCount',
            'totalMediaCatalogCount',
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
        $cropTypes = $this->selectableCropsForSchool($targetSchoolId);
        $soilTypes = SoilType::forSchool($targetSchoolId)->orderBy('is_global', 'desc')->orderBy('name')->get();
        $deviceSlotSummaries = $this->buildDeviceSlotSummaries($devices, $targetSchoolId);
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
            'deviceSlotSummaries',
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
            'media_slot' => [
                'nullable',
                'integer',
                'in:1,2,3',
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
            'planted_at' => ['nullable', 'date'],
        ], [
            'name.required' => 'Nama media tanam wajib diisi.',
            'plants.required' => 'Daftar tanaman wajib dipilih.',
            'plants.array' => 'Daftar tanaman harus berupa array.',
            'device_id.exists' => 'Perangkat tidak ditemukan atau bukan milik sekolah Anda.',
            'media_slot.in' => 'Slot laci media harus berupa Media 1, Media 2, atau Media 3.',
            'activity_schedule_id.exists' => 'Jadwal praktikum tidak ditemukan atau bukan milik sekolah Anda.',
        ]);

        $deviceId = $validated['device_id'] ?? null;
        $mediaSlot = ($deviceId && ! empty($validated['media_slot'])) ? (int) $validated['media_slot'] : null;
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
            'media_slot' => $mediaSlot,
            'planted_at' => ! empty($validated['planted_at']) ? $validated['planted_at'] : null,
            'soil_type_id' => $soilTypeId,
            'activity_schedule_id' => $scheduleId,
            'plants' => $cleanPlants,
            'plants_condition' => $conditions,
            'uploaded_by' => $user->id,
        ]);

        $redirectParams = $user->isSuperuser() ? ['school_id' => $schoolId] : [];
        $redirectTab = in_array($request->input('_redirect_tab'), ['placements', 'catalog'], true)
            ? $request->input('_redirect_tab')
            : 'catalog';

        return redirect()
            ->route('media.index', $redirectParams)
            ->with('media_tab', $redirectTab)
            ->with('success', 'Media tanam baru berhasil ditambahkan.');
    }

    public function edit(Request $request, int $id): View
    {
        $media = Media::findOrFail($id);
        $this->authorize('manage', $media);

        $schoolId = (int) $media->school_id;
        $devices = $this->devicesForSchool($schoolId);
        $schedules = $this->schedulesForSchool($schoolId);
        $cropTypes = $this->selectableCropsForSchool($schoolId);
        $soilTypes = SoilType::forSchool($schoolId)->orderBy('is_global', 'desc')->orderBy('name')->get();
        $deviceSlotSummaries = $this->buildDeviceSlotSummaries($devices, $schoolId);

        return view('pages.media.edit', compact('media', 'devices', 'schedules', 'cropTypes', 'soilTypes', 'deviceSlotSummaries'));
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
            'media_slot' => [
                'nullable',
                'integer',
                'in:1,2,3',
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
            'planted_at' => ['nullable', 'date'],
        ], [
            'name.required' => 'Nama media tanam wajib diisi.',
            'plants.required' => 'Daftar tanaman wajib dipilih.',
            'plants.array' => 'Daftar tanaman harus berupa array.',
            'device_id.exists' => 'Perangkat tidak ditemukan atau bukan milik sekolah Anda.',
            'media_slot.in' => 'Slot laci media harus berupa Media 1, Media 2, atau Media 3.',
            'activity_schedule_id.exists' => 'Jadwal praktikum tidak ditemukan atau bukan milik sekolah Anda.',
        ]);

        if ($request->boolean('preserve_placement') && ! $request->has('device_id')) {
            $deviceId = $media->device_id ? (int) $media->device_id : null;
            $mediaSlot = $media->media_slot ? (int) $media->media_slot : null;
            $scheduleId = $media->activity_schedule_id ? (int) $media->activity_schedule_id : null;
        } else {
            $deviceId = $validated['device_id'] ?? null;
            $mediaSlot = ($deviceId && ! empty($validated['media_slot'])) ? (int) $validated['media_slot'] : null;
            $scheduleId = ! empty($validated['activity_schedule_id']) ? (int) $validated['activity_schedule_id'] : null;
        }

        $soilTypeId = ! empty($validated['soil_type_id']) ? (int) $validated['soil_type_id'] : null;
        $soilType = $soilTypeId ? SoilType::forSchool($schoolId)->find($soilTypeId) : null;
        $latestReading = $this->latestReadingForSchool($schoolId, $deviceId);
        $cleanPlants = array_values(array_unique(array_filter($validated['plants'])));
        $conditions = $evaluator->evaluate($cleanPlants, $latestReading, $soilType, $schoolId);

        $media->update([
            'name' => $validated['name'],
            'device_id' => $deviceId,
            'media_slot' => $mediaSlot,
            'planted_at' => $request->has('planted_at')
                ? (! empty($validated['planted_at']) ? $validated['planted_at'] : null)
                : $media->planted_at,
            'soil_type_id' => $soilTypeId,
            'activity_schedule_id' => $scheduleId,
            'plants' => $cleanPlants,
            'plants_condition' => $conditions,
        ]);

        $redirectParams = $request->user()->isSuperuser() ? ['school_id' => $schoolId] : [];
        $redirectTab = in_array($request->input('_redirect_tab'), ['placements', 'catalog'], true)
            ? $request->input('_redirect_tab')
            : 'catalog';

        return redirect()
            ->route('media.index', $redirectParams)
            ->with('media_tab', $redirectTab)
            ->with('success', 'Media tanam berhasil diperbarui.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $media = Media::findOrFail($id);
        $this->authorize('manage', $media);
        $schoolId = (int) $media->school_id;
        $media->delete();

        $redirectParams = $request->user()->isSuperuser() ? ['school_id' => $schoolId] : [];
        $redirectTab = in_array($request->input('_redirect_tab'), ['placements', 'catalog'], true)
            ? $request->input('_redirect_tab')
            : 'catalog';

        return redirect()
            ->route('media.index', $redirectParams)
            ->with('media_tab', $redirectTab)
            ->with('success', 'Media tanam berhasil dihapus.');
    }

    public function assignSlot(Request $request, PlantConditionEvaluator $evaluator): RedirectResponse
    {
        $this->authorize('manage', Media::class);
        $user = $request->user();
        $context = $this->resolveContext($request);

        if ($user->isSuperuser() && $request->filled('school_id')) {
            $schoolId = (int) $request->input('school_id');
        } else {
            $schoolId = (int) ($context->targetSchoolId ?? $user->school_id);
        }

        $assignMode = (string) $request->input('assign_mode', 'existing');

        $rules = [
            'device_id' => [
                'required',
                'integer',
                Rule::exists('devices', 'id')->where('school_id', $schoolId)->where('is_active', true),
            ],
            'media_slot' => ['required', 'integer', 'in:1,2,3'],
            'assign_mode' => ['nullable', 'string', 'in:existing,quick_create'],
            'planted_at' => ['nullable', 'date'],
        ];

        if ($assignMode === 'quick_create') {
            $rules['name'] = ['required', 'string', 'max:255'];
            $rules['plant'] = ['required', 'string', 'max:100'];
            $rules['soil_type_id'] = [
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
            ];
        } else {
            $rules['media_id'] = [
                'required',
                'integer',
                Rule::exists('media', 'id')->where('school_id', $schoolId),
            ];
        }

        $validated = $request->validate($rules, [
            'device_id.required' => 'Unit Trainer Kit wajib dipilih.',
            'device_id.exists' => 'Perangkat tidak ditemukan atau bukan milik sekolah Anda.',
            'media_slot.required' => 'Slot laci media wajib dipilih.',
            'media_slot.in' => 'Slot laci media harus berupa Media 1, Media 2, atau Media 3.',
            'media_id.required' => 'Pilih media tanam yang akan dipasang ke laci.',
            'media_id.exists' => 'Media tanam tidak ditemukan atau bukan milik sekolah Anda.',
            'name.required' => 'Nama media tanam wajib diisi.',
            'plant.required' => 'Komoditas tanaman wajib dipilih.',
        ]);

        $device = Device::where('school_id', $schoolId)
            ->where('is_active', true)
            ->findOrFail((int) $validated['device_id']);
        $mediaSlot = (int) $validated['media_slot'];
        $plantedAt = ! empty($validated['planted_at']) ? $validated['planted_at'] : null;
        $latestReading = $this->latestReadingForSchool($schoolId, (int) $device->id);

        DB::transaction(function () use ($assignMode, $validated, $schoolId, $device, $mediaSlot, $plantedAt, $latestReading, $evaluator, $user): void {
            // Lepas media sebelumnya yang menempati laci tujuan (tetap tersimpan di Daftar Media Tanam).
            Media::query()
                ->where('school_id', $schoolId)
                ->where('device_id', $device->id)
                ->where('media_slot', $mediaSlot)
                ->when($assignMode === 'existing', fn ($q) => $q->where('id', '!=', (int) $validated['media_id']))
                ->update([
                    'device_id' => null,
                    'media_slot' => null,
                ]);

            if ($assignMode === 'quick_create') {
                $soilTypeId = ! empty($validated['soil_type_id']) ? (int) $validated['soil_type_id'] : null;
                $soilType = $soilTypeId ? SoilType::forSchool($schoolId)->find($soilTypeId) : null;
                $cleanPlants = [trim((string) $validated['plant'])];
                $conditions = $evaluator->evaluate($cleanPlants, $latestReading, $soilType, $schoolId);

                Media::create([
                    'school_id' => $schoolId,
                    'name' => $validated['name'],
                    'device_id' => $device->id,
                    'media_slot' => $mediaSlot,
                    'planted_at' => $plantedAt,
                    'soil_type_id' => $soilTypeId,
                    'plants' => $cleanPlants,
                    'plants_condition' => $conditions,
                    'uploaded_by' => $user->id,
                ]);
            } else {
                $targetMedia = Media::where('school_id', $schoolId)
                    ->with('soilType')
                    ->findOrFail((int) $validated['media_id']);
                $plants = is_array($targetMedia->plants) ? array_values(array_filter($targetMedia->plants)) : [];
                $conditions = $evaluator->evaluate($plants, $latestReading, $targetMedia->soilType, $schoolId);

                $targetMedia->update([
                    'device_id' => $device->id,
                    'media_slot' => $mediaSlot,
                    'planted_at' => $plantedAt ?? $targetMedia->planted_at,
                    'plants_condition' => $conditions,
                ]);
            }
        });

        $redirectParams = $user->isSuperuser() ? ['school_id' => $schoolId] : [];

        return redirect()
            ->route('media.index', $redirectParams)
            ->with('media_tab', 'placements')
            ->with('success', "Media tanam berhasil dipasang ke {$device->code} (Media {$mediaSlot}).");
    }

    public function unassignSlot(Request $request): RedirectResponse
    {
        $this->authorize('manage', Media::class);
        $user = $request->user();
        $context = $this->resolveContext($request);

        if ($user->isSuperuser() && $request->filled('school_id')) {
            $schoolId = (int) $request->input('school_id');
        } else {
            $schoolId = (int) ($context->targetSchoolId ?? $user->school_id);
        }

        $validated = $request->validate([
            'device_id' => [
                'required',
                'integer',
                Rule::exists('devices', 'id')->where('school_id', $schoolId)->where('is_active', true),
            ],
            'media_slot' => ['required', 'integer', 'in:1,2,3'],
        ], [
            'device_id.required' => 'Perangkat Trainer Kit wajib ditentukan.',
            'device_id.exists' => 'Perangkat tidak ditemukan atau bukan milik sekolah Anda.',
            'media_slot.in' => 'Slot laci media harus berupa Media 1, Media 2, atau Media 3.',
        ]);

        $device = Device::where('school_id', $schoolId)->findOrFail((int) $validated['device_id']);
        $mediaSlot = (int) $validated['media_slot'];

        Media::query()
            ->where('school_id', $schoolId)
            ->where('device_id', $device->id)
            ->where('media_slot', $mediaSlot)
            ->update([
                'device_id' => null,
                'media_slot' => null,
            ]);

        $redirectParams = $user->isSuperuser() ? ['school_id' => $schoolId] : [];

        return redirect()
            ->route('media.index', $redirectParams)
            ->with('media_tab', 'placements')
            ->with('success', "Laci Media {$mediaSlot} pada {$device->code} telah dikosongkan. Data media tetap tersimpan di Daftar Media Tanam.");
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

    /**
     * Build per-device and per-slot (1..3) occupancy summaries for media creation/editing dropdowns.
     *
     * @param  Collection<int, Device>  $devices
     * @return array<string, array<string, mixed>>
     */
    private function buildDeviceSlotSummaries(Collection $devices, ?int $schoolId): array
    {
        if ($devices->isEmpty()) {
            return [];
        }

        $deviceIds = $devices->pluck('id')->map(fn ($id) => (int) $id)->all();

        $plots = Media::query()
            ->whereIn('device_id', $deviceIds)
            ->when($schoolId !== null, fn ($q) => $q->where('school_id', $schoolId))
            ->orderByDesc('id')
            ->get(['id', 'device_id', 'media_slot', 'name', 'plants']);

        $byDevice = $plots->groupBy('device_id');
        $summaries = [];

        foreach ($devices as $device) {
            $devPlots = $byDevice->get($device->id, collect());
            $slots = [];
            $filledCount = 0;

            foreach ([1, 2, 3] as $slotNum) {
                $slotPlots = $devPlots->where('media_slot', $slotNum);
                $latest = $slotPlots->first();

                if ($latest) {
                    $filledCount++;
                    $plantsList = is_array($latest->plants) ? array_values($latest->plants) : [];
                    $plantsSummary = implode(', ', array_slice($plantsList, 0, 2));
                    if (count($plantsList) > 2) {
                        $plantsSummary .= ' +'.(count($plantsList) - 2);
                    }

                    $slots[(string) $slotNum] = [
                        'occupied' => true,
                        'media_id' => (int) $latest->id,
                        'media_name' => (string) $latest->name,
                        'plants_summary' => $plantsSummary,
                        'count' => $slotPlots->count(),
                    ];
                } else {
                    $slots[(string) $slotNum] = [
                        'occupied' => false,
                        'media_id' => null,
                        'media_name' => null,
                        'plants_summary' => null,
                        'count' => 0,
                    ];
                }
            }

            $generalCount = $devPlots->whereNull('media_slot')->count();

            if ($filledCount === 0 && $generalCount === 0) {
                $summaryLabel = 'Kosong (0/3 laci terisi)';
            } elseif ($filledCount === 0) {
                $summaryLabel = "0/3 laci · {$generalCount} plot umum";
            } elseif ($filledCount === 3) {
                $summaryLabel = 'Penuh (3/3 laci terisi)';
            } else {
                $emptyCount = 3 - $filledCount;
                $summaryLabel = "{$filledCount}/3 laci terisi ({$emptyCount} kosong)";
            }

            $summaries[(string) $device->id] = [
                'slots' => $slots,
                'general_count' => $generalCount,
                'filled_slots_count' => $filledCount,
                'summary_label' => $summaryLabel,
            ];
        }

        return $summaries;
    }

    /**
     * Return Level-2 specific crops (plus any school custom cultivars) with their parent group loaded.
     *
     * @return Collection<int, CropType>
     */
    private function selectableCropsForSchool(?int $schoolId): Collection
    {
        return CropType::forSchool($schoolId)
            ->with('parent:id,name,category')
            ->where(function ($q): void {
                $q->whereNotNull('parent_id')
                    ->orWhere('is_global', false);
            })
            ->orderBy('name')
            ->get();
    }
}
