<?php

namespace App\Actions\Practicum;

use App\Models\ModulePracticum;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateModulePracticumAction
{
    /**
     * Create a new Practicum Module with proper tenancy and multi-item structure.
     */
    public function execute(User $creator, array $data): ModulePracticum
    {
        return DB::transaction(function () use ($creator, $data) {
            $isSuperuser = $creator->isSuperuser();

            // Resolve school_id and is_global
            if ($isSuperuser && isset($data['is_global']) && filter_var($data['is_global'], FILTER_VALIDATE_BOOLEAN)) {
                $schoolId = null;
                $isGlobal = true;
            } else {
                $schoolId = $isSuperuser ? ($data['school_id'] ?? null) : $creator->school_id;
                $isGlobal = false;
            }

            // Resolve meeting_number if not provided or empty
            $meetingNumber = ! empty($data['meeting_number']) ? (int) $data['meeting_number'] : null;
            if (! $meetingNumber) {
                $maxMeeting = ModulePracticum::where('school_id', $schoolId)->max('meeting_number');
                if (! $maxMeeting) {
                    $maxMeeting = (! $isGlobal && $schoolId && ! ModulePracticum::usesNationalModules((int) $schoolId))
                        ? 0
                        : (ModulePracticum::where('is_global', true)->max('meeting_number') ?? 12);
                }
                $meetingNumber = $maxMeeting + 1;
            }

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

            return ModulePracticum::create([
                'school_id' => $schoolId,
                'is_global' => $isGlobal,
                'created_by' => $creator->id,
                'meeting_number' => $meetingNumber,
                'title' => trim($data['title']),
                'subtitle' => ! empty($data['subtitle']) ? trim($data['subtitle']) : null,
                'duration_minutes' => (int) ($data['duration_minutes'] ?? 135),
                'activity_mode' => ! empty($data['activity_mode']) ? trim((string) $data['activity_mode']) : null,
                'badge' => ! empty($data['badge']) ? trim($data['badge']) : 'Kustom',
                'capaian_pembelajaran' => ! empty($data['capaian_pembelajaran']) ? trim($data['capaian_pembelajaran']) : null,
                'tujuan_pembelajaran' => $tujuanPembelajaran,
                'alat_bahan' => $alatBahan,
                'safety_checklist' => $safetyChecklist,
                'theory_summary' => ! empty($data['theory_summary']) ? trim($data['theory_summary']) : null,
                'wiring_pinout' => $wiringPinout,
                'steps' => $steps,
                'rubric' => $rubric,
                'lks_questions' => $lksQuestions,
                'pdf_path' => ! empty($data['pdf_path']) ? $data['pdf_path'] : null,
            ]);
        });
    }
}
