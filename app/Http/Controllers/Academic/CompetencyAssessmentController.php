<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\School;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\Tenancy\SchoolContextResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompetencyAssessmentController extends Controller
{
    /**
     * Display the student competency gradebook and practicum assessment overview.
     */
    public function index(Request $request, SchoolContextResolver $contextResolver): View
    {
        $user = $request->user();
        $context = $contextResolver->resolve($request, $user);

        $targetSchoolId = $context->targetSchoolId;
        $selectedSchoolId = $context->selectedSchoolId;
        $schools = $context->schools;
        $isSuperuser = $context->isSuperuser;
        $isStudent = (bool) $user?->isSiswa();

        $classFilter = $request->query('class');

        $baseQuery = $this->buildStudentBaseQuery($user, $targetSchoolId, $isStudent, $classFilter);

        $students = (clone $baseQuery)
            ->with(['profile.classroom', 'profile.studentGroup.device', 'studentReports.module'])
            ->paginate($this->resolvePerPage($request, 10))
            ->withQueryString();

        $allStudents = (clone $baseQuery)
            ->with(['profile.classroom', 'profile.studentGroup.device', 'studentReports'])
            ->get();

        $resolveStudentGrade = function ($student): ?float {
            $gradedReports = $student->relationLoaded('studentReports')
                ? $student->studentReports->where('status', 'graded')->whereNotNull('final_grade')
                : collect();

            if ($gradedReports->isNotEmpty()) {
                return (float) $gradedReports->avg('final_grade');
            }

            return null;
        };

        $resolvePredicate = function (?float $grade): ?string {
            if ($grade !== null) {
                return $grade >= 85 ? 'A' : ($grade >= 75 ? 'B' : ($grade >= 65 ? 'C' : 'D'));
            }

            return null;
        };

        $gradedScores = $allStudents->map(fn ($s) => $resolveStudentGrade($s))->filter(fn ($g) => $g !== null);
        $avgScore = $gradedScores->isNotEmpty()
            ? (float) $gradedScores->avg()
            : null;

        $stats = [
            'total_students' => $allStudents->count(),
            'certified' => $allStudents->filter(fn ($s) => (bool) $s->profile?->trainer_certified)->count(),
            'pred_a' => $allStudents->filter(fn ($s) => $resolvePredicate($resolveStudentGrade($s)) === 'A')->count(),
            'pred_b' => $allStudents->filter(fn ($s) => $resolvePredicate($resolveStudentGrade($s)) === 'B')->count(),
            'pred_c' => $allStudents->filter(fn ($s) => $resolvePredicate($resolveStudentGrade($s)) === 'C')->count(),
            'avg_score' => $avgScore,
        ];

        $schools = $isSuperuser ? School::where('status', 'active')->orderBy('name')->get() : collect();

        $classrooms = Classroom::when($targetSchoolId !== null, fn ($q) => $q->where('school_id', $targetSchoolId))
            ->orderBy('name')
            ->get();

        $availableClasses = $classrooms->isNotEmpty()
            ? $classrooms->pluck('name')
            : $allStudents->pluck('profile.class_grade')->filter()->unique()->sort()->values();

        return view('pages.assessment.competency-reports', [
            'user' => $user,
            'students' => $students,
            'stats' => $stats,
            'currentClass' => $classFilter,
            'availableClasses' => $availableClasses,
            'selectedSchoolId' => $selectedSchoolId,
            'schools' => $schools,
            'isSuperuser' => $isSuperuser,
        ]);
    }

    /**
     * Export the student competency gradebook to CSV.
     */
    public function exportCsv(Request $request, SchoolContextResolver $contextResolver): StreamedResponse
    {
        $user = $request->user();
        $context = $contextResolver->resolve($request, $user);

        $targetSchoolId = $context->targetSchoolId;
        $isStudent = (bool) $user?->isSiswa();

        $classFilter = $request->query('class');

        $query = $this->buildStudentBaseQuery($user, $targetSchoolId, $isStudent, $classFilter)
            ->with(['profile.classroom', 'profile.studentGroup.device', 'studentReports'])
            ->orderBy('name');

        $filename = 'rekapitulasi-nilai-kompetensi-'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Nama Siswa',
                'NISN',
                'Kelas',
                'Kelompok',
                'Unit Trainer Kit',
                'Presensi (%)',
                'Rata-Rata Nilai',
                'Predikat',
                'Sertifikasi IoT',
            ]);

            $query->chunk(100, function ($students) use ($handle) {
                foreach ($students as $student) {
                    $profile = $student->profile;
                    $gradedReports = $student->relationLoaded('studentReports')
                        ? $student->studentReports->where('status', 'graded')->whereNotNull('final_grade')
                        : collect();
                    $grade = $gradedReports->isNotEmpty()
                        ? (float) $gradedReports->avg('final_grade')
                        : null;
                    $pred = $grade !== null
                        ? ($grade >= 85 ? 'A' : ($grade >= 75 ? 'B' : ($grade >= 65 ? 'C' : 'D')))
                        : '—';

                    $kitCode = $profile?->assigned_kit_id
                        ? (is_numeric($profile->assigned_kit_id) ? 'TK-0'.$profile->assigned_kit_id : $profile->assigned_kit_id)
                        : ($profile?->studentGroup?->device?->code ?? 'Belum Ditugaskan');

                    fputcsv($handle, [
                        $this->sanitizeCsvCell($student->name),
                        $this->sanitizeCsvCell($profile?->identifier_number ?? '—'),
                        $this->sanitizeCsvCell($profile?->classroom?->name ?? ($profile?->class_grade ?? '—')),
                        $this->sanitizeCsvCell($profile?->studentGroup?->name ?? ($profile?->group_name ?? '—')),
                        $this->sanitizeCsvCell($kitCode),
                        $profile?->attendance_percent !== null ? number_format((float) $profile->attendance_percent, 1).'%' : '—',
                        $grade !== null ? number_format($grade, 1) : '—',
                        $pred,
                        $profile?->trainer_certified ? 'Tersertifikasi' : 'Proses Belajar',
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Update a student's IoT certification status and/or practicum attendance percentage.
     */
    public function updateStudentProfile(Request $request, int $student): RedirectResponse
    {
        $actor = $request->user();
        if (! $actor || (! $actor->isGuru() && ! $actor->isAdmin() && ! $actor->isSuperuser())) {
            abort(403, 'Anda tidak memiliki wewenang memperbarui profil asesmen siswa.');
        }

        $isSuperuser = (bool) $actor->isSuperuser();
        if (! $isSuperuser && ! $actor->school_id) {
            abort(403, 'Akun pengajar tidak terikat pada sekolah aktif.');
        }

        $targetStudent = User::query()
            ->where('role', 'siswa')
            ->when(! $isSuperuser, fn ($query) => $query->where('school_id', $actor->school_id))
            ->findOrFail($student);

        $validated = $request->validate([
            'trainer_certified' => ['sometimes', 'boolean'],
            'attendance_percent' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
            'school_id' => ['nullable', 'integer'],
            'class' => ['nullable', 'string', 'max:100'],
        ], [
            'trainer_certified.boolean' => 'Status sertifikasi IoT harus berupa nilai valid.',
            'attendance_percent.numeric' => 'Persentase presensi harus berupa angka.',
            'attendance_percent.min' => 'Persentase presensi minimal 0%.',
            'attendance_percent.max' => 'Persentase presensi maksimal 100%.',
        ]);

        $hasCertification = array_key_exists('trainer_certified', $validated);
        $hasAttendance = array_key_exists('attendance_percent', $validated);

        if (! $hasCertification && ! $hasAttendance) {
            return redirect()->back()->with('error', 'Tidak ada perubahan presensi atau sertifikasi yang dikirim.');
        }

        DB::transaction(function () use ($actor, $targetStudent, $validated, $hasCertification, $hasAttendance, $request): void {
            $profile = UserProfile::firstOrCreate(
                ['user_id' => $targetStudent->id],
                ['type' => 'siswa']
            );

            $before = [
                'trainer_certified' => (bool) $profile->trainer_certified,
                'attendance_percent' => $profile->attendance_percent !== null ? (float) $profile->attendance_percent : null,
            ];

            $updates = [];
            if ($hasCertification) {
                $updates['trainer_certified'] = (bool) $validated['trainer_certified'];
            }
            if ($hasAttendance) {
                $rawAttendance = $validated['attendance_percent'];
                $updates['attendance_percent'] = ($rawAttendance !== null && $rawAttendance !== '')
                    ? round((float) $rawAttendance, 2)
                    : null;
            }

            $profile->update($updates);

            $after = [
                'trainer_certified' => (bool) $profile->trainer_certified,
                'attendance_percent' => $profile->attendance_percent !== null ? (float) $profile->attendance_percent : null,
            ];

            AuditLog::create([
                'school_id' => $targetStudent->school_id ?? $actor->school_id,
                'user_id' => $actor->id,
                'actor_name' => $actor->name,
                'actor_role' => $actor->role,
                'action' => 'Pembaruan Asesmen IoT & Presensi',
                'target_type' => 'UserProfile',
                'target_id' => $profile->id,
                'diff' => [
                    'before' => $before,
                    'after' => $after,
                ],
                'details' => sprintf(
                    'Memperbarui profil asesmen siswa %s (Sertifikasi IoT: %s, Presensi: %s).',
                    $targetStudent->name,
                    $after['trainer_certified'] ? 'Tersertifikasi' : 'Proses Belajar',
                    $after['attendance_percent'] !== null ? number_format($after['attendance_percent'], 1).'%' : '—'
                ),
                'ip_address' => $request->ip() ?? '127.0.0.1',
            ]);
        });

        $redirectParams = array_filter([
            'school_id' => $isSuperuser ? ($validated['school_id'] ?? $targetStudent->school_id) : null,
            'class' => $validated['class'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');

        return redirect()
            ->route('assessment.index', $redirectParams)
            ->with('success', "Profil asesmen siswa {$targetStudent->name} berhasil diperbarui.");
    }

    /**
     * Build the base student query scoped by school tenancy, self-visibility, and class filter.
     *
     * @return Builder<User>
     */
    protected function buildStudentBaseQuery(?User $user, ?int $targetSchoolId, bool $isStudent, mixed $classFilter): Builder
    {
        return User::where('role', 'siswa')
            ->when($targetSchoolId, fn ($q) => $q->where('school_id', $targetSchoolId))
            ->when($isStudent, fn ($q) => $q->where('id', $user->id))
            ->when($classFilter, function ($q) use ($classFilter) {
                $isNumeric = is_numeric($classFilter);
                $q->whereHas('profile', function ($pq) use ($classFilter, $isNumeric) {
                    $pq->where('class_grade', $classFilter)
                        ->orWhereHas('classroom', fn ($cq) => $cq->where('name', $classFilter));
                    if ($isNumeric) {
                        $pq->orWhere('classroom_id', (int) $classFilter);
                    }
                });
            });
    }

    /**
     * Sanitize cell against CSV Formula Injection (CWE-1236 / DDE attack).
     */
    protected function sanitizeCsvCell(mixed $value): string
    {
        if ($value === null) {
            return '—';
        }

        $str = (string) $value;
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$str;
        }

        return $str;
    }
}
