<?php

namespace App\Actions\Practicum;

use App\Models\ModulePracticum;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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
                array_map(fn ($item) => is_string($item) ? trim($item) : '', (array) ($data['tujuan_pembelajaran'] ?? [])),
                fn ($item) => $item !== ''
            ));

            $alatBahan = array_values(array_filter(
                array_map(fn ($item) => is_string($item) ? trim($item) : '', (array) ($data['alat_bahan'] ?? [])),
                fn ($item) => $item !== ''
            ));

            $safetyChecklist = array_values(array_filter(
                array_map(fn ($item) => is_string($item) ? trim($item) : '', (array) ($data['safety_checklist'] ?? [])),
                fn ($item) => $item !== ''
            ));

            $wiringPinout = array_values(array_filter(
                (array) ($data['wiring_pinout'] ?? []),
                fn ($item) => is_array($item) && (
                    trim((string) ($item['pin'] ?? '')) !== ''
                    || trim((string) ($item['port'] ?? '')) !== ''
                    || trim((string) ($item['component'] ?? '')) !== ''
                )
            ));

            $rawSteps = array_values(array_filter(
                (array) ($data['steps'] ?? []),
                fn ($item) => (is_array($item) && (trim((string) ($item['title'] ?? '')) !== '' || trim((string) ($item['instruction'] ?? '')) !== ''))
                    || (is_string($item) && trim($item) !== '')
            ));
            $steps = array_map(function ($item, int $idx) {
                if (is_string($item)) {
                    return [
                        'stepNumber' => $idx + 1,
                        'title' => trim($item),
                        'instruction' => '',
                    ];
                }

                return [
                    'stepNumber' => $idx + 1,
                    'title' => trim((string) ($item['title'] ?? '')),
                    'instruction' => trim((string) ($item['instruction'] ?? '')),
                ];
            }, $rawSteps, array_keys($rawSteps));

            $rawRubric = array_values(array_filter(
                (array) ($data['rubric'] ?? []),
                fn ($item) => is_array($item) && trim((string) ($item['name'] ?? '')) !== ''
            ));
            $rubric = array_map(function ($item, int $idx) {
                $id = trim((string) ($item['id'] ?? ''));

                return [
                    'id' => $id !== '' ? $id : 'r'.($idx + 1),
                    'name' => trim((string) $item['name']),
                    'weight' => (int) ($item['weight'] ?? 0),
                    'criteria' => [
                        'score4' => trim((string) ($item['criteria']['score4'] ?? '')),
                        'score3' => trim((string) ($item['criteria']['score3'] ?? '')),
                        'score2' => trim((string) ($item['criteria']['score2'] ?? '')),
                        'score1' => trim((string) ($item['criteria']['score1'] ?? '')),
                    ],
                ];
            }, $rawRubric, array_keys($rawRubric));

            $rawQuestions = array_values(array_filter(
                (array) ($data['lks_questions'] ?? []),
                fn ($item) => is_array($item) && trim((string) ($item['question'] ?? '')) !== ''
            ));
            $lksQuestions = array_map(function ($item, int $idx) {
                $id = trim((string) ($item['id'] ?? ''));

                return [
                    'id' => $id !== '' ? $id : 'q'.($idx + 1),
                    'question' => trim((string) $item['question']),
                ];
            }, $rawQuestions, array_keys($rawQuestions));

            $attributes = [
                'title' => trim($data['title']),
                'subtitle' => ! empty($data['subtitle']) ? trim($data['subtitle']) : null,
                'duration_minutes' => (int) ($data['duration_minutes'] ?? $module->duration_minutes),
                'activity_mode' => array_key_exists('activity_mode', $data)
                    ? (! empty($data['activity_mode']) ? trim((string) $data['activity_mode']) : null)
                    : $module->activity_mode,
                'badge' => ! empty($data['badge']) ? trim($data['badge']) : $module->badge,
                'capaian_pembelajaran' => ! empty($data['capaian_pembelajaran']) ? trim($data['capaian_pembelajaran']) : null,
                'tujuan_pembelajaran' => $tujuanPembelajaran,
                'alat_bahan' => $alatBahan,
                'safety_checklist' => array_key_exists('safety_checklist', $data) ? $safetyChecklist : ($module->safety_checklist ?? []),
                'theory_summary' => ! empty($data['theory_summary']) ? trim($data['theory_summary']) : null,
                'wiring_pinout' => $wiringPinout,
                'steps' => $steps,
                'rubric' => $rubric,
                'lks_questions' => $lksQuestions,
            ];

            if (! empty($data['meeting_number'])) {
                $attributes['meeting_number'] = (int) $data['meeting_number'];
            }

            if (! empty($data['pdf_path'])) {
                if ($module->pdf_path && $module->pdf_path !== $data['pdf_path']) {
                    Storage::disk('public')->delete($module->pdf_path);
                }
                $attributes['pdf_path'] = $data['pdf_path'];
            } elseif (! empty($data['remove_pdf']) && filter_var($data['remove_pdf'], FILTER_VALIDATE_BOOLEAN)) {
                if ($module->pdf_path) {
                    Storage::disk('public')->delete($module->pdf_path);
                }
                $attributes['pdf_path'] = null;
            }

            // Only superuser can change global status or school assignment
            if ($isSuperuser) {
                if (array_key_exists('is_global', $data) && $data['is_global'] !== null) {
                    $isGlobal = filter_var($data['is_global'], FILTER_VALIDATE_BOOLEAN);
                    $attributes['is_global'] = $isGlobal;
                    if ($isGlobal) {
                        $attributes['school_id'] = null;
                    } elseif (array_key_exists('school_id', $data)) {
                        $attributes['school_id'] = $data['school_id'] ?: null;
                    }
                } elseif (array_key_exists('school_id', $data) && ! $module->is_global) {
                    $attributes['school_id'] = $data['school_id'] ?: null;
                }
            }

            $module->update($attributes);

            return $module->fresh();
        });
    }
}
