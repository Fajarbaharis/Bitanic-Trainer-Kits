<?php

namespace App\Http\Controllers\Academic;

use App\Actions\Practicum\AuthorizeReportRevisionAction;
use App\Actions\Practicum\CloneModulePracticumAction;
use App\Actions\Practicum\CreateModulePracticumAction;
use App\Actions\Practicum\DeleteModulePracticumAction;
use App\Actions\Practicum\GradeStudentReportAction;
use App\Actions\Practicum\SubmitStudentReportAction;
use App\Actions\Practicum\UpdateModulePracticumAction;
use App\Http\Controllers\Controller;
use App\Models\ActivitySchedule;
use App\Models\Classroom;
use App\Models\Device;
use App\Models\ModulePracticum;
use App\Models\School;
use App\Models\StudentReport;
use App\Services\Tenancy\SchoolContextResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ModulePracticumController extends Controller
{
    /**
     * Display the Vocational Curriculum Catalog with scoping & filtering.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        /** @var SchoolContextResolver $resolver */
        $resolver = app(SchoolContextResolver::class);
        $context = $resolver->resolve($request, $user);

        $targetSchoolId = $context->targetSchoolId;
        $selectedSchoolId = $context->selectedSchoolId;
        $schools = $context->schools;
        $isSuperuser = $context->isSuperuser;

        $tab = $request->query('tab', 'national');
        if (! in_array($tab, ['national', 'school'], true) || ($isSuperuser && $tab === 'school')) {
            $tab = 'national';
        }

        $search = trim((string) $request->query('q', ''));
        $lowerSearch = mb_strtolower($search, 'UTF-8');
        $badgeFilter = trim((string) $request->query('badge', ''));

        // Tab counts
        $nationalCount = ModulePracticum::where('is_global', true)->count();
        $schoolCountQuery = ModulePracticum::where('is_global', false);
        if ($isSuperuser) {
            if ($targetSchoolId !== null) {
                $schoolCountQuery->where('school_id', $targetSchoolId);
            } else {
                $schoolCountQuery->whereNotNull('school_id');
            }
        } else {
            $schoolCountQuery->where('school_id', $user?->school_id);
        }
        $schoolCount = $schoolCountQuery->count();

        // Main Query
        $query = ModulePracticum::with(['school', 'creator'])->orderBy('meeting_number');

        if ($tab === 'national') {
            $query->where('is_global', true);
        } else {
            $query->where('is_global', false);
            if ($isSuperuser) {
                if ($targetSchoolId !== null) {
                    $query->where('school_id', $targetSchoolId);
                } else {
                    $query->whereNotNull('school_id');
                }
            } else {
                $query->where('school_id', $user?->school_id);
            }
        }

        if ($search !== '') {
            $query->where(function ($sub) use ($lowerSearch) {
                $sub->whereRaw('LOWER(title) LIKE ?', ["%{$lowerSearch}%"])
                    ->orWhereRaw('LOWER(subtitle) LIKE ?', ["%{$lowerSearch}%"])
                    ->orWhereRaw('LOWER(capaian_pembelajaran) LIKE ?', ["%{$lowerSearch}%"]);
            });
        }

        if ($badgeFilter !== '') {
            $query->where('badge', $badgeFilter);
        }

        $modules = $query->get();

        // All available badges for the filter dropdown
        $allBadges = ModulePracticum::query()->distinct()->whereNotNull('badge')->pluck('badge')->sort()->values();

        // User reports for completion badges if student
        $userReports = $user ? StudentReport::where('user_id', $user->id)->get()->keyBy('module_id') : collect();

        return view('pages.modules.index', [
            'modules' => $modules,
            'userReports' => $userReports,
            'tab' => $tab,
            'nationalCount' => $nationalCount,
            'schoolCount' => $schoolCount,
            'schools' => $schools,
            'selectedSchoolId' => $selectedSchoolId,
            'targetSchoolId' => $targetSchoolId,
            'isSuperuser' => $isSuperuser,
            'search' => $search,
            'badgeFilter' => $badgeFilter,
            'allBadges' => $allBadges,
        ]);
    }

    /**
     * Show form to create a new practicum module.
     */
    public function create(): View
    {
        $this->authorize('create', ModulePracticum::class);
        $user = Auth::user();

        $schools = $user->isSuperuser() ? School::where('status', 'active')->orderBy('name')->get() : collect();

        // Suggest next meeting number
        $schoolId = $user->isSuperuser() ? null : $user->school_id;
        $maxMeeting = ModulePracticum::where('school_id', $schoolId)->max('meeting_number');
        if (! $maxMeeting) {
            $maxMeeting = ModulePracticum::where('is_global', true)->max('meeting_number') ?? 12;
        }
        $nextMeetingNumber = $maxMeeting + 1;

        return view('pages.modules.create', [
            'schools' => $schools,
            'nextMeetingNumber' => $nextMeetingNumber,
        ]);
    }

    /**
     * Store newly created practicum module.
     */
    public function store(Request $request, CreateModulePracticumAction $action): RedirectResponse
    {
        $this->authorize('create', ModulePracticum::class);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:500',
            'meeting_number' => 'nullable|integer|min:1',
            'duration_minutes' => 'required|integer|min:15|max:600',
            'badge' => 'required|string|max:50',
            'capaian_pembelajaran' => 'nullable|string',
            'tujuan_pembelajaran' => 'nullable|array',
            'alat_bahan' => 'nullable|array',
            'theory_summary' => 'nullable|string',
            'wiring_pinout' => 'nullable|array',
            'steps' => 'nullable|array',
            'rubric' => 'nullable|array',
            'lks_questions' => 'nullable|array',
            'school_id' => 'nullable|integer|exists:schools,id',
            'is_global' => 'nullable|boolean',
            'pdf_file' => 'nullable|file|mimes:pdf|max:20480',
        ]);

        if ($request->hasFile('pdf_file')) {
            $validated['pdf_path'] = $request->file('pdf_file')->store('modules', 'public');
        }

        $module = $action->execute($request->user(), $validated);

        return redirect()->route('modules.show', $module->id)
            ->with('success', "Modul Praktikum #{$module->meeting_number} \"{$module->title}\" berhasil dibuat.");
    }

    /**
     * Display comprehensive details of a practicum module.
     */
    public function show(Request $request, int $id): View
    {
        $module = ModulePracticum::with(['school', 'creator', 'studentReports.user'])->findOrFail($id);
        $user = Auth::user();

        if (! Gate::allows('view', $module)) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat modul praktikum ini.');
        }

        if ($user && $user->role !== 'superuser' && ! $user->school_id) {
            abort(403, 'Akses modul dan laporan memerlukan asosiasi sekolah yang valid.');
        }

        $schoolId = $user?->school_id ?? $module->school_id;

        // Current user's own report (if student)
        $currentReport = $user ? StudentReport::where('user_id', $user->id)
            ->where('module_id', $module->id)
            ->first() : null;

        // Active schedules & devices for student filling LKS
        $activeSchedules = collect();
        $devices = collect();
        $studentKitInfo = null;
        if ($user && $schoolId) {
            $devices = Device::where('school_id', $schoolId)->where('is_active', true)->orderBy('code')->get();

            $activeSchedules = ActivitySchedule::with(['device', 'classroom', 'studentGroup'])
                ->where('school_id', $schoolId)
                ->where('module_practicum_id', $module->id)
                ->latest('activity_date')
                ->take(10)
                ->get();

            if ($user->isSiswa()) {
                $user->loadMissing(['profile.studentGroup.device', 'profile.classroom']);
                $profile = $user->profile;
                $assignedKitCode = $profile?->assigned_kit_id;
                $resolvedDevice = null;
                if ($assignedKitCode) {
                    $resolvedDevice = is_numeric($assignedKitCode)
                        ? Device::where('id', (int) $assignedKitCode)->orWhere('code', (string) $assignedKitCode)->first()
                        : Device::where('code', (string) $assignedKitCode)->first();
                }
                if (! $resolvedDevice && $profile?->studentGroup?->device) {
                    $resolvedDevice = $profile->studentGroup->device;
                }

                $currentTime = now()->format('H:i:s');
                $activeScheduleToday = ActivitySchedule::with('device')
                    ->whereDate('activity_date', today())
                    ->whereHas('participants', fn ($q) => $q->where('user_id', $user->id))
                    ->whereNotNull('device_id')
                    ->where('start_time', '<=', $currentTime)
                    ->where('end_time', '>=', $currentTime)
                    ->where('school_id', $schoolId)
                    ->latest()
                    ->first();

                $studentKitInfo = [
                    'device' => $activeScheduleToday?->device ?? $resolvedDevice,
                    'active_schedule' => $activeScheduleToday,
                    'source' => $activeScheduleToday ? 'schedule' : ($resolvedDevice ? 'profile' : null),
                ];
            }
        }

        // For Teacher/Superuser/Admin grading
        $canGrade = $user && ($user->isGuru() || $user->isSuperuser() || $user->isAdmin());
        $classrooms = collect();
        $selectedClassroomId = $request->query('classroom_id');

        if ($canGrade && $schoolId) {
            $classrooms = Classroom::where('school_id', $schoolId)->orderBy('name')->get();
        }

        $allReportsQuery = $canGrade
            ? StudentReport::with(['user.profile.classroom', 'schedule.classroom', 'device'])
                ->where('module_id', $module->id)
                ->when(! $user->isSuperuser(), fn ($q) => $q->whereHas('user', fn ($sq) => $sq->where('school_id', $user->school_id)))
                ->when(! empty($selectedClassroomId), function ($q) use ($selectedClassroomId) {
                    $q->whereHas('user.profile', fn ($pq) => $pq->where('classroom_id', (int) $selectedClassroomId));
                })
                ->latest()
            : null;

        $allReports = $allReportsQuery ? $allReportsQuery->get() : collect();

        return view('pages.modules.show', [
            'module' => $module,
            'currentReport' => $currentReport,
            'allReports' => $allReports,
            'activeSchedules' => $activeSchedules,
            'devices' => $devices,
            'classrooms' => $classrooms,
            'selectedClassroomId' => $selectedClassroomId,
            'studentKitInfo' => $studentKitInfo,
        ]);
    }

    /**
     * Show form to edit an existing practicum module.
     */
    public function edit(int $id): View
    {
        $module = ModulePracticum::with(['school', 'creator'])->findOrFail($id);
        $this->authorize('update', $module);

        $schools = Auth::user()->isSuperuser() ? School::where('status', 'active')->orderBy('name')->get() : collect();

        return view('pages.modules.edit', [
            'module' => $module,
            'schools' => $schools,
        ]);
    }

    /**
     * Update an existing practicum module.
     */
    public function update(Request $request, int $id, UpdateModulePracticumAction $action): RedirectResponse
    {
        $module = ModulePracticum::findOrFail($id);
        $this->authorize('update', $module);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:500',
            'meeting_number' => 'nullable|integer|min:1',
            'duration_minutes' => 'required|integer|min:15|max:600',
            'badge' => 'required|string|max:50',
            'capaian_pembelajaran' => 'nullable|string',
            'tujuan_pembelajaran' => 'nullable|array',
            'alat_bahan' => 'nullable|array',
            'theory_summary' => 'nullable|string',
            'wiring_pinout' => 'nullable|array',
            'steps' => 'nullable|array',
            'rubric' => 'nullable|array',
            'lks_questions' => 'nullable|array',
            'school_id' => 'nullable|integer|exists:schools,id',
            'is_global' => 'nullable|boolean',
            'pdf_file' => 'nullable|file|mimes:pdf|max:20480',
        ]);

        if ($request->hasFile('pdf_file')) {
            $validated['pdf_path'] = $request->file('pdf_file')->store('modules', 'public');
        }

        $updated = $action->execute($module, $request->user(), $validated);

        return redirect()->route('modules.show', $updated->id)
            ->with('success', "Perubahan Modul #{$updated->meeting_number} \"{$updated->title}\" berhasil disimpan.");
    }

    /**
     * Destroy a practicum module.
     */
    public function destroy(int $id, DeleteModulePracticumAction $action): RedirectResponse
    {
        $module = ModulePracticum::findOrFail($id);
        $this->authorize('delete', $module);

        try {
            $action->execute($module);

            return redirect()->route('modules.index')
                ->with('success', "Modul \"{$module->title}\" berhasil dihapus.");
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }
    }

    /**
     * Clone a module into a custom school module.
     */
    public function clone(Request $request, int $id, CloneModulePracticumAction $action): RedirectResponse
    {
        $source = ModulePracticum::findOrFail($id);
        $this->authorize('clone', $source);

        $targetSchoolId = $request->input('school_id');
        $cloned = $action->execute($source, $request->user(), $targetSchoolId ? (int) $targetSchoolId : null);

        return redirect()->route('modules.edit', $cloned->id)
            ->with('success', "Modul \"{$source->title}\" berhasil diduplikasi menjadi Modul Kustom Sekolah #{$cloned->meeting_number}. Anda dapat menyesuaikan konten di bawah ini.");
    }

    /**
     * Handle student LKS submission.
     */
    public function submitLks(Request $request, int $id, SubmitStudentReportAction $action): RedirectResponse
    {
        $request->validate([
            'lks_answers' => 'required|array',
            'observation_notes' => 'nullable|string',
            'device_id' => 'nullable|integer|exists:devices,id',
            'activity_schedule_id' => 'nullable|integer|exists:activity_schedules,id',
            'evidence_reading_id' => 'nullable|integer|exists:telemetry_readings,id',
            'revision_notes' => 'nullable|string|max:2000',
        ]);

        $module = ModulePracticum::findOrFail($id);
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $action->execute($user, $module, [
            'lks_answers' => $request->input('lks_answers'),
            'observation_notes' => $request->input('observation_notes'),
            'device_id' => $request->input('device_id'),
            'activity_schedule_id' => $request->input('activity_schedule_id'),
            'evidence_reading_id' => $request->input('evidence_reading_id'),
            'revision_notes' => $request->input('revision_notes'),
        ]);

        return redirect()->route('modules.show', ['id' => $module->id, 'tab' => 'lks'])
            ->with('success', 'Laporan & LKS Modul #'.$module->meeting_number.' berhasil dikumpulkan.');
    }

    /**
     * Handle teacher rubric grading.
     */
    public function grade(Request $request, int $reportId, GradeStudentReportAction $action): RedirectResponse
    {
        $request->validate([
            'rubric_scores' => 'required|array',
            'rubric_scores.*' => 'required|integer|between:1,4',
            'teacher_feedback' => 'nullable|string|max:5000',
            'adjustment_reason' => 'nullable|string|max:2000',
            'classroom_id' => 'nullable|integer',
        ]);

        $report = StudentReport::with(['module', 'user'])->findOrFail($reportId);
        $teacher = $request->user();

        $this->authorize('grade', $report);

        $action->execute(
            $report,
            $teacher,
            $request->input('rubric_scores'),
            $request->input('teacher_feedback'),
            $request->input('adjustment_reason')
        );

        $redirectParams = array_filter([
            'id' => $report->module_id,
            'tab' => 'rubric',
            'classroom_id' => $request->input('classroom_id'),
        ]);

        return redirect()->route('modules.show', $redirectParams)
            ->with('success', 'Nilai rubrik kompetensi untuk siswa berhasil disimpan.');
    }

    /**
     * Authorize a revision request for a student report.
     */
    public function requestRevision(
        Request $request,
        int $reportId,
        AuthorizeReportRevisionAction $action
    ): RedirectResponse {
        $request->validate([
            'instructions' => 'required|string|max:2000',
            'classroom_id' => 'nullable|integer',
        ]);

        $report = StudentReport::with(['module', 'user'])->findOrFail($reportId);
        $teacher = $request->user();

        $this->authorize('requestRevision', $report);

        $action->execute($report, $teacher, $request->input('instructions'));

        $redirectParams = array_filter([
            'id' => $report->module_id,
            'tab' => 'rubric',
            'classroom_id' => $request->input('classroom_id'),
        ]);

        return redirect()->route('modules.show', $redirectParams)
            ->with('success', 'Permintaan revisi berhasil dikirimkan kepada siswa.');
    }
}
