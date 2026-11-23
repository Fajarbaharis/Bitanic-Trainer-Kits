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
                    $maxMeeting = ModulePracticum::where('is_global', true)->max('meeting_number') ?? 12;
                }
                $meetingNumber = $maxMeeting + 1;
            }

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

            return ModulePracticum::create([
                'school_id' => $schoolId,
                'is_global' => $isGlobal,
                'created_by' => $creator->id,
                'meeting_number' => $meetingNumber,
                'title' => trim($data['title']),
                'subtitle' => ! empty($data['subtitle']) ? trim($data['subtitle']) : null,
                'duration_minutes' => (int) ($data['duration_minutes'] ?? 180),
                'badge' => ! empty($data['badge']) ? trim($data['badge']) : 'Kustom',
                'capaian_pembelajaran' => ! empty($data['capaian_pembelajaran']) ? trim($data['capaian_pembelajaran']) : null,
                'tujuan_pembelajaran' => $tujuanPembelajaran,
                'alat_bahan' => $alatBahan,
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
