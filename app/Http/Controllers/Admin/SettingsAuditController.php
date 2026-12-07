<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\UpdatePlatformBrandingAction;
use App\Actions\Hardware\UpdateTrainerKitConfigAction;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Device;
use App\Models\ModulePracticum;
use App\Models\School;
use App\Models\SchoolLicense;
use App\Models\SchoolSetting;
use App\Services\Agronomy\AgronomicThresholdResolver;
use App\Services\Hardware\TrainerKitConfigService;
use App\Services\System\PlatformBrandingService;
use App\Services\System\PlatformSimulationService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingsAuditController extends Controller
{
    /**
     * Resolve settings context for index (read) requests.
     * Superusers without a selected/own valid school enter a selection state instead of 403.
     *
     * @return array{
     *     schoolId: int|null,
     *     needsSelection: bool,
     *     schools: Collection<int, School>,
     *     isSuperuser: bool
     * }
     */
    private function resolveForIndex(Request $request): array
    {
        $user = Auth::user();

        if (! $user) {
            abort(403, 'Akses ditolak: autentikasi diperlukan.');
        }

        if ($user->isSuperuser()) {
            $schools = School::where('status', 'active')->orderBy('name')->get();
            $requestedSchoolId = $request->query('school_id') ?? $request->input('school_id');

            if ($requestedSchoolId !== null && $requestedSchoolId !== '') {
                if (is_array($requestedSchoolId) || ! is_numeric($requestedSchoolId)) {
                    abort(404, 'Parameter sekolah tidak valid.');
                }

                $school = $schools->firstWhere('id', (int) $requestedSchoolId);
                if (! $school) {
                    abort(404, 'Sekolah tidak ditemukan atau tidak aktif.');
                }

                return [
                    'schoolId' => (int) $school->id,
                    'needsSelection' => false,
                    'schools' => $schools,
                    'isSuperuser' => true,
                ];
            }

            return [
                'schoolId' => null,
                'needsSelection' => true,
                'schools' => $schools,
                'isSuperuser' => true,
            ];
        }

        if (! $user->school_id) {
            abort(403, 'Akses ditolak: akun Anda belum terasosiasi ke sekolah aktif. Hubungi superuser untuk penugasan sekolah.');
        }

        $requestedSchoolId = $request->query('school_id') ?? $request->input('school_id');
        if ($requestedSchoolId !== null && $requestedSchoolId !== '') {
            if (is_array($requestedSchoolId) || ! is_numeric($requestedSchoolId)) {
                abort(403, 'Akses ditolak: Parameter sekolah tidak valid.');
            }

            if ((int) $requestedSchoolId !== (int) $user->school_id) {
                abort(403, 'Akses ditolak: Anda tidak memiliki izin untuk mengakses pengaturan sekolah lain.');
            }
        }

        $school = $user->school;
        if (! $school || $school->status !== 'active') {
            abort(403, 'Akses ditolak: sekolah Anda tidak aktif atau belum terdaftar.');
        }

        return [
            'schoolId' => (int) $school->id,
            'needsSelection' => false,
            'schools' => collect(),
            'isSuperuser' => false,
        ];
    }

    /**
     * Resolve a concrete school_id for write operations or abort fail-closed.
     */
    private function resolveSchoolIdForWriteOrFail(Request $request): int
    {
        $user = Auth::user();

        if (! $user) {
            abort(403, 'Akses ditolak: autentikasi diperlukan.');
        }

        if ($user->isSuperuser()) {
            $requestedSchoolId = $request->query('school_id') ?? $request->input('school_id');
            if ($requestedSchoolId !== null && $requestedSchoolId !== '') {
                if (is_array($requestedSchoolId) || ! is_numeric($requestedSchoolId)) {
                    abort(404, 'Parameter sekolah tidak valid.');
                }

                $school = School::where('id', (int) $requestedSchoolId)->where('status', 'active')->first();
                if (! $school) {
                    abort(404, 'Sekolah tidak ditemukan atau tidak aktif.');
                }

                return (int) $school->id;
            }

            if ($user->school_id) {
                $school = $user->school;
                if ($school && $school->status === 'active') {
                    return (int) $school->id;
                }
            }

            abort(403, 'Akses ditolak: pilih sekolah aktif sebelum menyimpan pengaturan.');
        }

        if (! $user->school_id) {
            abort(403, 'Akses ditolak: akun Anda belum terasosiasi ke sekolah aktif. Hubungi superuser untuk penugasan sekolah.');
        }

        $requestedSchoolId = $request->query('school_id') ?? $request->input('school_id');
        if ($requestedSchoolId !== null && $requestedSchoolId !== '') {
            if (is_array($requestedSchoolId) || ! is_numeric($requestedSchoolId)) {
                abort(403, 'Akses ditolak: Parameter sekolah tidak valid.');
            }

            if ((int) $requestedSchoolId !== (int) $user->school_id) {
                abort(403, 'Akses ditolak: Anda tidak memiliki izin untuk mengakses pengaturan sekolah lain.');
            }
        }

        $school = $user->school;
        if (! $school || $school->status !== 'active') {
            abort(403, 'Akses ditolak: sekolah Anda tidak aktif atau belum terdaftar.');
        }

        return (int) $school->id;
    }

    /**
     * @return LengthAwarePaginator<int, AuditLog>
     */
    private function emptyAuditLogs(Request $request): LengthAwarePaginator
    {
        return AuditLog::query()
            ->whereRaw('1 = 0')
            ->paginate($this->resolvePerPage($request, 10))
            ->withQueryString()
            ->setPath($request->url());
    }

    /**
     * Display the laboratory settings and audit trail view.
     */
    public function index(Request $request): View
    {
        $context = $this->resolveForIndex($request);
        $defaultThresholds = AgronomicThresholdResolver::defaultFormThresholds();
        $platformBranding = $context['isSuperuser'] ? app(PlatformBrandingService::class)->get() : null;

        if ($context['needsSelection']) {
            $kitConfigService = app(TrainerKitConfigService::class);
            $trainerKitConfig = $kitConfigService->get();
            $suggestedSerialNumber = $kitConfigService->suggestNextSerialNumber();

            $auditSearch = trim((string) $request->query('search', ''));
            $auditRole = trim((string) $request->query('role', ''));

            $auditQuery = AuditLog::with(['user:id,name', 'school:id,name'])
                ->latest('id');

            if ($auditSearch !== '') {
                $like = '%'.mb_strtolower($auditSearch, 'UTF-8').'%';
                $auditQuery->where(function ($q) use ($like): void {
                    $q->whereRaw('LOWER(COALESCE(actor_name, \'\')) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(action, \'\')) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(details, \'\')) LIKE ?', [$like]);
                });
            }

            if ($auditRole !== '') {
                $auditQuery->where('actor_role', $auditRole);
            }

            $globalAuditLogs = $auditQuery
                ->paginate($this->resolvePerPage($request, 12))
                ->withQueryString();

            $superuserStats = [
                'schools_total' => School::count(),
                'schools_active' => School::where('status', 'active')->count(),
                'devices_total' => Device::count(),
                'audit_total' => AuditLog::count(),
                'audit_24h' => AuditLog::where('created_at', '>=', now()->subHours(24))->count(),
            ];

            $setting = (object) [
                'school_id' => null,
                'school_name' => 'Platform Pusat',
                'academic_year' => '2026/2027',
                'semester' => 'Ganjil',
                'course_name' => 'Agribisnis Tanaman Pangan & Hortikultura (ATPH)',
                'lead_teacher' => '-',
                'use_national_modules' => true,
                'sensor_thresholds' => $defaultThresholds,
                'audio_alarm_enabled' => true,
                'auto_sync_interval_sec' => 3,
            ];

            return view('pages.settings.settings', [
                'setting' => $setting,
                'auditLogs' => $globalAuditLogs,
                'isSuperuser' => true,
                'isSuperuserGlobalMode' => true,
                'schools' => $context['schools'],
                'selectedSchoolId' => null,
                'license' => null,
                'customModuleCount' => 0,
                'needsSchoolSelection' => true,
                'platformBranding' => $platformBranding,
                'trainerKitConfig' => $trainerKitConfig,
                'suggestedSerialNumber' => $suggestedSerialNumber,
                'superuserStats' => $superuserStats,
                'simulationStats' => app(PlatformSimulationService::class)->stats(),
                'auditSearch' => $auditSearch,
                'auditRole' => $auditRole,
            ]);
        }

        $schoolId = (int) $context['schoolId'];
        $school = School::find($schoolId);

        $setting = SchoolSetting::where('school_id', $schoolId)->first();

        if (! $setting) {
            $setting = (object) [
                'school_id' => $schoolId,
                'school_name' => $school?->name ?? 'Belum Dikonfigurasi',
                'academic_year' => '2026/2027',
                'semester' => 'Ganjil',
                'course_name' => 'Agribisnis Tanaman Pangan & Hortikultura (ATPH)',
                'lead_teacher' => '-',
                'use_national_modules' => true,
                'sensor_thresholds' => $defaultThresholds,
                'audio_alarm_enabled' => true,
                'auto_sync_interval_sec' => 3,
            ];
        } else {
            $setting->sensor_thresholds = array_merge($defaultThresholds, (array) ($setting->sensor_thresholds ?? []));
        }

        $auditLogs = AuditLog::with('user')
            ->where('school_id', $schoolId)
            ->latest('id')
            ->paginate($this->resolvePerPage($request, 10))
            ->withQueryString();

        $license = SchoolLicense::with(['terms.authorizer', 'latestTerm'])
            ->where('school_id', $schoolId)
            ->first();

        $customModuleCount = ModulePracticum::where('school_id', $schoolId)
            ->where('is_global', false)
            ->count();

        return view('pages.settings.settings', [
            'setting' => $setting,
            'auditLogs' => $auditLogs,
            'isSuperuser' => $context['isSuperuser'],
            'schools' => $context['schools'],
            'selectedSchoolId' => $schoolId,
            'license' => $license,
            'customModuleCount' => $customModuleCount,
            'needsSchoolSelection' => false,
            'platformBranding' => $platformBranding,
        ]);
    }

    /**
     * Update school profile and agronomy thresholds.
     */
    public function updateSchool(Request $request): RedirectResponse
    {
        $schoolId = $this->resolveSchoolIdForWriteOrFail($request);

        $validated = $request->validate([
            'school_name' => 'required|string|max:255',
            'academic_year' => 'required|string|max:50',
            'semester' => 'required|string|max:50',
            'course_name' => 'required|string|max:255',
            'lead_teacher' => 'required|string|max:255',
            'use_national_modules' => 'nullable|boolean',
            'thresholds.minMoisture' => 'required|numeric|min:0|max:100',
            'thresholds.maxMoisture' => 'required|numeric|min:0|max:100|gte:thresholds.minMoisture',
            'thresholds.minPH' => 'required|numeric|min:0|max:14',
            'thresholds.maxPH' => 'required|numeric|min:0|max:14|gte:thresholds.minPH',
            'thresholds.minEC' => 'required|numeric|min:0|max:20000',
            'thresholds.maxEC' => 'required|numeric|min:0|max:20000|gte:thresholds.minEC',
            'thresholds.minNitrogen' => 'required|numeric|min:0|max:1000',
            'thresholds.maxNitrogen' => 'required|numeric|min:0|max:1000|gte:thresholds.minNitrogen',
            'thresholds.minTemperature' => 'nullable|numeric|min:-10|max:100',
            'thresholds.maxTemperature' => 'nullable|numeric|min:-10|max:100'.($request->filled('thresholds.minTemperature') ? '|gte:thresholds.minTemperature' : ''),
            'thresholds.minPhosphorus' => 'nullable|numeric|min:0|max:1000',
            'thresholds.maxPhosphorus' => 'nullable|numeric|min:0|max:1000'.($request->filled('thresholds.minPhosphorus') ? '|gte:thresholds.minPhosphorus' : ''),
            'thresholds.minPotassium' => 'nullable|numeric|min:0|max:1000',
            'thresholds.maxPotassium' => 'nullable|numeric|min:0|max:1000'.($request->filled('thresholds.minPotassium') ? '|gte:thresholds.minPotassium' : ''),
        ], [
            'thresholds.maxMoisture.gte' => 'Kelembapan tanah maksimum harus lebih besar atau sama dengan minimum.',
            'thresholds.maxPH.gte' => 'Derajat keasaman (pH) maksimum harus lebih besar atau sama dengan minimum.',
            'thresholds.maxEC.gte' => 'Konduktivitas listrik (EC) maksimum harus lebih besar atau sama dengan minimum.',
            'thresholds.maxNitrogen.gte' => 'Kadar Nitrogen maksimum harus lebih besar atau sama dengan minimum.',
            'thresholds.maxTemperature.gte' => 'Suhu tanah maksimum harus lebih besar atau sama dengan minimum.',
            'thresholds.maxPhosphorus.gte' => 'Kadar Fosfor maksimum harus lebih besar atau sama dengan minimum.',
            'thresholds.maxPotassium.gte' => 'Kadar Kalium maksimum harus lebih besar atau sama dengan minimum.',
        ]);

        if ($request->has('use_national_modules') && ! $request->boolean('use_national_modules')) {
            $hasCustomModules = ModulePracticum::where('school_id', $schoolId)
                ->where('is_global', false)
                ->exists();

            if (! $hasCustomModules) {
                throw ValidationException::withMessages([
                    'use_national_modules' => 'Sekolah harus memiliki minimal 1 Modul Kustom Sekolah sebelum menonaktifkan Modul Standar Nasional agar jadwal praktikum tetap dapat dibuat.',
                ]);
            }
        }

        $user = Auth::user();

        return DB::transaction(function () use ($schoolId, $validated, $user, $request) {
            $setting = SchoolSetting::firstOrNew(['school_id' => $schoolId]);
            $before = $setting->exists ? [
                'school_name' => $setting->school_name,
                'academic_year' => $setting->academic_year,
                'semester' => $setting->semester,
                'course_name' => $setting->course_name,
                'lead_teacher' => $setting->lead_teacher,
                'use_national_modules' => (bool) ($setting->use_national_modules ?? true),
                'sensor_thresholds' => $setting->sensor_thresholds,
            ] : null;

            $setting->school_name = $validated['school_name'];
            $setting->academic_year = $validated['academic_year'];
            $setting->semester = $validated['semester'];
            $setting->course_name = $validated['course_name'];
            $setting->lead_teacher = $validated['lead_teacher'];
            $setting->use_national_modules = $request->has('use_national_modules')
                ? $request->boolean('use_national_modules')
                : ($setting->exists ? (bool) ($setting->use_national_modules ?? true) : true);
            $setting->sensor_thresholds = $validated['thresholds'];
            $setting->save();

            $after = [
                'school_name' => $setting->school_name,
                'academic_year' => $setting->academic_year,
                'semester' => $setting->semester,
                'course_name' => $setting->course_name,
                'lead_teacher' => $setting->lead_teacher,
                'use_national_modules' => (bool) $setting->use_national_modules,
                'sensor_thresholds' => $setting->sensor_thresholds,
            ];

            $diff = [
                'before' => $before ? self::redactSensitive($before) : null,
                'after' => self::redactSensitive($after),
            ];

            $correlationId = (string) Str::uuid();

            AuditLog::create([
                'school_id' => $schoolId,
                'user_id' => $user?->id,
                'actor_name' => $user?->name ?? 'Admin Laboratorium',
                'actor_role' => $user?->role ?? 'superuser',
                'action' => 'UPDATE_SETTINGS',
                'target_type' => 'SchoolSetting',
                'target_id' => (string) $setting->id,
                'diff' => $diff,
                'correlation_id' => $correlationId,
                'details' => 'Memperbarui profil laboratorium sekolah dan ambang batas sensor tanah.',
                'ip_address' => $request->ip(),
            ]);

            $redirectParams = $user && $user->isSuperuser() ? ['school_id' => $schoolId] : [];

            return redirect()->route('settings.index', $redirectParams)
                ->with('success', 'Konfigurasi profil laboratorium dan ambang batas agronomi berhasil diperbarui.');
        });
    }

    /**
     * Update global platform branding, version, and copyright (superuser only).
     */
    public function updateBranding(Request $request, UpdatePlatformBrandingAction $action): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isSuperuser(), 403, 'Akses ditolak: hanya Superuser yang dapat mengubah identitas platform.');

        $validated = $request->validate([
            'app_version' => ['required', 'string', 'max:50'],
            'app_copyright' => ['required', 'string', 'max:150'],
            'logo_light' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'logo_dark' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'reset_logo_light' => ['nullable', 'boolean'],
            'reset_logo_dark' => ['nullable', 'boolean'],
        ]);

        $action->execute(
            data: [
                'app_version' => $validated['app_version'],
                'app_copyright' => $validated['app_copyright'],
                'reset_logo_light' => $request->boolean('reset_logo_light'),
                'reset_logo_dark' => $request->boolean('reset_logo_dark'),
            ],
            actor: $user,
            logoLight: $request->file('logo_light'),
            logoDark: $request->file('logo_dark'),
            ipAddress: $request->ip() ?? '127.0.0.1',
        );

        $redirectParams = array_filter([
            'school_id' => $request->input('school_id'),
            'tab' => 'branding',
        ]);

        return redirect()->route('settings.index', $redirectParams)
            ->with('success', 'Identitas branding, versi, dan copyright platform berhasil diperbarui.');
    }

    /**
     * Update global Trainer Kit serial format & default hardware config (superuser only).
     */
    public function updateTrainerKitConfig(Request $request, UpdateTrainerKitConfigAction $action): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isSuperuser(), 403, 'Akses ditolak: hanya Superuser yang dapat mengubah standar format Trainer Kit.');

        $validated = $request->validate([
            'model_name' => ['nullable', 'string', 'max:120'],
            'hardware_revision' => ['nullable', 'string', 'max:40'],
            'serial_prefix' => ['nullable', 'string', 'max:60'],
            'serial_digits' => ['nullable', 'integer', 'min:2', 'max:6'],
            'reset_to_default' => ['nullable', 'boolean'],
        ]);

        $action->execute([
            'model_name' => $validated['model_name'] ?? null,
            'hardware_revision' => $validated['hardware_revision'] ?? null,
            'serial_prefix' => $validated['serial_prefix'] ?? null,
            'serial_digits' => $validated['serial_digits'] ?? null,
            'reset_to_default' => $request->boolean('reset_to_default'),
        ], $user, $request->ip());

        $message = $request->boolean('reset_to_default')
            ? 'Standar format Trainer Kit berhasil dikembalikan ke bawaan pabrik.'
            : 'Standar format Trainer Kit berhasil diperbarui.';

        return redirect()->route('settings.index', ['tab' => 'kit-format'])
            ->with('success', $message);
    }

    /**
     * Clear platform branding, trainer kit config, view, and route caches (superuser only).
     */
    public function clearCache(
        Request $request,
        PlatformBrandingService $brandingService,
        TrainerKitConfigService $kitConfigService
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user && $user->isSuperuser(), 403, 'Akses ditolak: hanya Superuser yang dapat membersihkan cache platform.');

        $brandingService->clearCache();
        $kitConfigService->clearCache();
        Artisan::call('view:clear');

        AuditLog::create([
            'school_id' => null,
            'user_id' => $user->id,
            'actor_name' => $user->name,
            'actor_role' => $user->role,
            'action' => 'platform.cache_cleared',
            'target_type' => 'system_cache',
            'target_id' => 'global',
            'diff' => ['caches' => ['platform_branding', 'trainer_kit_config', 'compiled_views']],
            'correlation_id' => (string) Str::uuid(),
            'details' => 'Membersihkan cache branding platform, konfigurasi Trainer Kit, dan view terkompilasi.',
            'ip_address' => $request->ip() ?? '127.0.0.1',
        ]);

        return redirect()->route('settings.index', ['tab' => $request->input('tab', 'branding')])
            ->with('success', 'Cache branding, konfigurasi perangkat, dan tampilan platform berhasil dibersihkan.');
    }

    /**
     * Toggle global platform simulation mode (superuser only).
     * Enabling seeds initial simulation readings; disabling purges only 'simulation' telemetry rows.
     */
    public function toggleSimulationMode(
        Request $request,
        PlatformSimulationService $simulationService
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user && $user->isSuperuser(), 403, 'Akses ditolak: hanya Superuser yang dapat mengubah mode simulasi platform.');

        $validated = $request->validate([
            'enabled' => 'required|boolean',
        ]);

        $enable = (bool) $validated['enabled'];
        $ip = $request->ip() ?? '127.0.0.1';

        if ($enable) {
            $result = $simulationService->enable($user, $ip);
            $message = "Mode Simulasi Global diaktifkan ({$result['seeded']} data awal dibuat dan pemantauan otomatis berjalan).";
        } else {
            $result = $simulationService->disable($user, $ip);
            $message = "Mode Simulasi Global dimatikan dan {$result['deleted_readings']} baris telemetri simulasi telah dibersihkan.";
        }

        return redirect()->route('settings.index')
            ->with('success', $message);
    }

    /**
     * Recursively redact sensitive fields from audit diff data.
     */
    private static function redactSensitive(array $data): array
    {
        $sensitiveKeys = ['password', 'secret', 'token', 'key', 'device_key', 'api_key', 'credential', 'auth'];
        foreach ($data as $k => $v) {
            if (is_array($v)) {
                $data[$k] = self::redactSensitive($v);
            } else {
                foreach ($sensitiveKeys as $sensitive) {
                    if (stripos((string) $k, $sensitive) !== false) {
                        $data[$k] = '[REDACTED]';
                        break;
                    }
                }
            }
        }

        return $data;
    }
}
