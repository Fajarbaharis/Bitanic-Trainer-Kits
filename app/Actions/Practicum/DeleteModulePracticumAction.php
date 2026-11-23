<?php

namespace App\Actions\Practicum;

use App\Models\ModulePracticum;
use Illuminate\Validation\ValidationException;

class DeleteModulePracticumAction
{
    /**
     * Delete a Practicum Module with strict integrity checks.
     */
    public function execute(ModulePracticum $module): void
    {
        // Check if student reports exist
        $reportCount = $module->studentReports()->count();
        if ($reportCount > 0) {
            throw ValidationException::withMessages([
                'module' => "Modul ini tidak dapat dihapus karena sudah memiliki {$reportCount} laporan praktikum siswa yang tercatat.",
            ]);
        }

        // Check if activity schedules exist
        $scheduleCount = $module->activitySchedules()->count();
        if ($scheduleCount > 0) {
            throw ValidationException::withMessages([
                'module' => "Modul ini tidak dapat dihapus karena masih terkait dengan {$scheduleCount} jadwal praktikum aktif.",
            ]);
        }

        $module->delete();
    }
}
