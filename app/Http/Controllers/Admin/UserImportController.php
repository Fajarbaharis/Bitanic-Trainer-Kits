<?php

namespace App\Http\Controllers\Admin;

use App\Actions\User\BulkImportUsersAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class UserImportController extends Controller
{
    /**
     * Download a sample CSV template for importing students and teachers.
     */
    public function template(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_import_siswa_guru_bitanic.csv"',
        ];

        return response()->stream(function () {
            $handle = fopen('php://output', 'w');
            // Header baris CSV
            fputcsv($handle, ['nama', 'email', 'role', 'nisn_nip', 'kelas', 'kelompok', 'trainer_kit']);
            // Contoh baris Siswa
            fputcsv($handle, ['Ahmad Fauzi', 'ahmad.fauzi@siswa.smk.belajar.id', 'siswa', '0051234567', 'X ATPH 1', 'Kelompok 1', 'BITANIC-TK-01']);
            fputcsv($handle, ['Siti Rahmawati', 'siti.rahma@siswa.smk.belajar.id', 'siswa', '0051234568', 'X ATPH 1', 'Kelompok 1', 'BITANIC-TK-01']);
            // Contoh baris Guru
            fputcsv($handle, ['Budi Santoso, S.P.', 'budi.santoso@guru.smk.belajar.id', 'guru', '198501012010011001', '', '', '']);
            fclose($handle);
        }, 200, $headers);
    }

    public function preview(Request $request, BulkImportUsersAction $action): JsonResponse
    {
        $user = $request->user();
        if (! $user || (! $user->isSuperuser() && ! $user->isSchoolAdmin())) {
            abort(403, 'Akses ditolak: Hanya administrator yang berwenang mengimpor akun pengguna.');
        }

        if (! $user->isSuperuser() && ! $user->school_id) {
            abort(403, 'Akses impor pengguna memerlukan asosiasi sekolah yang valid.');
        }

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:10240'],
            'school_id' => ['nullable', 'integer', 'exists:schools,id'],
        ]);

        $targetSchoolId = ($user && ! $user->isSuperuser())
            ? $user->school_id
            : ($request->input('school_id') ? (int) $request->input('school_id') : $user?->school_id);

        try {
            $result = $action->preview($validated['file'], $targetSchoolId);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            throw ValidationException::withMessages(['file' => 'Berkas tidak dapat dibaca. Pastikan CSV atau XLSX memiliki baris header dan format yang valid.']);
        }

        return response()->json($result);
    }

    public function execute(Request $request, BulkImportUsersAction $action): JsonResponse
    {
        $user = $request->user();
        if (! $user || (! $user->isSuperuser() && ! $user->isSchoolAdmin())) {
            abort(403, 'Akses ditolak: Hanya administrator yang berwenang mengimpor akun pengguna.');
        }

        if (! $user->isSuperuser() && ! $user->school_id) {
            abort(403, 'Akses impor pengguna memerlukan asosiasi sekolah yang valid.');
        }

        $validated = $request->validate([
            'school_id' => ['nullable', 'integer', 'exists:schools,id'],
            'rows' => ['required', 'array', 'min:1', 'max:500'],
            'rows.*.name' => ['required', 'string', 'max:255'],
            'rows.*.email' => ['required', 'email', 'max:255'],
            'rows.*.role' => ['required', 'in:siswa,guru'],
            'rows.*.identifier_number' => ['nullable', 'string', 'max:100'],
            'rows.*.class_grade' => ['nullable', 'string', 'max:100'],
            'rows.*.group_name' => ['nullable', 'string', 'max:100'],
            'rows.*.assigned_kit' => ['nullable', 'string', 'max:100'],
        ]);

        $targetSchoolId = ($user && ! $user->isSuperuser())
            ? $user->school_id
            : ($request->input('school_id') ? (int) $request->input('school_id') : $user?->school_id);

        $result = $action->execute($validated['rows'], $targetSchoolId, $user);

        return response()->json($result);
    }
}
