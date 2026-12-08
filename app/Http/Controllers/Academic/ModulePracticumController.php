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
use App\Services\Academic\ScheduleContextResolver;
use App\Services\Tenancy\SchoolContextResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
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

        $usesNationalModules = $isSuperuser
            ? true
            : ModulePracticum::usesNationalModules($targetSchoolId ?? $user?->effectiveSchoolId());

        $tab = $request->query('tab', $usesNationalModules ? 'national' : 'school');
        if (! $usesNationalModules) {
            $tab = 'school';
        } elseif (! in_array($tab, ['national', 'school'], true)) {
            $tab = 'national';
        }

        $search = trim((string) $request->query('q', ''));
        $lowerSearch = mb_strtolower($search, 'UTF-8');
        $badgeFilter = trim((string) $request->query('badge', ''));

        // Tab counts
        $nationalCount = $usesNationalModules ? ModulePracticum::where('is_global', true)->count() : 0;
        $schoolCountQuery = ModulePracticum::where('is_global', false);
        if ($isSuperuser) {
            if ($targetSchoolId !== null) {
                $schoolCountQuery->where('school_id', $targetSchoolId);
            } else {
                $schoolCountQuery->whereNotNull('school_id');
            }
        } else {
            $schoolCountQuery->where('school_id', $user?->effectiveSchoolId());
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
                $query->where('school_id', $user?->effectiveSchoolId());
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
        $badgeQuery = ModulePracticum::query()->distinct()->whereNotNull('badge');
        if (! $usesNationalModules && ! $isSuperuser) {
            $badgeQuery->where('is_global', false)->where('school_id', $user?->effectiveSchoolId());
        }
        $allBadges = $badgeQuery->pluck('badge')->sort()->values();

        // User reports for completion badges if student
        $userReports = $user ? StudentReport::where('user_id', $user->id)->get()->keyBy('module_id') : collect();

        $scheduledModuleIds = [];
        $studentSchedulesByModule = collect();
        if ($user && $user->isSiswa()) {
            $scheduleResolver = app(ScheduleContextResolver::class);
            $todayStr = $scheduleResolver->nowWib()->toDateString();

            $studentSchedulesQuery = ActivitySchedule::with(['device', 'classroom', 'studentGroup'])
                ->whereNotNull('module_practicum_id')
                ->orderByDesc('activity_date')
                ->orderByDesc('start_time');
            $scheduleResolver->scopeQueryForStudent($studentSchedulesQuery, $user);

            $allStudentSchedules = $studentSchedulesQuery->get();
            $scheduledModuleIds = $allStudentSchedules
                ->filter(fn (ActivitySchedule $s) => $s->activity_date && $s->activity_date->toDateString() <= $todayStr)
                ->pluck('module_practicum_id')
                ->filter()
                ->map(fn ($id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            $studentSchedulesByModule = $allStudentSchedules->groupBy('module_practicum_id');
        }

        return view('pages.modules.index', [
            'modules' => $modules,
            'userReports' => $userReports,
            'scheduledModuleIds' => $scheduledModuleIds,
            'studentSchedulesByModule' => $studentSchedulesByModule,
            'tab' => $tab,
            'usesNationalModules' => $usesNationalModules,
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
        $schoolId = $user->isSuperuser() ? null : $user->effectiveSchoolId();
        $maxMeeting = ModulePracticum::where('school_id', $schoolId)->max('meeting_number');
        if (! $maxMeeting) {
            $maxMeeting = ($schoolId && ! ModulePracticum::usesNationalModules((int) $schoolId))
                ? 0
                : (ModulePracticum::where('is_global', true)->max('meeting_number') ?? 12);
        }
        $nextMeetingNumber = $maxMeeting + 1;

        $nationalTemplates = ModulePracticum::where('is_global', true)
            ->orderBy('meeting_number')
            ->get(['id', 'meeting_number', 'title', 'badge']);

        return view('pages.modules.create', [
            'schools' => $schools,
            'nextMeetingNumber' => $nextMeetingNumber,
            'suggestedBadges' => $this->suggestedBadges(),
            'nationalTemplates' => $nationalTemplates,
        ]);
    }

    /**
     * Store newly created practicum module.
     */
    public function store(Request $request, CreateModulePracticumAction $action): RedirectResponse
    {
        $this->authorize('create', ModulePracticum::class);

        $validated = $this->validateModulePayload($request);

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
    public function show(Request $request, int $id, ScheduleContextResolver $scheduleResolver): View
    {
        $module = ModulePracticum::with(['school', 'creator', 'studentReports.user'])->findOrFail($id);
        $user = Auth::user();

        if (! Gate::allows('view', $module)) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat modul praktikum ini.');
        }

        if ($user && $user->role !== 'superuser' && ! $user->effectiveSchoolId()) {
            abort(403, 'Akses modul dan laporan memerlukan asosiasi sekolah yang valid.');
        }

        $schoolId = $user?->effectiveSchoolId() ?? $module->school_id;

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

            $scheduleQuery = ActivitySchedule::with(['device', 'classroom', 'studentGroup'])
                ->where('school_id', $schoolId)
                ->where('module_practicum_id', $module->id)
                ->latest('activity_date');

            if ($user->isSiswa()) {
                $scheduleResolver->scopeQueryForStudent($scheduleQuery, $user);
            } elseif ($user->isGuru()) {
                $scheduleQuery->whereHas('classroom', fn ($cq) => $cq->where('homeroom_teacher_id', $user->id));
            }

            $activeSchedules = $scheduleQuery->take(10)->get();

            if ($user->isSiswa()) {
                $user->loadMissing(['profile.studentGroup', 'profile.classroom']);
                $profile = $user->profile;
                $assignedKitCode = $profile?->assigned_kit_id;
                $resolvedDevice = null;
                if ($assignedKitCode) {
                    $resolvedDevice = is_numeric($assignedKitCode)
                        ? Device::where('id', (int) $assignedKitCode)->orWhere('code', (string) $assignedKitCode)->first()
                        : Device::where('code', (string) $assignedKitCode)->first();
                }

                $activeScheduleToday = $scheduleResolver->findActiveNowForStudent($user, $module->id);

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
            $classrooms = Classroom::where('school_id', $schoolId)
                ->when($user->isGuru(), fn ($q) => $q->where('homeroom_teacher_id', $user->id))
                ->orderBy('name')
                ->get();
        }

        $allReportsQuery = $canGrade
            ? StudentReport::with(['user.profile.classroom', 'schedule.classroom', 'device'])
                ->where('module_id', $module->id)
                ->when(! $user->isSuperuser(), fn ($q) => $q->whereHas('user', fn ($sq) => $sq->where('school_id', $user->effectiveSchoolId())))
                ->when($user->isGuru(), function ($q) use ($user) {
                    $q->whereHas('user.profile.classroom', fn ($cq) => $cq->where('homeroom_teacher_id', $user->id));
                })
                ->when(! empty($selectedClassroomId), function ($q) use ($selectedClassroomId) {
                    $q->whereHas('user.profile', fn ($pq) => $pq->where('classroom_id', (int) $selectedClassroomId));
                })
                ->latest()
            : null;

        $allReports = $allReportsQuery ? $allReportsQuery->get() : collect();

        $canStudentSubmitLks = true;
        if ($user && $user->isSiswa()) {
            $todayStr = $scheduleResolver->nowWib()->toDateString();
            $studentModuleScheduleQuery = ActivitySchedule::where('module_practicum_id', $module->id)
                ->whereDate('activity_date', '<=', $todayStr);
            $scheduleResolver->scopeQueryForStudent($studentModuleScheduleQuery, $user);
            $canStudentSubmitLks = $studentModuleScheduleQuery->exists();
        }

        return view('pages.modules.show', [
            'module' => $module,
            'currentReport' => $currentReport,
            'allReports' => $allReports,
            'activeSchedules' => $activeSchedules,
            'devices' => $devices,
            'classrooms' => $classrooms,
            'selectedClassroomId' => $selectedClassroomId,
            'studentKitInfo' => $studentKitInfo,
            'canStudentSubmitLks' => $canStudentSubmitLks,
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
            'suggestedBadges' => $this->suggestedBadges(),
        ]);
    }

    /**
     * Update an existing practicum module.
     */
    public function update(Request $request, int $id, UpdateModulePracticumAction $action): RedirectResponse
    {
        $module = ModulePracticum::findOrFail($id);
        $this->authorize('update', $module);

        $validated = $this->validateModulePayload($request, $module);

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
            $firstMessage = collect($e->errors())->flatten()->first() ?? 'Modul tidak dapat dihapus.';

            return back()
                ->with('error', $firstMessage)
                ->withErrors($e->errors());
        }
    }

    /**
     * Clone a module into a custom school module.
     */
    public function clone(Request $request, int $id, CloneModulePracticumAction $action): RedirectResponse
    {
        $source = ModulePracticum::findOrFail($id);
        $this->authorize('clone', $source);

        $user = $request->user();
        if ($user->isSuperuser() && ! $source->school_id) {
            $request->validate([
                'school_id' => 'required|integer|exists:schools,id',
            ], [
                'school_id.required' => 'Pilih sekolah tujuan untuk menduplikasi modul standar nasional menjadi modul kustom.',
            ]);
        }

        $targetSchoolId = $request->input('school_id');
        $cloned = $action->execute($source, $user, $targetSchoolId ? (int) $targetSchoolId : null);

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

    /**
     * Validate store/update module payloads consistently including rubric weights and tenancy bounds.
     */
    private function validateModulePayload(Request $request, ?ModulePracticum $existing = null): array
    {
        $user = $request->user();
        $requiresSchool = false;

        if ($user && $user->isSuperuser()) {
            if ($existing === null) {
                $requiresSchool = ! $request->boolean('is_global');
            } elseif ($request->has('is_global')) {
                $requiresSchool = ! $request->boolean('is_global');
            } elseif (! $existing->is_global && $request->has('school_id')) {
                $requiresSchool = true;
            }
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:500',
            'meeting_number' => 'nullable|integer|min:1',
            'duration_minutes' => 'required|integer|min:15|max:600',
            'activity_mode' => 'nullable|string|max:120',
            'badge' => 'required|string|max:50',
            'capaian_pembelajaran' => 'nullable|string',
            'tujuan_pembelajaran' => 'nullable|array',
            'alat_bahan' => 'nullable|array',
            'safety_checklist' => 'nullable|array',
            'safety_checklist.*' => 'nullable|string|max:500',
            'theory_summary' => 'nullable|string',
            'wiring_pinout' => 'nullable|array',
            'steps' => 'nullable|array',
            'rubric' => 'nullable|array',
            'rubric.*.id' => 'nullable|string|max:64',
            'rubric.*.name' => 'nullable|string|max:255',
            'rubric.*.weight' => 'nullable|integer|min:0|max:100',
            'lks_questions' => 'nullable|array',
            'school_id' => [
                Rule::requiredIf($requiresSchool),
                'nullable',
                'integer',
                'exists:schools,id',
            ],
            'is_global' => 'nullable|boolean',
            'remove_pdf' => 'nullable|boolean',
            'pdf_file' => 'nullable|file|mimes:pdf|max:20480',
        ], [
            'school_id.required' => 'Sekolah mitra wajib dipilih untuk Mode Kustom Sekolah.',
        ]);

        $activeRubrics = array_values(array_filter(
            (array) ($validated['rubric'] ?? []),
            fn ($item) => is_array($item) && trim((string) ($item['name'] ?? '')) !== ''
        ));

        if (count($activeRubrics) > 0) {
            foreach ($activeRubrics as $item) {
                if ((int) ($item['weight'] ?? 0) < 1) {
                    throw ValidationException::withMessages([
                        'rubric' => 'Setiap kriteria rubrik yang diisi harus memiliki bobot minimal 1%.',
                    ]);
                }
            }

            $totalWeight = array_sum(array_map(fn ($item) => (int) ($item['weight'] ?? 0), $activeRubrics));
            if ($totalWeight !== 100) {
                throw ValidationException::withMessages([
                    'rubric' => "Total bobot seluruh kriteria rubrik aktif harus berjumlah 100% (saat ini {$totalWeight}%).",
                ]);
            }
        }

        return $validated;
    }

    /**
     * Collect suggested module category badges for form autocomplete/quick-pick.
     */
    private function suggestedBadges(): Collection
    {
        $defaults = collect([
            'Hardware & K3',
            'Hardware & Agronomi',
            'Agronomi & Pupuk',
            'Irigasi & Aktuator',
            'Hidroponik & Fertigasi',
            'IoT & Modbus',
            'Analitik Sensor',
        ]);

        $existing = ModulePracticum::query()
            ->distinct()
            ->whereNotNull('badge')
            ->pluck('badge')
            ->filter(fn ($b) => trim((string) $b) !== '');

        return $defaults->merge($existing)->unique()->sort()->values();
    }
}
