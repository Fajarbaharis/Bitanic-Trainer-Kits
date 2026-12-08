<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Auth\InitialPasswordGenerator;
use App\Services\Excel\ExcelTemplateService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class ResetDefaultNisStudentPasswordsCommand extends Command
{
    protected $signature = 'bitanic:reset-default-nis-passwords
                            {--school_id= : Batasi hanya untuk school_id tertentu}
                            {--dry-run : Hanya hitung dan tampilkan akun terdampak tanpa mengubah database}
                            {--export= : Path output file .xlsx untuk menyimpan kredensial awal baru sekali jalan}';

    protected $description = 'Reset student accounts whose initial password still equals their NIS/identifier_number.';

    public function handle(ExcelTemplateService $excelService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $schoolId = $this->option('school_id');
        $exportPath = $this->option('export');

        $query = User::query()
            ->with(['profile.classroom'])
            ->where('role', 'siswa')
            ->where('must_change_password', true)
            ->whereHas('profile', fn ($q) => $q->whereNotNull('identifier_number')->where('identifier_number', '!=', ''));

        if ($schoolId !== null && $schoolId !== '') {
            $query->where('school_id', (int) $schoolId);
        }

        $affected = 0;
        $credentials = [];

        $query->chunkById(100, function ($users) use ($dryRun, &$affected, &$credentials) {
            foreach ($users as $user) {
                $nis = trim((string) ($user->profile?->identifier_number ?? ''));
                if ($nis === '' || ! Hash::check($nis, (string) $user->password)) {
                    continue;
                }

                $affected++;

                if ($dryRun) {
                    continue;
                }

                $newPassword = InitialPasswordGenerator::generate();
                $user->forceFill([
                    'password' => Hash::make($newPassword),
                    'must_change_password' => true,
                ])->save();

                $credentials[] = [
                    'classroom' => $user->profile?->classroom?->name ?? ($user->profile?->class_grade ?? 'Tanpa Kelas'),
                    'name' => $user->name,
                    'email' => $user->email,
                    'identifier_number' => $nis,
                    'role' => 'siswa',
                    'initial_password' => $newPassword,
                ];
            }
        });

        if ($dryRun) {
            $this->info("[DRY-RUN] Ditemukan {$affected} akun siswa dengan kata sandi awal masih sama dengan NIS.");

            return self::SUCCESS;
        }

        $this->info("Berhasil mereset {$affected} akun siswa ke kata sandi acak baru.");

        if (! empty($exportPath) && ! empty($credentials)) {
            $tmpFile = $excelService->generateInitialCredentialsExport($credentials);
            $dir = dirname((string) $exportPath);
            if ($dir !== '' && ! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            if (! @rename($tmpFile, (string) $exportPath)) {
                copy($tmpFile, (string) $exportPath);
                @unlink($tmpFile);
            }
            $this->info("Rekap kredensial (.xlsx) disimpan ke: {$exportPath}");
        }

        return self::SUCCESS;
    }
}
