<?php

namespace App\Http\Controllers\Admin;

use App\Actions\License\InitializeSchoolLicenseAction;
use App\Http\Controllers\Controller;
use App\Models\ActivitySchedule;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Device;
use App\Models\District;
use App\Models\ModulePracticum;
use App\Models\Province;
use App\Models\Regency;
use App\Models\School;
use App\Models\SchoolSetting;
use App\Models\StudentReport;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\Hardware\DeviceAvailabilityResolver;
use App\Services\License\SchoolLicenseResolver;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SchoolMasterController extends Controller
{
    /**
     * Display a listing of all tenant schools across the platform.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', School::class);

        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');
        $provinceCode = $request->query('province_code');
        $regencyCode = $request->query('regency_code');

        $query = School::with(['provinceRelation', 'regencyRelation', 'districtRelation'])
            ->withCount(['users', 'devices', 'trainerKitInventories', 'schedules', 'auditLogs']);

        if (! empty($search)) {
            $tokens = array_filter(preg_split('/\s+/', trim($search)));

            foreach ($tokens as $token) {
                $lowerToken = mb_strtolower($token, 'UTF-8');
                $like = "%{$lowerToken}%";

                $query->where(function ($q) use ($like, $lowerToken) {
                    $q->whereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(npsn, \'\')) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(slug, \'\')) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(city, \'\')) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(province, \'\')) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(address, \'\')) LIKE ?', [$like])
                        ->orWhereHas('provinceRelation', function ($sub) use ($like) {
                            $sub->whereRaw('LOWER(name) LIKE ?', [$like])
                                ->orWhereRaw('LOWER(code) LIKE ?', [$like]);
                        })
                        ->orWhereHas('regencyRelation', function ($sub) use ($like) {
                            $sub->whereRaw('LOWER(name) LIKE ?', [$like])
                                ->orWhereRaw('LOWER(code) LIKE ?', [$like]);
                        })
                        ->orWhereHas('districtRelation', function ($sub) use ($like) {
                            $sub->whereRaw('LOWER(name) LIKE ?', [$like]);
                        });

                    if ($lowerToken === 'aktif' || $lowerToken === 'active') {
                        $q->orWhere('status', 'active');
                    } elseif ($lowerToken === 'nonaktif' || $lowerToken === 'inactive' || $lowerToken === 'arsip') {
                        $q->orWhere('status', 'inactive');
                    }
                });
            }
        }

        if (! empty($status) && in_array($status, ['active', 'inactive'], true)) {
            $query->where('status', $status);
        }

        if (! empty($provinceCode)) {
            $query->where('province_code', $provinceCode);
        }

        if (! empty($regencyCode)) {
            $query->where('regency_code', $regencyCode);
        }

        // Compute summary metrics matching active filter scope
        $summaryQuery = clone $query;
        $filteredSchoolIds = (clone $query)->pluck('id');

        $summary = [
            'total_schools' => $summaryQuery->count(),
            'active_schools' => (clone $query)->where('status', 'active')->count(),
            'inactive_schools' => (clone $query)->where('status', 'inactive')->count(),
            'total_users' => User::whereIn('school_id', $filteredSchoolIds)->count(),
            'total_devices' => Device::whereIn('school_id', $filteredSchoolIds)->count(),
            'npsn_verified' => (clone $query)->whereNotNull('npsn')->where('npsn', '!=', '')->count(),
        ];

        $schools = $query->orderBy('name')->paginate($this->resolvePerPage($request, 10))->withQueryString();
        $provinces = Province::orderBy('name')->get();
        $regencies = ! empty($provinceCode)
            ? Regency::where('province_code', $provinceCode)->orderBy('name')->get()
            : collect();

        return view('pages.master.schools.index', compact('schools', 'search', 'status', 'provinceCode', 'regencyCode', 'provinces', 'regencies', 'summary'));
    }

    /**
     * Show the form for creating a new tenant school.
     */
    public function create(): View
    {
        Gate::authorize('create', School::class);

        $provinces = Province::orderBy('name')->get();

        return view('pages.master.schools.create', compact('provinces'));
    }

    /**
     * Store a newly created school in the global tenant registry.
     */
    public function store(Request $request, InitializeSchoolLicenseAction $initLicenseAction): RedirectResponse
    {
        Gate::authorize('create', School::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'npsn' => ['nullable', 'digits:8', 'unique:schools,npsn'],
            'slug' => ['nullable', 'string', 'max:100', 'unique:schools,slug'],
            'province_code' => ['required', 'string', 'exists:provinces,code'],
            'regency_code' => ['required', 'string', 'exists:regencies,code'],
            'district_code' => ['nullable', 'string', 'exists:districts,code'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'min:7', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'status' => ['required', 'in:active,inactive'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'coordinate_source' => ['nullable', 'string', 'max:50'],
        ], [
            'name.required' => 'Nama sekolah wajib diisi.',
            'npsn.digits' => 'NPSN harus berupa 8 digit angka.',
            'npsn.unique' => 'NPSN sudah terdaftar pada sekolah lain.',
            'slug.unique' => 'Slug sekolah sudah digunakan.',
            'province_code.required' => 'Provinsi wajib dipilih.',
            'regency_code.required' => 'Kabupaten/Kota wajib dipilih.',
            'phone.regex' => 'Format nomor telepon tidak valid. Gunakan angka atau format telepon resmi (+, -, ()).',
            'phone.min' => 'Nomor telepon minimal 7 karakter.',
            'phone.max' => 'Nomor telepon maksimal 20 karakter.',
        ]);

        // Hierarchical validation: Regency must belong to Province
        $regency = Regency::where('code', $validated['regency_code'])
            ->where('province_code', $validated['province_code'])
            ->first();

        if (! $regency) {
            throw ValidationException::withMessages([
                'regency_code' => 'Kabupaten/Kota yang dipilih tidak berada di bawah Provinsi terkait.',
            ]);
        }

        // Hierarchical validation: District must belong to Regency
        if (! empty($validated['district_code'])) {
            $district = District::where('code', $validated['district_code'])
                ->where('regency_code', $validated['regency_code'])
                ->first();

            if (! $district) {
                throw ValidationException::withMessages([
                    'district_code' => 'Kecamatan yang dipilih tidak berada di bawah Kabupaten/Kota terkait.',
                ]);
            }
        }

        // Generate slug if empty
        if (empty($validated['slug'])) {
            $baseSlug = Str::slug($validated['name']);
            $slug = $baseSlug;
            $counter = 1;
            while (School::where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }
            $validated['slug'] = $slug;
        }

        // Auto-resolve legacy text columns for non-breaking compatibility
        $province = Province::find($validated['province_code']);
        $validated['province'] = $province?->name ?? '';
        $validated['city'] = $regency->name;

        // Coordinate handling on new school record: auto-verify when coordinates are provided
        if (! empty($validated['latitude']) && ! empty($validated['longitude'])) {
            $validated['coordinate_source'] = $validated['coordinate_source'] ?? 'manual_input';
            $validated['coordinate_verified_at'] = now();
            $validated['coordinate_verified_by'] = Auth::id();
        } else {
            $validated['latitude'] = null;
            $validated['longitude'] = null;
            $validated['coordinate_source'] = null;
            $validated['coordinate_verified_at'] = null;
            $validated['coordinate_verified_by'] = null;
        }

        $school = DB::transaction(function () use ($validated, $initLicenseAction) {
            $school = School::create($validated);

            // Provision initial empty school settings
            SchoolSetting::firstOrCreate([
                'school_id' => $school->id,
            ], [
                'school_name' => $school->name,
                'auto_refresh_interval' => 10,
                'chart_history_points' => 30,
            ]);

            // Auto-provision canonical LMS license record if school is active
            if ($school->status === 'active') {
                $initLicenseAction->execute($school, [
                    'notes' => 'Registri lisensi resmi diinisialisasi otomatis saat pendaftaran sekolah.',
                    'recorded_by' => Auth::id(),
                ]);
            }

            // Append-only audit record
            $user = Auth::user();
            AuditLog::create([
                'school_id' => $school->id,
                'user_id' => $user?->id,
                'actor_name' => $user?->name ?? 'Superuser',
                'actor_role' => $user?->role ?? 'superuser',
                'action' => 'school.created',
                'target_type' => 'school',
                'target_id' => (string) $school->id,
                'diff' => $validated,
                'correlation_id' => (string) Str::uuid(),
                'details' => "Tenant school created: {$school->name} (Slug: {$school->slug})",
                'ip_address' => request()->ip(),
            ]);

            return $school;
        });

        return redirect()->route('master.schools.index')
            ->with('success', "Sekolah '{$school->name}' berhasil ditambahkan ke direktori master.");
    }

    /**
     * Display detailed information of a specific school (School Workspace Hub).
     */
    public function show(
        School $school,
        SchoolLicenseResolver $licenseResolver,
        DeviceAvailabilityResolver $availability
    ): View {
        Gate::authorize('view', $school);

        $school->load([
            'provinceRelation',
            'regencyRelation',
            'districtRelation',
            'schoolSetting',
            'coordinateVerifiedBy',
            'license.terms',
        ]);
        $school->loadCount(['devices', 'schedules', 'classrooms']);

        // License Resolution
        $today = Carbon::today('Asia/Jakarta');
        $license = $school->license;
        $licenseResolution = $license ? $licenseResolver->resolve($license, $today) : null;
        $licenseTerms = $license ? $license->terms()->orderByDesc('start_date')->get() : collect();

        // Academic counts
        $studentsCount = User::where('school_id', $school->id)->where('role', 'siswa')->count();
        $teachersCount = User::where('school_id', $school->id)->where('role', 'guru')->count();
        $adminsCount = User::where('school_id', $school->id)->whereIn('role', ['admin', 'admin_sekolah'])->count();

        // Classrooms & Students
        $classrooms = Classroom::where('school_id', $school->id)
            ->with(['homeroomTeacher', 'groups'])
            ->withCount('profiles')
            ->orderBy('name')
            ->get();

        $students = User::where('school_id', $school->id)
            ->where('role', 'siswa')
            ->with(['profile.classroom', 'profile.studentGroup'])
            ->orderBy('name')
            ->take(50)
            ->get();

        // Teachers & School Admins
        $teachers = User::where('school_id', $school->id)
            ->where('role', 'guru')
            ->with('profile')
            ->orderBy('name')
            ->get();

        $schoolAdmins = User::where('school_id', $school->id)
            ->whereIn('role', ['admin', 'admin_sekolah'])
            ->orderBy('name')
            ->get();

        // Trainer Kits with Availability
        $devices = Device::where('school_id', $school->id)
            ->with(['calibrationProfiles'])
            ->orderBy('code')
            ->get();
        $devices = $availability->applyToCollection($devices);

        // Schedules
        $schedules = ActivitySchedule::where('school_id', $school->id)
            ->with(['device', 'classroom', 'participants.user'])
            ->latest('activity_date')
            ->take(20)
            ->get();

        // Reports (LKS)
        $reports = StudentReport::whereHas('user', fn ($u) => $u->where('school_id', $school->id))
            ->with(['user.profile', 'module', 'device'])
            ->latest()
            ->take(20)
            ->get();
        $reportsCount = StudentReport::whereHas('user', fn ($u) => $u->where('school_id', $school->id))->count();

        // Modules (Kurikulum & Modul Praktikum)
        $modules = ModulePracticum::forSchool($school->id)
            ->with(['creator', 'school'])
            ->withCount(['studentReports' => function ($q) use ($school) {
                $q->whereHas('user', fn ($u) => $u->where('school_id', $school->id));
            }])
            ->orderBy('meeting_number')
            ->get();
        $modulesCount = $modules->count();

        return view('pages.master.schools.show', compact(
            'school',
            'license',
            'licenseResolution',
            'licenseTerms',
            'studentsCount',
            'teachersCount',
            'adminsCount',
            'classrooms',
            'students',
            'teachers',
            'schoolAdmins',
            'devices',
            'schedules',
            'reports',
            'reportsCount',
            'modules',
            'modulesCount'
        ));
    }

    /**
     * Provision or assign a School Admin for a specific school.
     */
    public function storeAdmin(Request $request, School $school): RedirectResponse
    {
        Gate::authorize('update', $school);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $admin = DB::transaction(function () use ($validated, $school) {
            $admin = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => bcrypt($validated['password']),
                'role' => 'admin_sekolah',
                'school_id' => $school->id,
                'is_active' => true,
                'must_change_password' => true,
            ]);

            UserProfile::create([
                'user_id' => $admin->id,
                'type' => 'guru',
                'specialization' => 'Administrator Institusi',
            ]);

            AuditLog::create([
                'school_id' => $school->id,
                'user_id' => Auth::id(),
                'actor_name' => Auth::user()?->name ?? 'Superuser',
                'actor_role' => Auth::user()?->role ?? 'superuser',
                'action' => 'school_admin.provisioned',
                'target_type' => 'user',
                'target_id' => (string) $admin->id,
                'details' => "Akun Admin Sekolah dibuat: {$admin->name} ({$admin->email}) untuk sekolah {$school->name}",
                'ip_address' => request()->ip(),
            ]);

            return $admin;
        });

        return redirect()->route('master.schools.show', ['school' => $school, 'tab' => 'teachers'])
            ->with('success', "Akun Admin Sekolah '{$admin->name}' ({$admin->email}) berhasil dibuat.");
    }

    /**
     * Show the form for editing the specified school.
     */
    public function edit(School $school): View
    {
        Gate::authorize('update', $school);

        $school->load(['license.terms']);

        $provinces = Province::orderBy('name')->get();
        $regencies = $school->province_code
            ? Regency::where('province_code', $school->province_code)->orderBy('name')->get()
            : collect();
        $districts = $school->regency_code
            ? District::where('regency_code', $school->regency_code)->orderBy('name')->get()
            : collect();

        return view('pages.master.schools.edit', compact('school', 'provinces', 'regencies', 'districts'));
    }

    /**
     * Update the specified school in the global tenant registry.
     */
    public function update(
        Request $request,
        School $school,
        InitializeSchoolLicenseAction $initLicenseAction
    ): RedirectResponse {
        Gate::authorize('update', $school);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'npsn' => ['nullable', 'digits:8', Rule::unique('schools', 'npsn')->ignore($school->id)],
            'slug' => ['required', 'string', 'max:100', Rule::unique('schools', 'slug')->ignore($school->id)],
            'province_code' => ['required', 'string', 'exists:provinces,code'],
            'regency_code' => ['required', 'string', 'exists:regencies,code'],
            'district_code' => ['nullable', 'string', 'exists:districts,code'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'min:7', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'status' => ['required', 'in:active,inactive'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'coordinate_source' => ['nullable', 'string', 'max:50'],
        ], [
            'name.required' => 'Nama sekolah wajib diisi.',
            'npsn.digits' => 'NPSN harus berupa 8 digit angka.',
            'npsn.unique' => 'NPSN sudah terdaftar pada sekolah lain.',
            'slug.required' => 'Slug sekolah wajib diisi.',
            'slug.unique' => 'Slug sekolah sudah digunakan.',
            'province_code.required' => 'Provinsi wajib dipilih.',
            'regency_code.required' => 'Kabupaten/Kota wajib dipilih.',
            'phone.regex' => 'Format nomor telepon tidak valid. Gunakan angka atau format telepon resmi (+, -, ()).',
            'phone.min' => 'Nomor telepon minimal 7 karakter.',
            'phone.max' => 'Nomor telepon maksimal 20 karakter.',
        ]);

        // Hierarchical validation: Regency must belong to Province
        $regency = Regency::where('code', $validated['regency_code'])
            ->where('province_code', $validated['province_code'])
            ->first();

        if (! $regency) {
            throw ValidationException::withMessages([
                'regency_code' => 'Kabupaten/Kota yang dipilih tidak berada di bawah Provinsi terkait.',
            ]);
        }

        // Hierarchical validation: District must belong to Regency
        if (! empty($validated['district_code'])) {
            $district = District::where('code', $validated['district_code'])
                ->where('regency_code', $validated['regency_code'])
                ->first();

            if (! $district) {
                throw ValidationException::withMessages([
                    'district_code' => 'Kecamatan yang dipilih tidak berada di bawah Kabupaten/Kota terkait.',
                ]);
            }
        }

        // Auto-resolve legacy text columns
        $province = Province::find($validated['province_code']);
        $validated['province'] = $province?->name ?? '';
        $validated['city'] = $regency->name;

        $latChanged = (string) ($validated['latitude'] ?? '') !== (string) ($school->latitude ?? '');
        $lngChanged = (string) ($validated['longitude'] ?? '') !== (string) ($school->longitude ?? '');

        if (! empty($validated['latitude']) && ! empty($validated['longitude'])) {
            $validated['coordinate_source'] = $validated['coordinate_source'] ?? 'manual_input';
            $validated['coordinate_verified_at'] = $school->coordinate_verified_at ?? now();
            $validated['coordinate_verified_by'] = $school->coordinate_verified_by ?? Auth::id();
            if ($latChanged || $lngChanged) {
                $validated['coordinate_verified_at'] = now();
                $validated['coordinate_verified_by'] = Auth::id();
            }
        } else {
            $validated['latitude'] = null;
            $validated['longitude'] = null;
            $validated['coordinate_source'] = null;
            $validated['coordinate_verified_at'] = null;
            $validated['coordinate_verified_by'] = null;
        }

        $oldAttributes = $school->only(['name', 'npsn', 'slug', 'province_code', 'regency_code', 'district_code', 'status', 'address', 'phone', 'latitude', 'longitude']);

        DB::transaction(function () use ($school, $validated, $oldAttributes, $initLicenseAction) {
            $school->update($validated);

            // Auto-provision canonical LMS license record if school is now active and has no license
            if ($school->status === 'active' && ! $school->license()->exists()) {
                $initLicenseAction->execute($school, [
                    'notes' => 'Registri lisensi resmi diinisialisasi otomatis saat aktivasi status sekolah.',
                    'recorded_by' => Auth::id(),
                ]);
            }

            $user = Auth::user();
            AuditLog::create([
                'school_id' => $school->id,
                'user_id' => $user?->id,
                'actor_name' => $user?->name ?? 'Superuser',
                'actor_role' => $user?->role ?? 'superuser',
                'action' => 'school.updated',
                'target_type' => 'school',
                'target_id' => (string) $school->id,
                'diff' => [
                    'before' => $oldAttributes,
                    'after' => $school->only(array_keys($oldAttributes)),
                ],
                'correlation_id' => (string) Str::uuid(),
                'details' => "Tenant school updated: {$school->name}",
                'ip_address' => request()->ip(),
            ]);
        });

        return redirect()->route('master.schools.index')
            ->with('success', "Data sekolah '{$school->name}' berhasil diperbarui.");
    }

    /**
     * Toggle active/inactive status of a tenant school.
     */
    public function toggleStatus(School $school, InitializeSchoolLicenseAction $initLicenseAction): RedirectResponse
    {
        Gate::authorize('toggleStatus', $school);

        $newStatus = $school->status === 'active' ? 'inactive' : 'active';
        $oldStatus = $school->status;

        DB::transaction(function () use ($school, $newStatus, $oldStatus, $initLicenseAction) {
            $school->status = $newStatus;
            $school->save();

            // Auto-provision canonical LMS license record if school is toggled to active and has no license
            if ($newStatus === 'active' && ! $school->license()->exists()) {
                $initLicenseAction->execute($school, [
                    'notes' => 'Registri lisensi resmi diinisialisasi otomatis saat aktivasi status sekolah.',
                    'recorded_by' => Auth::id(),
                ]);
            }

            $user = Auth::user();
            AuditLog::create([
                'school_id' => $school->id,
                'user_id' => $user?->id,
                'actor_name' => $user?->name ?? 'Superuser',
                'actor_role' => $user?->role ?? 'superuser',
                'action' => 'school.status_changed',
                'target_type' => 'school',
                'target_id' => (string) $school->id,
                'diff' => [
                    'status' => [
                        'before' => $oldStatus,
                        'after' => $newStatus,
                    ],
                ],
                'correlation_id' => (string) Str::uuid(),
                'details' => "Status sekolah diubah dari {$oldStatus} menjadi {$newStatus}",
                'ip_address' => request()->ip(),
            ]);
        });

        $label = $newStatus === 'active' ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->back()
            ->with('success', "Sekolah '{$school->name}' berhasil {$label}.");
    }

    /**
     * Delete the school if it contains zero linked records.
     */
    public function destroy(School $school): RedirectResponse
    {
        Gate::authorize('delete', $school);

        $userCount = $school->users()->count();
        $deviceCount = $school->devices()->count();
        $scheduleCount = $school->schedules()->count();
        $auditCount = $school->auditLogs()->count();

        if ($userCount > 0 || $deviceCount > 0 || $scheduleCount > 0 || $auditCount > 0) {
            $reasons = [];
            if ($userCount > 0) {
                $reasons[] = "{$userCount} pengguna";
            }
            if ($deviceCount > 0) {
                $reasons[] = "{$deviceCount} perangkat";
            }
            if ($scheduleCount > 0) {
                $reasons[] = "{$scheduleCount} jadwal";
            }
            if ($auditCount > 0) {
                $reasons[] = "{$auditCount} riwayat audit";
            }

            return redirect()->back()
                ->with('error', "Sekolah '{$school->name}' tidak dapat dihapus karena masih memiliki ".implode(', ', $reasons).'. Silakan nonaktifkan status sekolah (inactive) untuk mengarsipkan.');
        }

        $schoolName = $school->name;
        $schoolId = $school->id;

        DB::transaction(function () use ($school, $schoolId, $schoolName) {
            $user = Auth::user();
            AuditLog::create([
                'school_id' => null,
                'user_id' => $user?->id,
                'actor_name' => $user?->name ?? 'Superuser',
                'actor_role' => $user?->role ?? 'superuser',
                'action' => 'school.deleted',
                'target_type' => 'school',
                'target_id' => (string) $schoolId,
                'diff' => [
                    'deleted_school_name' => $schoolName,
                ],
                'correlation_id' => (string) Str::uuid(),
                'details' => "Tenant school deleted: {$schoolName} (ID: {$schoolId})",
                'ip_address' => request()->ip(),
            ]);

            $school->schoolSetting()?->delete();
            $school->delete();
        });

        return redirect()->route('master.schools.index')
            ->with('success', "Sekolah '{$schoolName}' berhasil dihapus dari direktori.");
    }

    /**
     * Explicitly verify geographic coordinates for a partner school.
     */
    public function verifyCoordinates(Request $request, School $school): RedirectResponse
    {
        Gate::authorize('update', $school);

        if ($school->latitude === null || $school->longitude === null) {
            return redirect()->back()
                ->with('error', 'Sekolah belum memiliki data koordinat untuk diverifikasi.');
        }

        $user = Auth::user();

        DB::transaction(function () use ($school, $user, $request) {
            $school->update([
                'coordinate_verified_at' => now(),
                'coordinate_verified_by' => $user?->id,
            ]);

            AuditLog::create([
                'school_id' => $school->id,
                'user_id' => $user?->id,
                'actor_name' => $user?->name ?? 'Superuser',
                'actor_role' => $user?->role ?? 'superuser',
                'action' => 'school.coordinates_verified',
                'target_type' => 'school',
                'target_id' => (string) $school->id,
                'correlation_id' => (string) Str::uuid(),
                'details' => "Koordinat geografis diverifikasi: Lat {$school->latitude}, Lng {$school->longitude}",
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()->back()
            ->with('success', "Koordinat geografis sekolah '{$school->name}' berhasil diverifikasi oleh {$user?->name}.");
    }

    /**
     * Revoke geographic coordinate verification for a partner school.
     */
    public function unverifyCoordinates(Request $request, School $school): RedirectResponse
    {
        Gate::authorize('update', $school);

        $user = Auth::user();

        DB::transaction(function () use ($school, $user, $request) {
            $school->update([
                'coordinate_verified_at' => null,
                'coordinate_verified_by' => null,
            ]);

            AuditLog::create([
                'school_id' => $school->id,
                'user_id' => $user?->id,
                'actor_name' => $user?->name ?? 'Superuser',
                'actor_role' => $user?->role ?? 'superuser',
                'action' => 'school.coordinates_unverified',
                'target_type' => 'school',
                'target_id' => (string) $school->id,
                'correlation_id' => (string) Str::uuid(),
                'details' => "Status verifikasi koordinat dicabut untuk sekolah {$school->name}",
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()->back()
            ->with('success', "Status verifikasi koordinat sekolah '{$school->name}' berhasil dicabut.");
    }
}
