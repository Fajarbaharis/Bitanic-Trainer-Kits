<?php

namespace App\Services;

use App\Models\CropType;
use App\Models\Device;
use App\Models\Media;
use App\Models\SoilType;
use App\Models\TelemetryReading;

class PlantConditionEvaluator
{
    /**
     * Evaluate suitability condition for a list of plants based on soil telemetry
     * and dynamic CropType / SoilType agronomic benchmarks.
     * Guaranteed null-safe: handles empty database and missing sensors without crashing.
     *
     * @param  array<string>  $plants
     * @return array<int, array{tanaman: string, kondisi: string, status?: string, sumber_acuan?: string}>
     */
    public function evaluate(
        array $plants,
        ?TelemetryReading $reading = null,
        ?SoilType $soilType = null,
        ?int $schoolId = null
    ): array {
        if (empty($plants)) {
            return [];
        }

        // Load visible CropTypes (global + school-specific) and prefer school custom over global on exact name match
        $cropMap = $this->resolveCropMap($schoolId);

        $hasTelemetry = $reading !== null;
        $ph = $hasTelemetry ? (float) ($reading->ph ?? 6.5) : 6.5;
        $humid = $hasTelemetry ? (float) ($reading->humidity ?? 70.0) : 70.0;
        $n = $hasTelemetry ? (float) ($reading->nitrogen ?? 0.0) : 0.0;
        $p = $hasTelemetry ? (float) ($reading->phosphorus ?? 0.0) : 0.0;
        $k = $hasTelemetry ? (float) ($reading->potassium ?? 0.0) : 0.0;
        $ec = $hasTelemetry ? (float) ($reading->ec ?? 0.0) : 0.0;
        $temp = $hasTelemetry ? (float) ($reading->temperature ?? 27.0) : 27.0;

        $results = [];

        foreach ($plants as $plant) {
            $plantName = trim((string) $plant);
            if ($plantName === '') {
                continue;
            }

            $crop = $cropMap[mb_strtolower($plantName, 'UTF-8')] ?? null;
            $thresholds = $this->resolveThresholds($crop, $soilType);
            $sourceLabel = $this->resolveSourceLabel($crop, $soilType);

            if (! $hasTelemetry) {
                $soilInfo = $soilType ? " pada media {$soilType->name}" : '';
                $kondisi = "Data telemetri sensor stasiun belum tercatat{$soilInfo}. Menggunakan acuan {$sourceLabel} untuk {$plantName}: "
                    ."pH {$thresholds['ph_min']}–{$thresholds['ph_max']}, "
                    ."kelembapan {$thresholds['moisture_min']}–{$thresholds['moisture_max']}%, "
                    ."EC {$thresholds['ec_min']}–{$thresholds['ec_max']} µS/cm, "
                    ."suhu {$thresholds['temp_min']}–{$thresholds['temp_max']}°C.";

                $results[] = [
                    'tanaman' => $plantName,
                    'kondisi' => $kondisi,
                    'status' => 'pending',
                    'sumber_acuan' => $sourceLabel,
                ];

                continue;
            }

            $deviations = 0;

            if ($ph < $thresholds['ph_min']) {
                $phStatus = 'asam';
                $deviations++;
            } elseif ($ph > $thresholds['ph_max']) {
                $phStatus = 'basa';
                $deviations++;
            } else {
                $phStatus = 'ideal';
            }

            if ($humid < $thresholds['moisture_min']) {
                $humidStatus = 'kering';
                $deviations++;
            } elseif ($humid > $thresholds['moisture_max']) {
                $humidStatus = 'sangat lembap';
                $deviations++;
            } else {
                $humidStatus = 'optimal';
            }

            if ($temp < $thresholds['temp_min']) {
                $tempStatus = 'dingin';
                $deviations++;
            } elseif ($temp > $thresholds['temp_max']) {
                $tempStatus = 'panas';
                $deviations++;
            } else {
                $tempStatus = 'normal';
            }

            $ecStatus = 'ideal';
            if ($ec > 0) {
                if ($ec < $thresholds['ec_min']) {
                    $ecStatus = 'hara rendah';
                    $deviations++;
                } elseif ($ec > $thresholds['ec_max']) {
                    $ecStatus = 'kepekatan tinggi';
                    $deviations++;
                }
            }

            $overallStatus = match (true) {
                $deviations === 0 => 'optimal',
                $deviations <= 2 => 'warning',
                default => 'critical',
            };

            $soilContext = $soilType ? " [Media: {$soilType->name}]" : '';
            $kondisi = "Kondisi untuk {$plantName}{$soilContext} (acuan {$sourceLabel}): "
                ."pH {$ph} ({$phStatus}; ideal {$thresholds['ph_min']}–{$thresholds['ph_max']}), "
                ."kelembapan {$humid}% ({$humidStatus}; ideal {$thresholds['moisture_min']}–{$thresholds['moisture_max']}%), "
                ."suhu {$temp}°C ({$tempStatus}), "
                ."EC {$ec} µS/cm ({$ecStatus}). "
                ."Hara N: {$n}, P: {$p}, K: {$k} mg/kg.";

            $results[] = [
                'tanaman' => $plantName,
                'kondisi' => $kondisi,
                'status' => $overallStatus,
                'sumber_acuan' => $sourceLabel,
            ];
        }

        return $results;
    }

    /**
     * Build a lookup map of lowercase crop name => CropType, prioritizing school-specific entries.
     *
     * @return array<string, CropType>
     */
    private function resolveCropMap(?int $schoolId): array
    {
        $crops = CropType::forSchool($schoolId)->get();
        $map = [];

        foreach ($crops as $crop) {
            $key = mb_strtolower(trim($crop->name), 'UTF-8');
            if (! isset($map[$key])) {
                $map[$key] = $crop;

                continue;
            }

            // Prefer school-specific custom crop over global preset on exact name match
            if (! $crop->is_global && $schoolId && (int) $crop->school_id === $schoolId) {
                $map[$key] = $crop;
            }
        }

        return $map;
    }

    /**
     * Resolve effective agronomic thresholds from CropType, SoilType, or safe defaults.
     *
     * @return array{ph_min: float, ph_max: float, moisture_min: float, moisture_max: float, temp_min: float, temp_max: float, ec_min: float, ec_max: float}
     */
    private function resolveThresholds(?CropType $crop, ?SoilType $soilType): array
    {
        return [
            'ph_min' => (float) ($crop?->optimal_ph_min ?? $soilType?->ideal_ph_min ?? 5.5),
            'ph_max' => (float) ($crop?->optimal_ph_max ?? $soilType?->ideal_ph_max ?? 7.5),
            'moisture_min' => (float) ($crop?->optimal_moisture_min ?? $soilType?->ideal_moisture_min ?? 50.0),
            'moisture_max' => (float) ($crop?->optimal_moisture_max ?? $soilType?->ideal_moisture_max ?? 85.0),
            'temp_min' => (float) ($crop?->optimal_temp_min ?? 20.0),
            'temp_max' => (float) ($crop?->optimal_temp_max ?? 33.0),
            'ec_min' => (float) ($crop?->optimal_ec_min ?? $soilType?->ideal_ec_min ?? 1000.0),
            'ec_max' => (float) ($crop?->optimal_ec_max ?? $soilType?->ideal_ec_max ?? 2500.0),
        ];
    }

    private function resolveSourceLabel(?CropType $crop, ?SoilType $soilType): string
    {
        if ($crop) {
            return $crop->is_global ? 'Standar Nasional Tanaman' : 'Kustom Sekolah';
        }

        if ($soilType) {
            return $soilType->is_global ? 'Standar Jenis Tanah' : 'Racikan Tanah Sekolah';
        }

        return 'Estimasi Agronomi Standar';
    }

    /**
     * Resolve the latest planting media plot for a device and evaluate its crop suitability live.
     *
     * @return array{media: Media|null, total_plots: int, evaluations: array<int, array{tanaman: string, kondisi: string, status?: string, sumber_acuan?: string}>}
     */
    public function resolveForDevice(Device $device, ?TelemetryReading $latestReading = null): array
    {
        $mediaQuery = Media::with('soilType')
            ->where('device_id', $device->id)
            ->when($device->school_id, fn ($q) => $q->where('school_id', $device->school_id));

        $totalPlots = (clone $mediaQuery)->count();
        $media = (clone $mediaQuery)->latest()->first();

        $evaluations = ($media && ! empty($media->plants))
            ? $this->evaluate($media->plants, $latestReading, $media->soilType, $device->school_id)
            : [];

        return [
            'media' => $media,
            'total_plots' => $totalPlots,
            'evaluations' => $evaluations,
        ];
    }
}
