<?php

namespace App\Services\System;

use App\Actions\Telemetry\IngestTelemetryAction;
use App\Actions\Telemetry\SimulateBatchTelemetryAction;
use App\Models\ApplicationSetting;
use App\Models\AuditLog;
use App\Models\Device;
use App\Models\TelemetryReading;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class PlatformSimulationService
{
    public const CACHE_KEY = 'platform_simulation_mode';

    private const TICK_LOCK_PREFIX = 'platform_simulation_tick_device_';

    public function __construct(
        private readonly IngestTelemetryAction $ingestAction,
        private readonly SimulateBatchTelemetryAction $batchAction,
    ) {}

    /**
     * Check whether global platform simulation mode is currently active.
     */
    public function isEnabled(): bool
    {
        return (bool) Cache::rememberForever(self::CACHE_KEY, function (): bool {
            return (bool) ApplicationSetting::get('platform_simulation_mode', false);
        });
    }

    /**
     * Summary counts of simulation vs hardware telemetry currently stored.
     *
     * @return array{enabled: bool, simulation_count: int, hardware_count: int, fixture_count: int}
     */
    public function stats(): array
    {
        return [
            'enabled' => $this->isEnabled(),
            'simulation_count' => TelemetryReading::where('provenance', 'simulation')->count(),
            'hardware_count' => TelemetryReading::where('provenance', 'hardware')->count(),
            'fixture_count' => TelemetryReading::where('provenance', 'fixture')->count(),
        ];
    }

    /**
     * Enable global simulation mode and ensure active devices have initial simulation readings.
     *
     * @return array{seeded: int}
     */
    public function enable(?User $actor = null, string $ip = '127.0.0.1'): array
    {
        ApplicationSetting::set('platform_simulation_mode', true, 'iot');
        Cache::forever(self::CACHE_KEY, true);

        $activeDevices = Device::where('is_active', true)->get();
        if ($activeDevices->isEmpty()) {
            $activeDevices = Device::all();
        }

        $seededCount = 0;
        if ($activeDevices->isNotEmpty()) {
            $batchCount = min(max($activeDevices->count() * 2, 4), 12);
            $seededCount = $this->batchAction->execute($activeDevices, $batchCount);
        }

        AuditLog::create([
            'school_id' => null,
            'user_id' => $actor?->id,
            'actor_name' => $actor?->name ?? 'System',
            'actor_role' => $actor?->role ?? 'superuser',
            'action' => 'platform.simulation_enabled',
            'target_type' => 'application_setting',
            'target_id' => 'platform_simulation_mode',
            'diff' => [
                'enabled' => true,
                'seeded_readings' => $seededCount,
                'devices_targeted' => $activeDevices->count(),
            ],
            'correlation_id' => (string) Str::uuid(),
            'details' => "Mengaktifkan Mode Simulasi Global Platform ({$seededCount} data simulasi awal dibuat).",
            'ip_address' => $ip,
        ]);

        return ['seeded' => $seededCount];
    }

    /**
     * Disable global simulation mode and delete ONLY simulation telemetry readings.
     * Hardware and fixture rows remain untouched (never TRUNCATE).
     *
     * @return array{deleted_readings: int}
     */
    public function disable(?User $actor = null, string $ip = '127.0.0.1'): array
    {
        ApplicationSetting::set('platform_simulation_mode', false, 'iot');
        Cache::forever(self::CACHE_KEY, false);

        $deletedCount = (int) TelemetryReading::where('provenance', 'simulation')->delete();

        // Clear simulated actuator states and per-device tick locks cleanly without touching last_seen_at
        Device::whereNotNull('relays_state')->update(['relays_state' => null]);
        Device::pluck('id')->each(function (int $deviceId): void {
            Cache::forget(self::TICK_LOCK_PREFIX.$deviceId);
        });

        AuditLog::create([
            'school_id' => null,
            'user_id' => $actor?->id,
            'actor_name' => $actor?->name ?? 'System',
            'actor_role' => $actor?->role ?? 'superuser',
            'action' => 'platform.simulation_disabled',
            'target_type' => 'application_setting',
            'target_id' => 'platform_simulation_mode',
            'diff' => [
                'enabled' => false,
                'deleted_simulation_readings' => $deletedCount,
            ],
            'correlation_id' => (string) Str::uuid(),
            'details' => "Mematikan Mode Simulasi Global Platform dan membersihkan {$deletedCount} baris telemetri simulasi.",
            'ip_address' => $ip,
        ]);

        return ['deleted_readings' => $deletedCount];
    }

    /**
     * Generate a realistic smoothly-drifting simulation reading when due.
     * Invariant: provenance='simulation' never updates devices.last_seen_at.
     */
    public function tickDeviceIfDue(Device $device, int $cooldownSeconds = 28): ?TelemetryReading
    {
        if (! $this->isEnabled() || ! $device->is_active) {
            return null;
        }

        if (! Cache::add(self::TICK_LOCK_PREFIX.$device->id, true, $cooldownSeconds)) {
            return null;
        }

        $previous = TelemetryReading::where('device_id', $device->id)
            ->where('provenance', 'simulation')
            ->latest('recorded_at')
            ->first();

        $relays = (array) ($device->relays_state ?? []);
        $pumpActive = ! empty($relays['waterPump']) || ! empty($relays['irrigationPump']);

        $drift = static function (?float $prev, float $default, float $step, float $min, float $max, int $precision = 1): float {
            $base = $prev ?? $default;
            $delta = (mt_rand(-10, 10) / 10) * $step;
            $next = max($min, min($max, $base + $delta));

            return round($next, $precision);
        };

        $payload = [
            'soilrs485' => [
                'Ph' => $drift($previous?->ph !== null ? (float) $previous->ph : null, 6.5, 0.1, 5.7, 7.2, 1),
                'Humidity' => $drift(
                    $previous?->humidity !== null ? (float) $previous->humidity : null,
                    $pumpActive ? 62.0 : 54.0,
                    $pumpActive ? 2.2 : 1.5,
                    38.0,
                    75.0,
                    1
                ),
                'Ec' => (int) $drift($previous?->ec !== null ? (float) $previous->ec : null, 1450, 45, 950, 2100, 0),
                'Temperature' => $drift($previous?->temperature !== null ? (float) $previous->temperature : null, 25.8, 0.3, 22.5, 30.5, 1),
                'Nitrogen' => (int) $drift($previous?->nitrogen !== null ? (float) $previous->nitrogen : null, 88, 5, 45, 140, 0),
                'Phosporus' => (int) $drift($previous?->phosphorus !== null ? (float) $previous->phosphorus : null, 52, 3, 25, 85, 0),
                'Kalium' => (int) $drift($previous?->potassium !== null ? (float) $previous->potassium : null, 165, 8, 95, 240, 0),
                'FlowRate' => $pumpActive
                    ? $drift($previous?->flow_rate !== null ? (float) $previous->flow_rate : null, 2.4, 0.3, 1.4, 3.8, 1)
                    : round(mt_rand(0, 2) / 10, 1),
            ],
        ];

        return $this->ingestAction->execute($device, $payload, provenance: 'simulation');
    }

    /**
     * Generate simulation readings for all active devices when global simulation mode is enabled.
     */
    public function tickAllActiveDevices(int $cooldownSeconds = 28): int
    {
        if (! $this->isEnabled()) {
            return 0;
        }

        $generated = 0;
        Device::where('is_active', true)->each(function (Device $device) use ($cooldownSeconds, &$generated): void {
            if ($this->tickDeviceIfDue($device, $cooldownSeconds) !== null) {
                $generated++;
            }
        });

        return $generated;
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
