<?php

namespace App\Actions\Practicum;

use App\Models\ModulePracticum;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateModulePracticumAction
{
    /**
     * Update an existing Practicum Module.
     */
    public function execute(ModulePracticum $module, User $updater, array $data): ModulePracticum
    {
        return DB::transaction(function () use ($module, $updater, $data) {
            $isSuperuser = $updater->isSuperuser();

            // Sanitize list fields
            $tujuanPembelajaran = array_values(array_filter(
                (array) ($data['tujuan_pembelajaran'] ?? []),
                fn ($item) => is_string($item) && trim($item) !== ''
            ));

            $alatBahan = array_values(array_filter(
                (array) ($data['alat_bahan'] ?? []),
                fn ($item) => is_string($item) && trim($item) !== ''
            ));

            $wiringPinout = array_values(array_filter(
                (array) ($data['wiring_pinout'] ?? []),
                fn ($item) => is_array($item) && (! empty($item['pin']) || ! empty($item['component']))
            ));

            $steps = array_values(array_filter(
                (array) ($data['steps'] ?? []),
                fn ($item) => is_array($item) && (! empty($item['title']) || ! empty($item['instruction']))
            ));

            $rubric = array_values(array_filter(
                (array) ($data['rubric'] ?? []),
                fn ($item) => is_array($item) && ! empty($item['name'])
            ));

            $lksQuestions = array_values(array_filter(
                (array) ($data['lks_questions'] ?? []),
                fn ($item) => is_array($item) && ! empty($item['question'])
            ));

            $attributes = [
                'title' => trim($data['title']),
                'subtitle' => ! empty($data['subtitle']) ? trim($data['subtitle']) : null,
                'duration_minutes' => (int) ($data['duration_minutes'] ?? $module->duration_minutes),
                'badge' => ! empty($data['badge']) ? trim($data['badge']) : $module->badge,
                'capaian_pembelajaran' => ! empty($data['capaian_pembelajaran']) ? trim($data['capaian_pembelajaran']) : null,
                'tujuan_pembelajaran' => $tujuanPembelajaran,
                'alat_bahan' => $alatBahan,
                'theory_summary' => ! empty($data['theory_summary']) ? trim($data['theory_summary']) : null,
                'wiring_pinout' => $wiringPinout,
                'steps' => $steps,
                'rubric' => $rubric,
                'lks_questions' => $lksQuestions,
            ];

            if (! empty($data['meeting_number'])) {
                $attributes['meeting_number'] = (int) $data['meeting_number'];
            }

            if (array_key_exists('pdf_path', $data)) {
                $attributes['pdf_path'] = $data['pdf_path'];
            }

            // Only superuser can change global status or school assignment
            if ($isSuperuser) {
                if (isset($data['is_global'])) {
                    $attributes['is_global'] = filter_var($data['is_global'], FILTER_VALIDATE_BOOLEAN);
                    if ($attributes['is_global']) {
                        $attributes['school_id'] = null;
                    }
                }
                if (isset($data['school_id']) && ! ($attributes['is_global'] ?? $module->is_global)) {
                    $attributes['school_id'] = $data['school_id'] ?: null;
                }
            }

            $module->update($attributes);

            return $module->fresh();
        });
    }
}
