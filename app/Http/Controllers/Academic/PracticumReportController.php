<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\ModulePracticum;
use App\Models\StudentReport;
use App\Services\Tenancy\SchoolContextResolver;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PracticumReportController extends Controller
{
    /**
     * Display the student practicum worksheet (LKS) hub.
     */
    public function index(Request $request, SchoolContextResolver $contextResolver): View
    {
        $statusFilter = $request->query('status');
        $moduleIdFilter = $request->query('module_id');
        $classFilter = $request->query('class') ?? $request->query('classroom_id');

        $user = $request->user();
        $context = $contextResolver->resolve($request, $user);

        $targetSchoolId = $context->targetSchoolId;
        $selectedSchoolId = $context->selectedSchoolId;
        $schools = $context->schools;
        $isSuperuser = $context->isSuperuser;

        $baseQuery = StudentReport::query();
        if ($user?->isSiswa()) {
            $baseQuery->where('user_id', $user->id);
        } elseif ($targetSchoolId) {
            $baseQuery->whereHas('user', fn ($u) => $u->where('school_id', $targetSchoolId));
        }

        if ($classFilter) {
            // class_grade is a free-text label (e.g. "XII ATPH 1") while classroom_id is an
            // integer key. Comparing the label against the integer column is invalid SQL on
            // PostgreSQL, so only the numeric form is matched against classroom_id.
            $isNumericClass = is_numeric($classFilter);
            $baseQuery->whereHas('user.profile', function ($p) use ($classFilter, $isNumericClass) {
                $p->where('class_grade', $classFilter);
                if ($isNumericClass) {
                    $p->orWhere('classroom_id', (int) $classFilter);
                }
            });
        }

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'submitted' => (clone $baseQuery)->where('status', 'submitted')->count(),
            'graded' => (clone $baseQuery)->where('status', 'graded')->count(),
            'revision' => (clone $baseQuery)->whereIn('status', ['revision', 'revision_needed'])->count(),
            'avg_grade' => (clone $baseQuery)->whereNotNull('final_grade')->avg('final_grade'),
        ];

        $query = (clone $baseQuery)->with(['user.profile', 'module', 'teacher', 'device', 'evidenceReading'])
            ->latest();

        if ($statusFilter && in_array($statusFilter, ['submitted', 'graded', 'revision', 'revision_needed'])) {
            $dbStatus = $statusFilter === 'revision_needed' ? 'revision' : $statusFilter;
            $query->where('status', $dbStatus);
        }

        if ($moduleIdFilter) {
            $query->where('module_id', (int) $moduleIdFilter);
        }

        $reports = $query->paginate($this->resolvePerPage($request, 10))->withQueryString();
        $modules = ModulePracticum::forSchool($targetSchoolId)->orderBy('meeting_number')->get();
        $classrooms = Classroom::when($targetSchoolId !== null, fn ($q) => $q->where('school_id', $targetSchoolId))
            ->orderBy('name')
            ->get();
        $schools = $context->schools;

        return view('pages.reports.practicum-reports', [
            'user' => $user,
            'reports' => $reports,
            'modules' => $modules,
            'classrooms' => $classrooms,
            'stats' => $stats,
            'currentStatus' => $statusFilter,
            'currentModuleId' => $moduleIdFilter,
            'currentClass' => $classFilter,
            'selectedSchoolId' => $selectedSchoolId,
            'schools' => $schools,
            'isSuperuser' => $isSuperuser,
        ]);
    }

    /**
     * Export practicum reports recap as CSV.
     */
    public function exportCsv(Request $request, SchoolContextResolver $contextResolver): StreamedResponse
    {
        $statusFilter = $request->query('status');
        $moduleIdFilter = $request->query('module_id');
        $classFilter = $request->query('class') ?? $request->query('classroom_id');

        $user = $request->user();
        $context = $contextResolver->resolve($request, $user);

        $targetSchoolId = $context->targetSchoolId;
        $filename = 'rekap_laporan_praktikum_'.now()->format('Ymd_His').'.csv';

        $baseQuery = StudentReport::query();
        if ($user?->isSiswa()) {
            $baseQuery->where('user_id', $user->id);
        } elseif ($targetSchoolId) {
            $baseQuery->whereHas('user', fn ($u) => $u->where('school_id', $targetSchoolId));
        }

        if ($classFilter) {
            $isNumericClass = is_numeric($classFilter);
            $baseQuery->whereHas('user.profile', function ($p) use ($classFilter, $isNumericClass) {
                $p->where('class_grade', $classFilter);
                if ($isNumericClass) {
                    $p->orWhere('classroom_id', (int) $classFilter);
                }
            });
        }

        if ($statusFilter && in_array($statusFilter, ['submitted', 'graded', 'revision', 'revision_needed'])) {
            $dbStatus = $statusFilter === 'revision_needed' ? 'revision' : $statusFilter;
            $baseQuery->where('status', $dbStatus);
        }

        if ($moduleIdFilter) {
            $baseQuery->where('module_id', (int) $moduleIdFilter);
        }

        return response()->streamDownload(function () use ($baseQuery) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM

            fputcsv($handle, [
                'Nama Siswa',
                'NIS / Identitas',
                'Kelas',
                'Modul Praktikum',
                'Pertemuan Ke',
                'Waktu Pengumpulan',
                'Status Laporan',
                'Nilai Akhir',
                'Feedback Guru',
            ]);

            $baseQuery->with(['user.profile', 'module', 'teacher'])
                ->chunk(100, function ($chunk) use ($handle) {
                    foreach ($chunk as $report) {
                        $profile = $report->user?->profile;
                        $statusLabel = match ($report->status) {
                            'graded' => 'Selesai Dinilai',
                            'submitted' => 'Menunggu Review',
                            'revision' => 'Perlu Revisi',
                            default => ucfirst($report->status ?? 'Draft'),
                        };

                        fputcsv($handle, [
                            $this->sanitizeCsvCell($report->user?->name ?? '—'),
                            $this->sanitizeCsvCell($profile?->identifier_number ?? '—'),
                            $this->sanitizeCsvCell($profile?->class_grade ?? ($profile?->classroom?->name ?? '—')),
                            $this->sanitizeCsvCell($report->module?->title ?? '—'),
                            $report->module?->meeting_number ?? '—',
                            $report->created_at ? $report->created_at->format('Y-m-d H:i:s') : '—',
                            $statusLabel,
                            $report->final_grade !== null ? number_format((float) $report->final_grade, 1) : '—',
                            $this->sanitizeCsvCell($report->teacher_feedback ?? '—'),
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
     * Sanitize cell against CSV Formula Injection (CWE-1236).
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
