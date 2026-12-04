<?php

namespace App\Http\Controllers\IoT;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\School;
use App\Models\TelemetryReading;
use App\Services\Academic\ScheduleContextResolver;
use App\Services\Agronomy\AgronomicThresholdResolver;
use App\Services\Hardware\DeviceAvailabilityResolver;
use App\Services\PlantConditionEvaluator;
use App\Services\Tenancy\SchoolContextResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IotMonitoringController extends Controller
{
    /**
     * Display the real-time vocational IoT workstation (7-in-1 Modbus & Relay Controls).
     */
    public function index(
        Request $request,
        DeviceAvailabilityResolver $resolver,
        AgronomicThresholdResolver $thresholdResolver,
        SchoolContextResolver $contextResolver,
        PlantConditionEvaluator $plantEvaluator,
        ScheduleContextResolver $scheduleResolver
    ): View {
        $deviceId = $request->query('device_id');
        $user = $request->user();
        $context = $contextResolver->resolve($request, $user);
        $targetSchoolId = $context->targetSchoolId;
        $isSuperuser = $context->isSuperuser;
        $schoolId = $user?->school_id;

        $query = Device::query()
            ->when($targetSchoolId, fn ($q) => $q->where('school_id', $targetSchoolId));

        $allRawDevices = (clone $query)->orderBy('code')->get();
        $allDevices = $resolver->applyToCollection($allRawDevices);
        $activeSchedulesByDeviceId = $scheduleResolver->findActiveMapForDevices(
            $allDevices->pluck('id'),
            $targetSchoolId
        );

        $studentRecommendedSchedule = null;
        if ($user && $user->isSiswa()) {
            $studentRecommendedSchedule = $scheduleResolver->findBestTodayForStudent($user);
        }

        if ($deviceId) {
            $activeDevice = (clone $query)->where(function ($q) use ($deviceId) {
                $q->where('id', $deviceId)->orWhere('code', $deviceId);
            })->first();
        } elseif ($studentRecommendedSchedule?->device_id) {
            $activeDevice = (clone $query)->where('id', $studentRecommendedSchedule->device_id)->first()
                ?? (clone $query)->where('is_active', true)->first();
        } else {
            $activeDevice = (clone $query)->where('is_active', true)->first();
        }

        // Fallback: first active device, or first device, or null if no devices exist
        if (! $activeDevice) {
            $activeDevice = (clone $query)->where('is_active', true)->first() ?? (clone $query)->first();
        }

        $activeDeviceSchedule = $activeDevice
            ? ($activeSchedulesByDeviceId->get($activeDevice->id)
                ?? $scheduleResolver->findActiveNowForDevice($activeDevice->id, $activeDevice->school_id))
            : null;

        $requestedSlotRaw = $request->query('media_slot');
        $requestedSlot = in_array((string) $requestedSlotRaw, ['1', '2', '3'], true) ? (int) $requestedSlotRaw : null;
        $selectedMediaSlot = $requestedSlot ?? $activeDeviceSchedule?->media_slot ?? $activeDevice?->active_media_slot;

        if ($activeDevice) {
            $activeDevice = $resolver->applyToDevice($activeDevice);
            $isDeviceOnline = (bool) $activeDevice->is_online;

            $slotHasTaggedReadings = $requestedSlot !== null
                && TelemetryReading::where('device_id', $activeDevice->id)
                    ->where('media_slot', $requestedSlot)
                    ->exists();

            $readingScope = TelemetryReading::where('device_id', $activeDevice->id)
                ->when($slotHasTaggedReadings, fn ($q) => $q->where('media_slot', $requestedSlot));

            $latest = (clone $readingScope)->latest('recorded_at')->first();
            $recentReadings = (clone $readingScope)
                ->latest('recorded_at')
                ->take(8)
                ->get();
        } else {
            $isDeviceOnline = false;
            $slotHasTaggedReadings = false;
            $latest = null;
            $recentReadings = collect();
        }

        $freshTimeout = $activeDevice ? $resolver->getTimeoutSeconds($activeDevice) : 900;
        $isTelemetryFresh = $latest && $latest->recorded_at
            && $latest->recorded_at->greaterThanOrEqualTo(now()->subSeconds($freshTimeout));

        $isLive = (bool) ($isDeviceOnline && $isTelemetryFresh && $latest?->isHardware());
        $hasTelemetry = $latest !== null;

        $t = [
            'nitrogen' => $latest ? (float) $latest->nitrogen : null,
            'phosphorus' => $latest ? (float) $latest->phosphorus : null,
            'potassium' => $latest ? (float) $latest->potassium : null,
            'ph' => $latest ? (float) $latest->ph : null,
            'ec' => $latest ? (float) $latest->ec : null,
            'temperature' => $latest ? (float) $latest->temperature : null,
            'humidity' => $latest ? (float) $latest->humidity : null,
            'flow_rate' => $latest ? (float) $latest->flow_rate : null,
            'recorded_at' => $latest?->recorded_at?->diffForHumans() ?? 'Belum Ada Transmisi Data',
            'has_telemetry' => $hasTelemetry,
            'is_live' => $isLive,
            'is_fresh' => $isTelemetryFresh,
            'is_online' => $isDeviceOnline,
            'provenance' => $latest?->provenance,
            'provenance_label' => $latest?->provenance ? match ($latest->provenance) {
                'hardware' => 'Hardware',
                'simulation' => 'Simulasi',
                'fixture' => 'Fixture / Data Uji',
                default => 'Tidak Diketahui',
            } : null,
        ];

        $mediaContext = $activeDevice
            ? $plantEvaluator->resolveForDevice($activeDevice, $latest, $activeDeviceSchedule, $selectedMediaSlot)
            : ['media' => null, 'total_plots' => 0, 'evaluations' => [], 'resolution_mode' => null];

        $mediaSlotContexts = $activeDevice
            ? $plantEvaluator->resolveSlotContextsForDevice($activeDevice, $activeDeviceSchedule)
            : [];

        $effectiveMediaSlot = $selectedMediaSlot ?? $mediaContext['media']?->media_slot;

        // Resolve authoritative contextual thresholds (CropType > SoilType > SchoolSetting > Defaults)
        $thresholdSchoolId = $activeDevice?->school_id ?? ($isSuperuser ? $targetSchoolId : ($schoolId ?? School::query()->where('status', 'active')->orderBy('id')->value('id')));
        $thresholds = $thresholdResolver->resolveForContext($thresholdSchoolId, $mediaContext['media']);
        $thresholdSource = $thresholdResolver->describeContextSource($thresholdSchoolId, $mediaContext['media']);
        $evaluations = $thresholdResolver->evaluateAll($t, $thresholds);

        // Dynamic anomaly alerts are evaluated only when actual telemetry exists.
        $alerts = [];
        if ($isLive) {
            if ($t['ph'] !== null && $t['ph'] < ($thresholds['ph']['critical_low'] ?? 5.5)) {
                $alerts[] = [
                    'id' => 'alert-ph',
                    'severity' => 'critical',
                    'title' => 'Kemasaman Tanah Masam Ekstrem',
                    'value' => number_format($t['ph'], 2).' pH',
                    'threshold' => 'Ideal: '.$thresholds['ph']['ideal_min'].' – '.$thresholds['ph']['ideal_max'].' pH',
                    'message' => 'Tingkat kemasaman tanah berada di bawah batas toleransi hortikultura, menghambat penyerapan unsur fosfor.',
                    'agronomic_action' => 'Aplikasi kapur pertanian / dolomit dengan dosis 50 gr/m² dan hentikan pupuk berbasis amonium.',
                ];
            }
            if ($t['humidity'] !== null && $t['humidity'] < ($thresholds['moisture']['critical_low'] ?? 30.0)) {
                $alerts[] = [
                    'id' => 'alert-moisture',
                    'severity' => 'critical',
                    'title' => 'Kelembapan Tanah Rendah (Titik Layu)',
                    'value' => number_format($t['humidity'], 1).'%',
                    'threshold' => 'Ideal: '.$thresholds['moisture']['ideal_min'].' – '.$thresholds['moisture']['ideal_max'].'%',
                    'message' => 'Tanah mendekati titik layu permanen. Tanaman berisiko dehidrasi seluler dalam beberapa jam.',
                    'agronomic_action' => 'Aktifkan pompa irigasi tetes segera selama 15 menit pada bedengan uji.',
                ];
            }
            if ($t['ec'] !== null && $t['ec'] > ($thresholds['ec']['ideal_max'] ?? 2200)) {
                $alerts[] = [
                    'id' => 'alert-ec',
                    'severity' => 'warning',
                    'title' => 'Salinitas Nutrisi Tanah Tinggi',
                    'value' => number_format($t['ec'], 0).' µS/cm',
                    'threshold' => 'Ideal: '.$thresholds['ec']['ideal_min'].' – '.$thresholds['ec']['ideal_max'].' µS/cm',
                    'message' => 'Konsentrasi garam larut pupuk berlebih, berisiko menyebabkan plasmolisis perakaran.',
                    'agronomic_action' => 'Lakukan pembilasan air murni (leaching) tanpa penambahan pekatan pupuk.',
                ];
            }
        }

        // Soil Health Index (null if no telemetry received)
        $healthScore = $thresholdResolver->calculateHealthScore($t, $thresholds, $isLive);

        // Summary counts for strip inspection
        $normalCount = 0;
        $warningCount = 0;
        if ($hasTelemetry) {
            foreach ($evaluations as $key => $eval) {
                $readingVal = match ($key) {
                    'ph' => $t['ph'],
                    'moisture' => $t['humidity'],
                    'ec' => $t['ec'],
                    'temperature' => $t['temperature'],
                    'nitrogen' => $t['nitrogen'],
                    'phosphorus' => $t['phosphorus'],
                    'potassium' => $t['potassium'],
                    default => null,
                };
                if ($readingVal !== null) {
                    $eval['is_optimal'] ? $normalCount++ : $warningCount++;
                }
            }
        }

        $relaysState = (array) ($activeDevice?->relays_state ?? []);
        $activeActuatorsCount = count(array_filter($relaysState, fn ($v) => (bool) $v));

        $chartReadings = $activeDevice
            ? TelemetryReading::where('device_id', $activeDevice->id)
                ->when($slotHasTaggedReadings, fn ($q) => $q->where('media_slot', $requestedSlot))
                ->latest('recorded_at')
                ->take(30)
                ->get()
                ->reverse()
                ->values()
            : collect();

        $chartData = [
            'ph' => [
                'values' => $chartReadings->map(fn ($r) => ['x' => $r->recorded_at?->toIso8601String(), 'y' => $r->ph !== null ? (float) $r->ph : null])->all(),
            ],
            'moisture' => [
                'values' => $chartReadings->map(fn ($r) => ['x' => $r->recorded_at?->toIso8601String(), 'y' => $r->humidity !== null ? (float) $r->humidity : null])->all(),
            ],
            'humidity' => [
                'values' => $chartReadings->map(fn ($r) => ['x' => $r->recorded_at?->toIso8601String(), 'y' => $r->humidity !== null ? (float) $r->humidity : null])->all(),
            ],
            'ec' => [
                'values' => $chartReadings->map(fn ($r) => ['x' => $r->recorded_at?->toIso8601String(), 'y' => $r->ec !== null ? (float) $r->ec : null])->all(),
            ],
            'nitrogen' => [
                'values' => $chartReadings->map(fn ($r) => ['x' => $r->recorded_at?->toIso8601String(), 'y' => $r->nitrogen !== null ? (float) $r->nitrogen : null])->all(),
            ],
            'phosphorus' => [
                'values' => $chartReadings->map(fn ($r) => ['x' => $r->recorded_at?->toIso8601String(), 'y' => $r->phosphorus !== null ? (float) $r->phosphorus : null])->all(),
            ],
            'potassium' => [
                'values' => $chartReadings->map(fn ($r) => ['x' => $r->recorded_at?->toIso8601String(), 'y' => $r->potassium !== null ? (float) $r->potassium : null])->all(),
            ],
            'temperature' => [
                'values' => $chartReadings->map(fn ($r) => ['x' => $r->recorded_at?->toIso8601String(), 'y' => $r->temperature !== null ? (float) $r->temperature : null])->all(),
            ],
            'flow_rate' => [
                'values' => $chartReadings->map(fn ($r) => ['x' => $r->recorded_at?->toIso8601String(), 'y' => $r->flow_rate !== null ? (float) $r->flow_rate : null])->all(),
            ],
        ];

        return view('pages.iot.monitoring', [
            'activeDevice' => $activeDevice,
            'devices' => $allDevices,
            'telemetry' => $t,
            'alerts' => $alerts,
            'criticalAlertsCount' => count(array_filter($alerts, fn ($a) => $a['severity'] === 'critical')),
            'healthScore' => $healthScore,
            'recentReadings' => $recentReadings,
            'normalParamsCount' => $normalCount,
            'warningParamsCount' => $warningCount,
            'activeActuatorsCount' => $activeActuatorsCount,
            'chartData' => $chartData,
            'thresholds' => $thresholds,
            'thresholdSource' => $thresholdSource,
            'evaluations' => $evaluations,
            'activeMedia' => $mediaContext['media'],
            'deviceMediasCount' => $mediaContext['total_plots'],
            'mediaEvaluations' => $mediaContext['evaluations'],
            'mediaResolutionMode' => $mediaContext['resolution_mode'] ?? null,
            'selectedMediaSlot' => $effectiveMediaSlot,
            'mediaSlotContexts' => $mediaSlotContexts,
            'selectedSchoolId' => $context->selectedSchoolId,
            'activeDeviceSchedule' => $activeDeviceSchedule,
            'activeSchedulesByDeviceId' => $activeSchedulesByDeviceId,
            'studentRecommendedSchedule' => $studentRecommendedSchedule,
        ]);
    }

    /**
     * API to toggle hardware trainer kit actuator relays.
     */
    public function toggleRelay(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_id' => 'nullable',
            'relay_key' => 'required|string|in:waterPump,irrigationPump,fertigationValve,mistingFan',
            'state' => 'required|boolean',
        ]);

        $device = ! empty($validated['device_id']) ? Device::find($validated['device_id']) : null;
        $currentState = $device ? ($device->relays_state[$validated['relay_key']] ?? false) : false;

        // In the current phase, hardware MQTT/Modbus transport is simulated and ESP32 physical ACK is not wired.
        // To maintain data truthfulness, do not mutate relays_state in the database without physical hardware acknowledgement.
        return response()->json([
            'success' => false,
            'is_simulation' => true,
            'hardware_ack' => false,
            'relay_key' => $validated['relay_key'],
            'state' => $currentState,
            'message' => 'Gagal mengubah aktuator '.$validated['relay_key'].': Belum ada konfirmasi ACK fisik dari Trainer Kit ESP32.',
        ], 503);
    }
}
