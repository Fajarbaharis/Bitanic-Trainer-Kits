<?php

namespace App\Services\Hardware;

use App\Models\ApplicationSetting;
use App\Models\TrainerKitInventory;
use Illuminate\Support\Facades\Cache;

class TrainerKitConfigService
{
    public const DEFAULT_MODEL_NAME = 'Bitanic Trainer Kit V2';

    public const DEFAULT_HARDWARE_REVISION = 'rev2.0';

    public const DEFAULT_SERIAL_PREFIX = 'Bitanic Trainer Kit V2 - ';

    public const DEFAULT_SERIAL_DIGITS = 3;

    private const CACHE_KEY = 'trainer_kit_config';

    /**
     * Get the active Trainer Kit configuration.
     *
     * @return array{
     *     model_name: string,
     *     hardware_revision: string,
     *     serial_prefix: string,
     *     serial_digits: int
     * }
     */
    public function get(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addHours(24), function () {
            $modelName = ApplicationSetting::get('trainer_kit_model_name', self::DEFAULT_MODEL_NAME);
            $hardwareRevision = ApplicationSetting::get('trainer_kit_hardware_revision', self::DEFAULT_HARDWARE_REVISION);
            $serialPrefix = ApplicationSetting::get('trainer_kit_serial_prefix', self::DEFAULT_SERIAL_PREFIX);
            $serialDigits = (int) ApplicationSetting::get('trainer_kit_serial_digits', self::DEFAULT_SERIAL_DIGITS);

            return [
                'model_name' => is_string($modelName) && trim($modelName) !== '' ? trim($modelName) : self::DEFAULT_MODEL_NAME,
                'hardware_revision' => is_string($hardwareRevision) && trim($hardwareRevision) !== '' ? trim($hardwareRevision) : self::DEFAULT_HARDWARE_REVISION,
                'serial_prefix' => is_string($serialPrefix) && trim($serialPrefix) !== '' ? $serialPrefix : self::DEFAULT_SERIAL_PREFIX,
                'serial_digits' => $serialDigits >= 2 && $serialDigits <= 6 ? $serialDigits : self::DEFAULT_SERIAL_DIGITS,
            ];
        });
    }

    /**
     * Clear the configuration cache.
     */
    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Suggest the next sequential serial number based on the active prefix & digits.
     */
    public function suggestNextSerialNumber(?string $prefix = null, ?int $digits = null): string
    {
        $config = $this->get();
        $activePrefix = $prefix !== null ? $prefix : $config['serial_prefix'];
        $activeDigits = $digits !== null ? $digits : $config['serial_digits'];

        $escapedPrefix = str_replace(['%', '_'], ['\\%', '\\_'], $activePrefix);

        $latestMatchingSerial = TrainerKitInventory::query()
            ->where('serial_number', 'LIKE', $escapedPrefix.'%')
            ->orderByDesc('id')
            ->value('serial_number');

        $nextSeq = 1;
        if ($latestMatchingSerial) {
            $suffix = substr($latestMatchingSerial, strlen($activePrefix));
            if (preg_match('/^(\d+)/', $suffix, $matches)) {
                $nextSeq = (int) $matches[1] + 1;
            }
        }

        // Safe sequence collision prevention
        do {
            $format = sprintf('%%s%%0%dd', $activeDigits);
            $candidate = sprintf($format, $activePrefix, $nextSeq);
            $exists = TrainerKitInventory::where('serial_number', $candidate)->exists();
            if ($exists) {
                $nextSeq++;
            }
        } while ($exists);

        return $candidate;
    }

    /**
     * Generate a collision-free random serial number keeping the prefix intact and only randomizing the numeric sequence.
     */
    public function generateRandomSerialNumber(?string $prefix = null, ?int $digits = null): string
    {
        $config = $this->get();
        $activePrefix = $prefix !== null ? $prefix : $config['serial_prefix'];
        $activeDigits = $digits !== null ? $digits : $config['serial_digits'];

        $min = 1;
        $max = (int) pow(10, $activeDigits) - 1;
        $format = sprintf('%%s%%0%dd', $activeDigits);

        // Try random candidates within range
        for ($attempts = 0; $attempts < 50; $attempts++) {
            $randSeq = random_int($min, $max);
            $candidate = sprintf($format, $activePrefix, $randSeq);
            if (! TrainerKitInventory::where('serial_number', $candidate)->exists()) {
                return $candidate;
            }
        }

        // If high collision in range, fallback to sequential suggestion
        return $this->suggestNextSerialNumber($activePrefix, $activeDigits);
    }
}
