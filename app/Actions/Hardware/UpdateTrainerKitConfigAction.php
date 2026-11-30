<?php

namespace App\Actions\Hardware;

use App\Models\ApplicationSetting;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Hardware\TrainerKitConfigService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UpdateTrainerKitConfigAction
{
    public function __construct(
        protected TrainerKitConfigService $configService
    ) {}

    /**
     * Update the trainer kit hardware and serial defaults.
     *
     * @param array{
     *     model_name?: string|null,
     *     hardware_revision?: string|null,
     *     serial_prefix?: string|null,
     *     serial_digits?: int|null,
     *     reset_to_default?: bool|null,
     * } $data
     * @return array{
     *     model_name: string,
     *     hardware_revision: string,
     *     serial_prefix: string,
     *     serial_digits: int
     * }
     */
    public function execute(array $data, ?User $actor = null, ?string $ipAddress = null): array
    {
        $actor = $actor ?? Auth::user();

        if (! empty($data['reset_to_default'])) {
            ApplicationSetting::set('trainer_kit_model_name', TrainerKitConfigService::DEFAULT_MODEL_NAME, 'hardware');
            ApplicationSetting::set('trainer_kit_hardware_revision', TrainerKitConfigService::DEFAULT_HARDWARE_REVISION, 'hardware');
            ApplicationSetting::set('trainer_kit_serial_prefix', TrainerKitConfigService::DEFAULT_SERIAL_PREFIX, 'hardware');
            ApplicationSetting::set('trainer_kit_serial_digits', TrainerKitConfigService::DEFAULT_SERIAL_DIGITS, 'hardware');

            $this->configService->clearCache();

            AuditLog::create([
                'school_id' => null,
                'user_id' => $actor?->id,
                'actor_name' => $actor?->name ?? 'Super Administrator',
                'actor_role' => $actor?->role ?? 'superuser',
                'action' => 'inventory.config_reset',
                'target_type' => 'trainer_kit_config',
                'target_id' => 'global',
                'diff' => [
                    'model_name' => TrainerKitConfigService::DEFAULT_MODEL_NAME,
                    'hardware_revision' => TrainerKitConfigService::DEFAULT_HARDWARE_REVISION,
                    'serial_prefix' => TrainerKitConfigService::DEFAULT_SERIAL_PREFIX,
                    'serial_digits' => TrainerKitConfigService::DEFAULT_SERIAL_DIGITS,
                ],
                'correlation_id' => (string) Str::uuid(),
                'details' => 'Mereset konfigurasi default nomor seri dan model Trainer Kit ke standar pabrik.',
                'ip_address' => $ipAddress,
            ]);

            return $this->configService->get();
        }

        $modelName = trim((string) ($data['model_name'] ?? ''));
        $hardwareRevision = trim((string) ($data['hardware_revision'] ?? ''));
        $serialPrefix = (string) ($data['serial_prefix'] ?? '');
        $serialDigits = (int) ($data['serial_digits'] ?? TrainerKitConfigService::DEFAULT_SERIAL_DIGITS);

        if ($modelName === '') {
            throw ValidationException::withMessages([
                'model_name' => 'Nama model bawaan wajib diisi.',
            ]);
        }

        if ($hardwareRevision === '') {
            throw ValidationException::withMessages([
                'hardware_revision' => 'Revisi hardware bawaan wajib diisi.',
            ]);
        }

        if ($serialPrefix === '') {
            throw ValidationException::withMessages([
                'serial_prefix' => 'Prefiks nomor seri tidak boleh kosong.',
            ]);
        }

        if ($serialDigits < 2 || $serialDigits > 6) {
            throw ValidationException::withMessages([
                'serial_digits' => 'Jumlah digit urutan nomor seri harus antara 2 hingga 6 digit.',
            ]);
        }

        $before = $this->configService->get();

        ApplicationSetting::set('trainer_kit_model_name', $modelName, 'hardware');
        ApplicationSetting::set('trainer_kit_hardware_revision', $hardwareRevision, 'hardware');
        ApplicationSetting::set('trainer_kit_serial_prefix', $serialPrefix, 'hardware');
        ApplicationSetting::set('trainer_kit_serial_digits', $serialDigits, 'hardware');

        $this->configService->clearCache();
        $after = $this->configService->get();

        AuditLog::create([
            'school_id' => null,
            'user_id' => $actor?->id,
            'actor_name' => $actor?->name ?? 'Super Administrator',
            'actor_role' => $actor?->role ?? 'superuser',
            'action' => 'inventory.config_updated',
            'target_type' => 'trainer_kit_config',
            'target_id' => 'global',
            'diff' => [
                'before' => $before,
                'after' => $after,
            ],
            'correlation_id' => (string) Str::uuid(),
            'details' => "Memperbarui konfigurasi nomor seri & model Trainer Kit: Model='{$modelName}', Rev='{$hardwareRevision}', Prefix='{$serialPrefix}' ({$serialDigits} digit).",
            'ip_address' => $ipAddress,
        ]);

        return $after;
    }
}
