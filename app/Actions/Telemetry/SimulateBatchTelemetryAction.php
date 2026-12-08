<?php

namespace App\Actions\Telemetry;

use App\Models\Device;
use Illuminate\Support\Collection;

class SimulateBatchTelemetryAction
{
    public function __construct(
        private readonly IngestTelemetryAction $ingestAction,
    ) {}

    /**
     * Generate a batch of realistic 7-in-1 sensor readings with 'simulation' provenance.
     *
     * Invariant: IngestTelemetryAction with provenance='simulation' never updates devices.last_seen_at.
     *
     * @param  Collection<int, Device>  $devices
     */
    public function execute(Collection $devices, int $count = 10): int
    {
        if ($devices->isEmpty() || $count <= 0) {
            return 0;
        }

        $created = 0;

        for ($i = 0; $i < $count; $i++) {
            $device = $devices->random();
            $isAnomaly = ($i % 4 === 1);

            if ($isAnomaly) {
                $payload = [
                    'soilrs485' => [
                        'Ph' => round(mt_rand(41, 49) / 10, 1),
                        'Ec' => mt_rand(2550, 3200),
                        'Humidity' => round(mt_rand(240, 340) / 10, 1),
                        'Temperature' => round(mt_rand(330, 375) / 10, 1),
                        'Nitrogen' => mt_rand(10, 25),
                        'Phosporus' => mt_rand(8, 18),
                        'Kalium' => mt_rand(25, 55),
                        'FlowRate' => round(mt_rand(0, 15) / 10, 1),
                    ],
                ];
            } else {
                $payload = [
                    'soilrs485' => [
                        'Ph' => round(mt_rand(61, 69) / 10, 1),
                        'Ec' => mt_rand(1200, 1850),
                        'Humidity' => round(mt_rand(480, 630) / 10, 1),
                        'Temperature' => round(mt_rand(235, 275) / 10, 1),
                        'Nitrogen' => mt_rand(65, 120),
                        'Phosporus' => mt_rand(35, 75),
                        'Kalium' => mt_rand(120, 210),
                        'FlowRate' => round(mt_rand(12, 35) / 10, 1),
                    ],
                ];
            }

            $this->ingestAction->execute($device, $payload, provenance: 'simulation');
            $created++;
        }

        return $created;
    }
}
