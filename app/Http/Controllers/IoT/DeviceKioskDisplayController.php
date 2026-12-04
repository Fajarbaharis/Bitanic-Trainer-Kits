<?php

namespace App\Http\Controllers\IoT;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Media;
use App\Models\TelemetryReading;
use App\Services\Academic\ScheduleContextResolver;
use App\Services\Hardware\DeviceAvailabilityResolver;
use App\Services\PlantConditionEvaluator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeviceKioskDisplayController extends Controller
{
    public function show(
        Request $request,
        Device $device,
        DeviceAvailabilityResolver $availabilityResolver,
        ScheduleContextResolver $scheduleResolver,
        PlantConditionEvaluator $evaluator
    ): View {
        $this->authorizeKioskRequest($request, $device);

        $device->load(['school:id,name', 'latestReading']);
        $intervalSeconds = max(5, min(60, (int) $request->query('interval', 10)));

        $readings = $device->telemetryReadings()
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->limit(60)
            ->get()
            ->reverse()
            ->values();

        $latestReading = $readings->last() ?? $device->latestReading;
        $payload = $this->buildSnapshotPayload(
            $device,
            $latestReading,
            $availabilityResolver,
            $scheduleResolver,
            $evaluator
        );

        return view('pages.iot.kiosk', [
            'device' => $device,
            'kioskToken' => (string) $request->query('token', ''),
            'intervalSeconds' => $intervalSeconds,
            'initialPayload' => $payload,
            'initialReadings' => $readings->map(fn (TelemetryReading $r) => $this->formatReadingPoint($r))->values()->all(),
        ]);
    }

    public function telemetry(
        Request $request,
        Device $device,
        DeviceAvailabilityResolver $availabilityResolver,
        ScheduleContextResolver $scheduleResolver,
        PlantConditionEvaluator $evaluator
    ): JsonResponse {
        $this->authorizeKioskRequest($request, $device);

        $device->loadMissing('school:id,name');
        $afterId = max(0, (int) $request->query('after_id', 0));

        /** @var TelemetryReading|null $latestReading */
        $latestReading = $device->telemetryReadings()
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();

        $isOnline = $availabilityResolver->isOnline($device);
        $lastSeenHuman = $device->last_seen_at ? $device->last_seen_at->diffForHumans() : 'Belum ada transmisi';

        if ($afterId > 0 && (! $latestReading || (int) $latestReading->id <= $afterId)) {
            return response()->json([
                'has_new' => false,
                'is_online' => $isOnline,
                'last_seen_human' => $lastSeenHuman,
                'active_media_slot' => $device->active_media_slot ? (int) $device->active_media_slot : null,
                'server_time' => now()->format('H:i:s'),
            ]);
        }

        $newReadingsQuery = $device->telemetryReadings()->orderBy('recorded_at')->orderBy('id');
        if ($afterId > 0) {
            $newReadings = $newReadingsQuery->where('id', '>', $afterId)->limit(60)->get();
        } else {
            $newReadings = $device->telemetryReadings()
                ->orderByDesc('recorded_at')
                ->orderByDesc('id')
                ->limit(60)
                ->get()
                ->reverse()
                ->values();
        }

        $payload = $this->buildSnapshotPayload(
            $device,
            $latestReading,
            $availabilityResolver,
            $scheduleResolver,
            $evaluator
        );

        return response()->json([
            'has_new' => true,
            'is_online' => $payload['is_online'],
            'last_seen_human' => $payload['last_seen_human'],
            'active_media_slot' => $payload['active_media_slot'],
            'server_time' => now()->format('H:i:s'),
            'latest' => $payload['latest'],
            'slots' => $payload['slots'],
            'evaluation' => $payload['evaluation'],
            'readings' => $newReadings->map(fn (TelemetryReading $r) => $this->formatReadingPoint($r))->values()->all(),
        ]);
    }

    private function authorizeKioskRequest(Request $request, Device $device): void
    {
        if (! $device->is_active || empty($device->kiosk_token)) {
            abort(403, 'Layar kiosk tidak tersedia atau perangkat sedang nonaktif.');
        }

        $providedToken = (string) $request->query('token', '');
        if ($providedToken === '' || ! hash_equals((string) $device->kiosk_token, $providedToken)) {
            abort(403, 'Token layar kiosk tidak valid.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSnapshotPayload(
        Device $device,
        ?TelemetryReading $latestReading,
        DeviceAvailabilityResolver $availabilityResolver,
        ScheduleContextResolver $scheduleResolver,
        PlantConditionEvaluator $evaluator
    ): array {
        $activeSchedule = $scheduleResolver
            ->findActiveMapForDevices(collect([$device->id]), $device->school_id)
            ->get($device->id);

        $activeSensorSlot = $device->active_media_slot ? (int) $device->active_media_slot : null;
        $slots = [];
        $activeProbedMedia = null;

        foreach ([1, 2, 3] as $slotNumber) {
            $resolved = $evaluator->resolveActiveMediaForDevice($device, $activeSchedule, $slotNumber);
            /** @var Media|null $slotMedia */
            $slotMedia = $resolved['media'];
            $isProbed = $activeSensorSlot === $slotNumber;

            if ($isProbed && $slotMedia) {
                $activeProbedMedia = $slotMedia;
            }

            $slots[] = [
                'slot' => $slotNumber,
                'occupied' => (bool) $slotMedia,
                'media_name' => $slotMedia?->name,
                'primary_plant' => $slotMedia?->primary_plant_name ?? ($slotMedia ? 'Uji Substrat (Tanpa Tanaman)' : null),
                'soil_name' => $slotMedia?->soilType?->name,
                'is_sensor_probed' => $isProbed,
            ];
        }

        $evaluationSummary = null;
        if ($activeProbedMedia && $latestReading) {
            $conds = $evaluator->evaluateMedia($activeProbedMedia, $latestReading);
            $first = is_array($conds) && ! empty($conds) ? $conds[0] : null;
            if ($first) {
                $evaluationSummary = [
                    'status' => $first['status'] ?? 'optimal',
                    'label' => $first['kondisi'] ?? 'Optimal',
                    'target_name' => $activeProbedMedia->primary_plant_name ?? ($activeProbedMedia->soilType?->name ?? $activeProbedMedia->name),
                ];
            }
        }

        return [
            'is_online' => $availabilityResolver->isOnline($device),
            'last_seen_human' => $device->last_seen_at ? $device->last_seen_at->diffForHumans() : 'Belum ada transmisi',
            'active_media_slot' => $activeSensorSlot,
            'latest' => $latestReading ? $this->formatReadingPoint($latestReading) : null,
            'slots' => $slots,
            'evaluation' => $evaluationSummary,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatReadingPoint(TelemetryReading $reading): array
    {
        return [
            'id' => (int) $reading->id,
            'recorded_at' => $reading->recorded_at?->toIso8601String(),
            'time_label' => $reading->recorded_at?->format('H:i:s') ?? '—',
            'ph' => $reading->ph !== null ? round((float) $reading->ph, 2) : null,
            'moisture' => $reading->moisture !== null ? round((float) $reading->moisture, 1) : null,
            'ec' => $reading->ec !== null ? round((float) $reading->ec, 0) : null,
            'temperature' => $reading->temperature !== null ? round((float) $reading->temperature, 1) : null,
            'n' => $reading->n !== null ? round((float) $reading->n, 0) : null,
            'p' => $reading->p !== null ? round((float) $reading->p, 0) : null,
            'k' => $reading->k !== null ? round((float) $reading->k, 0) : null,
            'provenance' => (string) ($reading->provenance ?? 'hardware'),
        ];
    }
}
