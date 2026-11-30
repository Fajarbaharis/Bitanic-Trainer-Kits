@extends('layouts.app')

@section('content')
<div x-data="{
    activeTab: '{{ request('tab', (!empty(request('classroom_id')) || !empty(request('department_id'))) ? 'classes' : 'profile') }}',
    teacherSubTab: '{{ request('subtab', (request('teachers_page') || request('teachers_per_page')) ? 'teachers' : 'admins') }}',
    showCreateTeacherModal: false,
    showEditTeacherModal: false,
    editTeacherData: { id: null, name: '', email: '', identifier_number: '', department: '', specialization: '', classroom_id: '', phone: '', action_url: '' },
    showCreateAdminModal: false,
    showEditAdminModal: false,
    editAdminData: { id: null, name: '', email: '', phone: '', is_active: true, action_url: '' },
    showDepartmentModal: false,
    showEditDepartmentModal: false,
    showClassModal: false,
    showEditClassModal: false,
    showAddStudentModal: false,
    showHomeroomModal: false,
    showGroupModal: false,
    showEditGroupModal: false,
    showAllocateStudentModal: false,
    deptViewMode: '{{ $deptViewMode ?? 'card' }}',
    classWorkspaceTab: '{{ request('class_tab', 'students') }}',
    targetGroup: { id: null, name: '' },
    selectedStudentIds: [],
    modalSearch: '',
    modalFilter: 'unassigned',
    studentsPool: @js($allClassStudents ?? []),
    tableSelectedStudentIds: [],
    tableTargetGroupId: '',
    editDepartmentData: { id: null, code: '', name: '', description: '', is_active: true },
    editClassData: { id: null, name: '', department_id: '{{ $selectedDepartment?->id ?? '' }}', academic_year: '', homeroom_teacher_id: '', description: '' },
    editGroupData: { id: null, name: '', device_id: '', leader_id: '', notes: '' },
    allocateStudentData: { student_id: '', student_group_id: '', assigned_kit_id: '' },

    init() {
        this.$watch('activeTab', (tab) => {
            const url = new URL(window.location);
            if (tab === 'profile') {
                url.searchParams.delete('tab');
            } else {
                url.searchParams.set('tab', tab);
            }
            window.history.replaceState({}, '', url);
        });

        this.$watch('teacherSubTab', (subtab) => {
            const url = new URL(window.location);
            if (subtab && subtab !== 'admins') {
                url.searchParams.set('subtab', subtab);
            } else {
                url.searchParams.delete('subtab');
            }
            window.history.replaceState({}, '', url);
        });

        this.$watch('classWorkspaceTab', (tab) => {
            const url = new URL(window.location);
            if (tab && tab !== 'students') {
                url.searchParams.set('class_tab', tab);
            } else {
                url.searchParams.delete('class_tab');
            }
            window.history.replaceState({}, '', url);
        });

        window.addEventListener('popstate', () => {
            const params = new URLSearchParams(window.location.search);
            this.activeTab = params.get('tab') || 'profile';
            this.teacherSubTab = params.get('subtab') || ((params.get('teachers_page') || params.get('teachers_per_page') || params.get('teachers_q')) ? 'teachers' : 'admins');
        });
    },

    openEditTeacher(teacher, profile) {
        this.editTeacherData = {
            id: teacher.id,
            name: teacher.name,
            email: teacher.email,
            identifier_number: profile ? (profile.identifier_number || '') : '',
            department: profile ? (profile.department || '') : '',
            specialization: profile ? (profile.specialization || '') : '',
            classroom_id: profile ? (profile.classroom_id || '') : '',
            phone: profile ? (profile.phone || '') : '',
            action_url: '/master-data/guru/' + teacher.id
        };
        this.showEditTeacherModal = true;
    },

    openEditAdmin(admin, profile) {
        this.editAdminData = {
            id: admin.id,
            name: admin.name,
            email: admin.email,
            phone: profile ? (profile.phone || '') : '',
            is_active: !!admin.is_active,
            action_url: '/users/' + admin.id
        };
        const passwordInput = document.getElementById('edit_admin_password');
        if (passwordInput) passwordInput.value = '';
        this.showEditAdminModal = true;
    },

    openEditDepartment(dept) {
        this.editDepartmentData = {
            id: dept.id,
            code: dept.code,
            name: dept.name,
            description: dept.description || '',
            is_active: Boolean(dept.is_active)
        };
        this.showEditDepartmentModal = true;
    },

    openEditClass(cls) {
        this.editClassData = {
            id: cls.id,
            name: cls.name,
            department_id: cls.department_id || '{{ $selectedDepartment?->id ?? '' }}',
            academic_year: cls.academic_year || '',
            homeroom_teacher_id: cls.homeroom_teacher_id || '',
            description: cls.description || ''
        };
        this.showEditClassModal = true;
    },

    openEditGroup(grp) {
        this.editGroupData = {
            id: grp.id,
            name: grp.name,
            device_id: grp.device_id || '',
            leader_id: grp.leader_id || '',
            notes: grp.notes || ''
        };
        this.showEditGroupModal = true;
    },

    openAllocateModal(groupId, groupName) {
        this.targetGroup = { id: groupId, name: groupName };
        this.selectedStudentIds = [];
        this.modalSearch = '';
        this.modalFilter = 'unassigned';
        this.showAllocateStudentModal = true;
    },

    toggleTableSelectAll(pageIds) {
        const allSelected = pageIds.length > 0 && pageIds.every(id => this.tableSelectedStudentIds.includes(id));
        if (allSelected) {
            this.tableSelectedStudentIds = this.tableSelectedStudentIds.filter(id => !pageIds.includes(id));
        } else {
            this.tableSelectedStudentIds = Array.from(new Set([...this.tableSelectedStudentIds, ...pageIds]));
        }
    },

    get filteredPoolStudents() {
        const q = (this.modalSearch || '').toLowerCase().trim();
        return this.studentsPool.filter(s => {
            const matchesSearch = !q || (s.name && s.name.toLowerCase().includes(q)) || (s.identifier_number && s.identifier_number.toLowerCase().includes(q)) || (s.email && s.email.toLowerCase().includes(q));
            if (!matchesSearch) return false;

            if (this.modalFilter === 'unassigned') {
                return !s.student_group_id;
            }
            return true;
        });
    },

    toggleSelectAll() {
        const visible = this.filteredPoolStudents;
        const allSelected = visible.every(s => this.selectedStudentIds.includes(s.id));
        if (allSelected) {
            const visibleIds = visible.map(s => s.id);
            this.selectedStudentIds = this.selectedStudentIds.filter(id => !visibleIds.includes(id));
        } else {
            const newIds = new Set([...this.selectedStudentIds, ...visible.map(s => s.id)]);
            this.selectedStudentIds = Array.from(newIds);
        }
    }
}" class="max-w-7xl mx-auto space-y-6">

    <!-- Breadcrumb & Hub Header -->
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 font-medium mb-1">
                <a href="{{ route('master.schools.index') }}" class="hover:text-slate-800 transition-colors">Master Direktori Sekolah</a>
                <span>/</span>
                <span class="text-slate-800 font-semibold">{{ $school->name }}</span>
                <span>/</span>
                <span class="text-emerald-700 font-semibold">School Workspace Hub</span>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">
                    {{ $school->name }}
                </h1>

                <!-- License Status Badge -->
                @php
                    $totalKitsCount = $school->trainerKitInventories?->count() ?? 0;
                    $handedOverKitsCount = $school->trainerKitInventories?->whereNotNull('handover_date')->count() ?? 0;
                    $licStatus = $licenseResolution['status'] ?? ($license ? $license->computed_status : 'uninitialized');
                    $licStatusLabel = match($licStatus) {
                        'active' => 'Aktif',
                        'pending' => ($totalKitsCount === 0 ? 'Belum Ada Unit' : ($handedOverKitsCount > 0 ? 'Siap Diaktivasi' : 'Menunggu BAST Unit')),
                        'expired' => 'Kedaluwarsa',
                        default => 'Belum Ada Lisensi',
                    };
                    $licBadgeColor = match($licStatus) {
                        'active' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                        'pending' => ($totalKitsCount === 0 ? 'bg-slate-100 text-slate-700 border-slate-200' : ($handedOverKitsCount > 0 ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200')),
                        'expired' => 'bg-rose-50 text-rose-800 border-rose-200',
                        default => 'bg-slate-100 text-slate-600 border-slate-200',
                    };
                @endphp
            </div>
        </div>

        <!-- Quick Hub Actions -->
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <!-- Edit School Profile -->
            <a
                href="{{ route('master.schools.edit', $school) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 shadow-2xs transition-colors"
            >
                <i data-lucide="edit" class="w-3.5 h-3.5 text-slate-500"></i>
                <span>Edit Profil</span>
            </a>

            <!-- Toggle Active Status with Global Modal -->
            <button
                type="button"
                @click="$dispatch('open-confirm-modal', {
                    actionUrl: '{{ route('master.schools.toggle-status', $school) }}',
                    method: 'PATCH',
                    theme: 'info',
                    countdown: 0,
                    title: 'Ubah Status Operasional Sekolah',
                    badge: 'Status Operasional',
                    itemName: '{{ $school->name }}',
                    itemDetails: 'Mengubah status sekolah ini menjadi {{ $school->status === 'active' ? 'Nonaktif (akses pengguna sekolah akan ditangguhkan)' : 'Aktif (seluruh layanan dan akses LMS dapat digunakan)' }}.',
                    confirmText: 'Ya, {{ $school->status === 'active' ? 'Nonaktifkan Sekolah' : 'Aktifkan Sekolah' }}'
                })"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold rounded-xl transition-colors cursor-pointer {{ $school->status === 'active' ? 'bg-amber-50 border border-amber-200 text-amber-800 hover:bg-amber-100' : 'bg-emerald-50 border border-emerald-200 text-emerald-800 hover:bg-emerald-100' }}"
            >
                <i data-lucide="{{ $school->status === 'active' ? 'power-off' : 'power' }}" class="w-3.5 h-3.5"></i>
                <span>{{ $school->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}</span>
            </button>
        </div>
    </div>

    <x-validation-errors />

    <!-- Key Associated Resource Metric Cards (4 Cards) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Siswa Terdaftar -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-medium text-slate-500">Siswa Praktikan</span>
                <div class="w-8 h-8 rounded-lg bg-teal-50 text-teal-700 flex items-center justify-center">
                    <i data-lucide="graduation-cap" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <p class="text-3xl font-bold text-slate-900 font-tabular">{{ $studentsCount }}</p>
                <p class="text-[11px] text-slate-400 mt-0.5">Tersebar di {{ $classrooms->count() }} rombongan belajar</p>
            </div>
            <div class="pt-2 mt-2 border-t border-slate-100">
                <button @click="activeTab = 'classes'" class="text-[11px] font-semibold text-teal-700 hover:text-teal-800 inline-flex items-center gap-1">
                    <span>Lihat Daftar Kelas & Siswa</span>
                    <i data-lucide="arrow-right" class="w-3 h-3"></i>
                </button>
            </div>
        </div>

        <!-- 2. Tenaga Pendidik & Admin -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-medium text-slate-500">Guru &amp; Admin Sekolah</span>
                <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-700 flex items-center justify-center">
                    <i data-lucide="users" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <div class="flex items-baseline gap-2">
                    <span class="text-3xl font-bold text-slate-900 font-tabular">{{ $teachersCount }}</span>
                    <span class="text-xs text-slate-500">Guru</span>
                    <span class="text-slate-300">•</span>
                    <span class="text-sm font-semibold text-slate-700 font-tabular">{{ $adminsCount }}</span>
                    <span class="text-xs text-slate-500">Admin</span>
                </div>
                <p class="text-[11px] text-slate-400 mt-0.5">Pengampu lab & pengelola data warga sekolah</p>
            </div>
            <div class="pt-2 mt-2 border-t border-slate-100">
                <button @click="activeTab = 'teachers'" class="text-[11px] font-semibold text-indigo-700 hover:text-indigo-800 inline-flex items-center gap-1">
                    <span>Kelola Pengajar & Admin</span>
                    <i data-lucide="arrow-right" class="w-3 h-3"></i>
                </button>
            </div>
        </div>

        <!-- 3. Hardware Trainer Kit -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-medium text-slate-500">Unit Trainer Kit</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-800 flex items-center justify-center">
                    <i data-lucide="cpu" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <div class="flex items-baseline flex-wrap gap-2">
                    <span class="text-3xl font-bold text-slate-900 font-tabular">{{ $devicesTotal }}</span>
                    <span class="text-xs text-slate-500">Unit Kit</span>
                    <span class="text-xs font-medium text-emerald-700">({{ $devicesOnlineCount }} Online)</span>
                    @if(!empty($pendingKitsCount) && $pendingKitsCount > 0)
                        <span class="text-xs text-slate-500 font-normal" title="{{ $pendingKitsCount }} unit dalam pengiriman / menunggu BAST">(+{{ $pendingKitsCount }} menunggu BAST)</span>
                    @endif
                </div>
                <p class="text-[11px] text-slate-400 mt-0.5">Sensor 7-in-1 Serial & 4 relai aktuator (BAST)</p>
            </div>
            <div class="pt-2 mt-2 border-t border-slate-100">
                <button @click="activeTab = 'devices'" class="text-[11px] font-semibold text-emerald-700 hover:text-emerald-800 inline-flex items-center gap-1">
                    <span>Lihat Unit Trainer Kit</span>
                    <i data-lucide="arrow-right" class="w-3 h-3"></i>
                </button>
            </div>
        </div>

        <!-- 4. Lisensi LMS Sekolah -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-medium text-slate-500">Kontrak Lisensi LMS</span>
                <div class="w-8 h-8 rounded-lg bg-[#0c3c26]/10 text-[#0c3c26] flex items-center justify-center">
                    <i data-lucide="shield-check" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                @if($license)
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-2xl font-bold font-tabular {{ $licStatus === 'active' ? 'text-emerald-700' : ($licStatus === 'pending' ? 'text-amber-700' : 'text-rose-700') }}">
                            {{ $licStatusLabel }}
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-0.5">
                        @if($licStatus === 'active')
                            Sisa masa aktif: <strong class="text-slate-700">{{ $licenseResolution['days_remaining'] ?? 0 }} hari</strong>
                        @elseif($licStatus === 'pending')
                            @if($totalKitsCount === 0)
                                Belum ada kepemilikan unit Trainer Kit
                            @elseif($handedOverKitsCount === 0)
                                Menunggu serah terima (BAST) unit fisik
                            @else
                                BAST fisik terverifikasi, siap aktivasi
                            @endif
                        @elseif($licStatus === 'expired')
                            Masa aktif telah kedaluwarsa
                        @else
                            Masa aktif tidak terbatas / periode lisensi aktif
                        @endif
                    </p>
                @else
                    <div class="text-sm font-bold text-slate-600">Belum Ada Lisensi</div>
                    <p class="text-[11px] text-slate-400 mt-0.5">Sekolah belum memiliki hak akses LMS</p>
                @endif
            </div>
            <div class="pt-2 mt-2 border-t border-slate-100">
                @if($license)
                    <a href="{{ route('master.licenses.show', $license) }}" class="text-[11px] font-semibold text-[#0c3c26] hover:underline inline-flex items-center gap-1">
                        <span>Kelola Lisensi: {{ $license->license_number }}</span>
                        <i data-lucide="arrow-right" class="w-3 h-3"></i>
                    </a>
                @else
                    <a href="{{ route('master.licenses.index') }}" class="text-[11px] font-semibold text-emerald-700 hover:text-emerald-800 inline-flex items-center gap-1">
                        <span>+ Buka Master Lisensi</span>
                        <i data-lucide="arrow-right" class="w-3 h-3"></i>
                    </a>
                @endif
            </div>
        </div>
    </div>

    <!-- School Workspace Hub Navigation Tabs -->
    <div class="border-b border-slate-200">
        <nav class="flex space-x-1 sm:space-x-3 overflow-x-auto pb-1" aria-label="Tabs Workspace Sekolah">
            <!-- Tab 1: Profil & Lisensi -->
            <button
                type="button"
                @click="activeTab = 'profile'"
                :class="activeTab === 'profile' ? 'border-[#0c3c26] text-[#0c3c26] font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300 font-medium'"
                class="whitespace-nowrap py-3 px-3 sm:px-4 border-b-2 text-xs sm:text-sm flex items-center gap-2 transition-colors"
            >
                <i data-lucide="building-2" class="w-4 h-4"></i>
                <span>Profil &amp; Lisensi</span>
            </button>

            <!-- Tab 2: Guru & Admin Sekolah -->
            <button
                type="button"
                @click="activeTab = 'teachers'"
                :class="activeTab === 'teachers' ? 'border-[#0c3c26] text-[#0c3c26] font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300 font-medium'"
                class="whitespace-nowrap py-3 px-3 sm:px-4 border-b-2 text-xs sm:text-sm flex items-center gap-2 transition-colors"
            >
                <i data-lucide="users" class="w-4 h-4"></i>
                <span>Guru &amp; Admin</span>
                <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-slate-100 text-slate-600 font-tabular">{{ $teachersCount + $adminsCount }}</span>
            </button>

            <!-- Tab 3: Kelas & Siswa (Program Keahlian) -->
            <button
                type="button"
                @click="activeTab = 'classes'"
                :class="activeTab === 'classes' ? 'border-[#0c3c26] text-[#0c3c26] font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300 font-medium'"
                class="whitespace-nowrap py-3 px-3 sm:px-4 border-b-2 text-xs sm:text-sm flex items-center gap-2 transition-colors"
            >
                <i data-lucide="graduation-cap" class="w-4 h-4"></i>
                <span>Kelas &amp; Siswa</span>
                <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-slate-100 text-slate-600 font-tabular">{{ $studentsCount }}</span>
            </button>

            <!-- Tab 4: Trainer Kit -->
            <button
                type="button"
                @click="activeTab = 'devices'"
                :class="activeTab === 'devices' ? 'border-[#0c3c26] text-[#0c3c26] font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300 font-medium'"
                class="whitespace-nowrap py-3 px-3 sm:px-4 border-b-2 text-xs sm:text-sm flex items-center gap-2 transition-colors"
            >
                <i data-lucide="cpu" class="w-4 h-4"></i>
                <span>Trainer Kit</span>
                <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-slate-100 text-slate-600 font-tabular">{{ $devicesTotal }}</span>
            </button>

            <!-- Tab: Modul Praktikum -->
            <button
                type="button"
                @click="activeTab = 'modules'"
                :class="activeTab === 'modules' ? 'border-[#0c3c26] text-[#0c3c26] font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300 font-medium'"
                class="whitespace-nowrap py-3 px-3 sm:px-4 border-b-2 text-xs sm:text-sm flex items-center gap-2 transition-colors"
            >
                <i data-lucide="book-open" class="w-4 h-4"></i>
                <span>Modul Praktikum</span>
                <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-slate-100 text-slate-600 font-tabular">{{ $modulesCount }}</span>
            </button>

            <!-- Tab 5: Jadwal Praktikum -->
            <button
                type="button"
                @click="activeTab = 'schedules'"
                :class="activeTab === 'schedules' ? 'border-[#0c3c26] text-[#0c3c26] font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300 font-medium'"
                class="whitespace-nowrap py-3 px-3 sm:px-4 border-b-2 text-xs sm:text-sm flex items-center gap-2 transition-colors"
            >
                <i data-lucide="calendar" class="w-4 h-4"></i>
                <span>Jadwal Lab</span>
                <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-slate-100 text-slate-600 font-tabular">{{ $school->schedules_count }}</span>
            </button>

            <!-- Tab 6: Laporan Praktikum -->
            <button
                type="button"
                @click="activeTab = 'reports'"
                :class="activeTab === 'reports' ? 'border-[#0c3c26] text-[#0c3c26] font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300 font-medium'"
                class="whitespace-nowrap py-3 px-3 sm:px-4 border-b-2 text-xs sm:text-sm flex items-center gap-2 transition-colors"
            >
                <i data-lucide="file-check" class="w-4 h-4"></i>
                <span>Laporan Praktikum</span>
                <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-slate-100 text-slate-600 font-tabular">{{ $reportsCount }}</span>
            </button>
        </nav>
    </div>

    <!-- TAB 1: PROFIL & LISENSI -->
    <div x-show="activeTab === 'profile'" class="space-y-6">
        <!-- Sub-panel A: Identitas & Wilayah Kemendagri -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-xs space-y-6">
            <div>
                <h2 class="text-sm font-bold text-slate-900 mb-4 flex items-center gap-2">
                    <i data-lucide="info" class="w-4 h-4 text-[#0c3c26]"></i>
                    <span>Spesifikasi Identitas &amp; Wilayah Tenant</span>
                </h2>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-xs">
                    <div class="border-b border-slate-100 pb-3">
                        <dt class="text-slate-500 mb-0.5">Nama Resmi Sekolah</dt>
                        <dd class="font-semibold text-slate-900 text-sm">{{ $school->name }}</dd>
                    </div>

                    <div class="border-b border-slate-100 pb-3">
                        <dt class="text-slate-500 mb-0.5">NPSN</dt>
                        <dd class="font-mono font-medium text-slate-900">
                            {{ $school->npsn ?: '— Belum diisi —' }}
                        </dd>
                    </div>

                    <div class="border-b border-slate-100 pb-3">
                        <dt class="text-slate-500 mb-0.5">Provinsi (Kemendagri)</dt>
                        <dd class="font-medium text-slate-900 flex items-center gap-2">
                            @if($school->provinceRelation)
                                <span>{{ $school->provinceRelation->name }}</span>
                            @else
                                <span>{{ $school->province ?: '—' }}</span>
                            @endif
                        </dd>
                    </div>

                    <div class="border-b border-slate-100 pb-3">
                        <dt class="text-slate-500 mb-0.5">Kabupaten / Kota (Kemendagri)</dt>
                        <dd class="font-medium text-slate-900 flex items-center gap-2">
                            @if($school->regencyRelation)
                                <span>{{ $school->regencyRelation->name }}</span>
                            @else
                                <span>{{ $school->city ?: '—' }}</span>
                            @endif
                        </dd>
                    </div>

                    <div class="border-b border-slate-100 pb-3">
                        <dt class="text-slate-500 mb-0.5">Nomor Telepon</dt>
                        <dd class="font-medium text-slate-900">
                            {{ $school->phone ?: '—' }}
                        </dd>
                    </div>

                    <div class="sm:col-span-2 border-b border-slate-100 pb-3">
                        <dt class="text-slate-500 mb-0.5">Alamat Lengkap</dt>
                        <dd class="font-medium text-slate-900">
                            {{ $school->address ?: '— Belum diisi —' }}
                        </dd>
                    </div>

                    <div class="sm:col-span-2 border-b border-slate-100 pb-3">
                        <dt class="text-slate-500 mb-0.5">Koordinat Geografis (Peta GIS)</dt>
                        <dd class="font-medium text-slate-900">
                            @if($school->latitude !== null && $school->longitude !== null)
                                <span class="font-mono font-bold text-sm">{{ number_format($school->latitude, 6) }}, {{ number_format($school->longitude, 6) }}</span>
                            @else
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 border border-slate-200 text-xs">
                                            <i data-lucide="map-pin-off" class="w-3.5 h-3.5 text-slate-400"></i>
                                            <span>Lokasi belum dipetakan</span>
                                        </span>
                                        <span class="text-xs text-slate-400">Belum ada data koordinat lintang/bujur.</span>
                                    </div>
                                    <a href="{{ route('master.schools.edit', $school) }}" class="text-xs text-[#0c3c26] hover:underline font-semibold">
                                        + Input Koordinat
                                    </a>
                                </div>
                            @endif
                        </dd>
                    </div>


                </dl>
            </div>
        </div>

        <!-- Sub-panel B: Lisensi LMS Institusional & Periode Lisensi -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600"></i>
                        <span>Status Lisensi LMS &amp; Periode Lisensi</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Kontrak lisensi institusional yang memvalidasi seluruh unit Trainer Kit di sekolah ini.</p>
                </div>
                <div>
                    @if($license)
                        <a href="{{ route('master.licenses.show', $license) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 transition-colors">
                            <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                            <span>Buka Master Lisensi</span>
                        </a>
                    @else
                        <a href="{{ route('master.licenses.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold transition-colors">
                            <i data-lucide="key" class="w-3.5 h-3.5"></i>
                            <span>Buka Master Lisensi</span>
                        </a>
                    @endif
                </div>
            </div>

            @if($license)
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-500 block mb-1">Nomor Lisensi</span>
                        <span class="font-mono font-bold text-slate-900 text-sm">{{ $license->license_number }}</span>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-500 block mb-1">Status Keabsahan</span>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-semibold border {{ $licBadgeColor }}">
                            {{ $licStatusLabel }}
                        </span>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-500 block mb-1">Sisa Masa Aktif</span>
                        <span class="font-bold text-slate-900 text-sm font-tabular">
                            {{ $licStatus === 'active' ? ($licenseResolution['days_remaining'] . ' Hari') : '—' }}
                        </span>
                    </div>
                </div>

                <!-- Terms History Table -->
                <div class="mt-4">
                    <h4 class="text-xs font-bold text-slate-800 mb-2 uppercase tracking-wider">Riwayat Periode Lisensi</h4>
                    <div class="border border-slate-200 rounded-xl overflow-hidden">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 text-[10px] font-semibold text-slate-500 uppercase border-b border-slate-200">
                                <tr>
                                    <th class="py-2.5 px-3">Periode</th>
                                    <th class="py-2.5 px-3">Tanggal Mulai</th>
                                    <th class="py-2.5 px-3">Tanggal Kedaluwarsa</th>
                                    <th class="py-2.5 px-3">Status Periode Lisensi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($licenseTerms as $term)
                                    @php
                                        $now = now('Asia/Jakarta');
                                        $termStatus = match(true) {
                                            $term->expiration_date->lt($now) => 'expired',
                                            $term->start_date->gt($now) => 'pending',
                                            default => 'active',
                                        };
                                        $termBadge = match($termStatus) {
                                            'active' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                            'pending' => 'bg-amber-50 text-amber-800 border-amber-200',
                                            default => 'bg-rose-50 text-rose-800 border-rose-200',
                                        };
                                    @endphp
                                    <tr class="hover:bg-slate-50/60">
                                        <td class="py-2.5 px-3 font-semibold text-slate-900">Periode Lisensi #{{ $loop->iteration }}</td>
                                        <td class="py-2.5 px-3 font-mono text-slate-700">{{ $term->start_date->format('d/m/Y') }}</td>
                                        <td class="py-2.5 px-3 font-mono text-slate-700">{{ $term->expiration_date->format('d/m/Y') }}</td>
                                        <td class="py-2.5 px-3">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold border {{ $termBadge }}">
                                                {{ ucfirst($termStatus) }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-4 px-3 text-center text-slate-400 italic">Belum ada periode lisensi terdaftar.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                        <x-table-pagination :paginator="$licenseTerms" page-name="terms_page" per-page-name="terms_per_page" />
                    </div>
                </div>
            @else
                <div class="p-6 text-center rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                    <i data-lucide="shield-alert" class="w-8 h-8 text-amber-500 mx-auto"></i>
                    <p class="text-sm font-semibold text-slate-800">Sekolah Ini Belum Memiliki Registri Lisensi LMS</p>
                    <p class="text-xs text-slate-500 max-w-md mx-auto">Trainer Kit di sekolah ini memerlukan lisensi aktif agar dapat mengakses modul pembelajaran dan pengisian LKS siswa.</p>
                    <div class="pt-2">
                        <a href="{{ route('master.licenses.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#0c3c26] text-white text-xs font-semibold shadow-xs">
                            <i data-lucide="key" class="w-3.5 h-3.5"></i>
                            <span>Buka Master Lisensi</span>
                        </a>
                    </div>
                </div>
            @endif
        </div>

    </div>

    <!-- TAB 2: PROGRAM KEAHLIAN, KELAS & SISWA (IN-PLACE HIERARKI WORKSPACE) -->
    <div x-show="activeTab === 'classes'" class="space-y-6">


        @if(!empty($selectedClassroom))
            {{-- LEVEL 3: RUANG KERJA KELAS --}}
            @include('pages.master.schools.partials._hub-classroom-workspace')
        @elseif(!empty($selectedDepartment))
            {{-- LEVEL 2: DAFTAR KELAS DALAM JURUSAN --}}
            @include('pages.master.schools.partials._hub-department-classes')
        @else
            {{-- LEVEL 1: KATALOG PROGRAM KEAHLIAN (JURUSAN) --}}
            @include('pages.master.schools.partials._hub-departments')
        @endif
    </div>

    <!-- TAB 3: GURU & ADMIN SEKOLAH (SUB-TAB SEGMENTED VIEW) -->
    <div x-show="activeTab === 'teachers'" class="space-y-6">

        <!-- Sub-tabs Segmented Controller & Quick Action -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 p-2 rounded-2xl bg-white border border-slate-200/80 shadow-2xs">
            <div class="inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200/60 w-full sm:w-auto">
                <button
                    type="button"
                    @click="teacherSubTab = 'admins'"
                    :class="teacherSubTab === 'admins' ? 'bg-white text-slate-900 shadow-2xs font-bold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                    class="flex-1 sm:flex-initial flex items-center justify-center gap-2 px-4 py-2 rounded-lg text-xs transition-all cursor-pointer"
                >
                    <i data-lucide="shield" class="w-4 h-4 text-indigo-600"></i>
                    <span>Admin Sekolah</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-tabular transition-colors" :class="teacherSubTab === 'admins' ? 'bg-indigo-50 text-indigo-800 border border-indigo-200/60 font-bold' : 'bg-slate-200/80 text-slate-600'">
                        {{ $adminsCount }}
                    </span>
                </button>

                <button
                    type="button"
                    @click="teacherSubTab = 'teachers'"
                    :class="teacherSubTab === 'teachers' ? 'bg-white text-slate-900 shadow-2xs font-bold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                    class="flex-1 sm:flex-initial flex items-center justify-center gap-2 px-4 py-2 rounded-lg text-xs transition-all cursor-pointer"
                >
                    <i data-lucide="award" class="w-4 h-4 text-emerald-600"></i>
                    <span>Guru Pembimbing</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-tabular transition-colors" :class="teacherSubTab === 'teachers' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200/60 font-bold' : 'bg-slate-200/80 text-slate-600'">
                        {{ $teachersCount }}
                    </span>
                </button>
            </div>

            <!-- Quick Action Contextual Button -->
            <div class="flex items-center gap-2 px-1">
                <div x-show="teacherSubTab === 'admins'">
                    <button
                        type="button"
                        @click="showCreateAdminModal = true"
                        class="w-full sm:w-auto px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors shadow-2xs cursor-pointer"
                    >
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                        <span>Tambah Admin Sekolah</span>
                    </button>
                </div>

                <div x-show="teacherSubTab === 'teachers'">
                    <button
                        type="button"
                        @click="showCreateTeacherModal = true"
                        class="w-full sm:w-auto px-4 py-2 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors shadow-2xs cursor-pointer"
                    >
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                        <span>Tambah Guru</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Sub-panel 1: Akun Perwakilan Admin Sekolah (Default Active Sub-tab) -->
        <div x-show="teacherSubTab === 'admins'" class="space-y-4">
            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-xs space-y-4">
                <form
                    method="GET"
                    action="{{ route('master.schools.show', $school) }}"
                    data-turbo-frame="school_admins_table"
                    data-turbo-action="advance"
                    x-data="{ search: @js($adminsQ), isSearching: false }"
                    @submit="
                        const params = new URLSearchParams(window.location.search);
                        ['teachers_q','teachers_page','teachers_per_page'].forEach((k) => {
                            const input = $el.querySelector(`[data-cross-param='${k}']`);
                            if (!input) return;
                            const v = params.get(k);
                            input.value = v || '';
                            input.disabled = !v;
                        });
                    "
                    @turbo:submit-start.window="if ($event.detail?.form?.dataset?.turboFrame === 'school_admins_table') isSearching = true"
                    @turbo:submit-end.window="if ($event.detail?.form?.dataset?.turboFrame === 'school_admins_table') isSearching = false"
                    class="flex flex-col sm:flex-row sm:items-center gap-3"
                >
                    <input type="hidden" name="tab" value="teachers">
                    <input type="hidden" name="subtab" value="admins">
                    <input type="hidden" name="teachers_q" value="{{ $teachersQ }}" data-cross-param="teachers_q" @disabled($teachersQ === '')>
                    <input type="hidden" name="teachers_page" value="{{ request('teachers_page') }}" data-cross-param="teachers_page" @disabled(!request('teachers_page'))>
                    <input type="hidden" name="teachers_per_page" value="{{ request('teachers_per_page') }}" data-cross-param="teachers_per_page" @disabled(!request('teachers_per_page'))>

                    <div class="relative w-full sm:w-72">
                        <i data-lucide="search" x-show="!isSearching" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <svg x-show="isSearching" x-cloak class="w-3.5 h-3.5 text-indigo-600 animate-spin absolute left-3 top-1/2 -translate-y-1/2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <input
                            type="text"
                            name="admins_q"
                            x-model="search"
                            @input.debounce.300ms="$el.form.requestSubmit()"
                            placeholder="Cari admin sekolah..."
                            class="w-full pl-9 pr-8 py-2 rounded-xl border border-slate-200 bg-slate-50/50 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 focus:bg-white transition-all"
                            aria-label="Cari admin sekolah"
                        >
                        <button
                            type="button"
                            x-show="search.length > 0"
                            x-cloak
                            @click="search = ''; $nextTick(() => $el.form.requestSubmit())"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 p-0.5 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-200 transition-colors cursor-pointer"
                            title="Bersihkan pencarian"
                            aria-label="Bersihkan pencarian admin"
                        >
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                </form>

                <turbo-frame id="school_admins_table" target="_top" class="block">
                    <!-- Table Admin Sekolah -->
                    <div class="rounded-xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-slate-200/80">
                                    <tr>
                                        <th class="py-3 px-4">Nama Admin &amp; Email</th>
                                        <th class="py-3 px-4">Role Institusi</th>
                                        <th class="py-3 px-4">Kontak (WA)</th>
                                        <th class="py-3 px-4">Tanggal Dibuat</th>
                                        <th class="py-3 px-4">Status</th>
                                        <th class="py-3 px-4 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-slate-700">
                                    @forelse($schoolAdmins as $adminUser)
                                        @php
                                            $adminProfile = $adminUser->profile;
                                        @endphp
                                        <tr class="hover:bg-slate-50/70 transition-colors">
                                            <td class="py-3 px-4">
                                                <div class="flex items-center gap-3">
                                                    <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 font-bold flex items-center justify-center text-xs shrink-0">
                                                        {{ strtoupper(substr($adminUser->name, 0, 2)) }}
                                                    </div>
                                                    <div class="min-w-0">
                                                        <p class="font-semibold text-slate-900 truncate">{{ $adminUser->name }}</p>
                                                        <p class="text-[11px] text-slate-500 font-mono truncate">{{ $adminUser->email }}</p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-3 px-4">
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium bg-indigo-50 text-indigo-700 border border-indigo-200/60">
                                                    <i data-lucide="shield-check" class="w-3 h-3"></i>
                                                    Admin Sekolah
                                                </span>
                                            </td>
                                            <td class="py-3 px-4 font-mono text-slate-600">
                                                {{ $adminProfile?->phone ?: '—' }}
                                            </td>
                                            <td class="py-3 px-4 font-tabular text-slate-500">
                                                {{ $adminUser->created_at->format('d/m/Y') }}
                                            </td>
                                            <td class="py-3 px-4">
                                                @if($adminUser->is_active)
                                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                        Aktif
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                                        Nonaktif
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="py-3 px-4 text-right">
                                                <div class="flex items-center justify-end gap-1">
                                                    <button
                                                        type="button"
                                                        @click="openEditAdmin({{ json_encode($adminUser) }}, {{ json_encode($adminProfile) }})"
                                                        class="p-1.5 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition-colors cursor-pointer"
                                                        title="Edit Data Admin"
                                                    >
                                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                                    </button>

                                                    <button
                                                        type="button"
                                                        @click="$dispatch('open-confirm-modal', {
                                                            actionUrl: '{{ route('users.destroy', $adminUser->id) }}?redirect_to={{ urlencode(route('master.schools.show', ['school' => $school->id, 'tab' => 'teachers', 'subtab' => 'admins'], false)) }}',
                                                            method: 'DELETE',
                                                            theme: 'danger',
                                                            countdown: 5,
                                                            title: 'Hapus Akun Admin Sekolah',
                                                            badge: 'Tindakan Kritis & Permanen',
                                                            itemName: '{{ $adminUser->name }} ({{ $adminUser->email }})',
                                                            itemDetails: 'Menghapus akun administrator sekolah ini akan mencabut seluruh akses kelola sekolah. Tindakan ini permanen.',
                                                            confirmText: 'Ya, Hapus Permanen Sekarang'
                                                        })"
                                                        class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                                        title="Hapus Akun"
                                                        aria-label="Hapus {{ $adminUser->name }}"
                                                    >
                                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="py-8 text-center text-slate-400 italic">
                                                <div class="space-y-2">
                                                    <i data-lucide="{{ $adminsQ !== '' ? 'search-x' : 'shield-alert' }}" class="w-6 h-6 text-slate-300 mx-auto"></i>
                                                    @if($adminsQ !== '')
                                                        <p>Tidak ada admin sekolah yang cocok dengan "<span class="font-semibold text-slate-600 not-italic">{{ $adminsQ }}</span>".</p>
                                                    @else
                                                        <p>Belum ada perwakilan admin sekolah yang terdaftar.</p>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <x-table-pagination :paginator="$schoolAdmins" page-name="admins_page" per-page-name="admins_per_page" :options="[10, 25, 50, 100]" />
                    </div>
                </turbo-frame>
            </div>
        </div>

        <!-- Sub-panel 2: Guru Pembimbing Praktikum -->
        <div x-show="teacherSubTab === 'teachers'" class="space-y-4">
            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-xs space-y-4">
                <form
                    method="GET"
                    action="{{ route('master.schools.show', $school) }}"
                    data-turbo-frame="school_teachers_table"
                    data-turbo-action="advance"
                    x-data="{ search: @js($teachersQ), isSearching: false }"
                    @submit="
                        const params = new URLSearchParams(window.location.search);
                        ['admins_q','admins_page','admins_per_page'].forEach((k) => {
                            const input = $el.querySelector(`[data-cross-param='${k}']`);
                            if (!input) return;
                            const v = params.get(k);
                            input.value = v || '';
                            input.disabled = !v;
                        });
                    "
                    @turbo:submit-start.window="if ($event.detail?.form?.dataset?.turboFrame === 'school_teachers_table') isSearching = true"
                    @turbo:submit-end.window="if ($event.detail?.form?.dataset?.turboFrame === 'school_teachers_table') isSearching = false"
                    class="flex flex-col sm:flex-row sm:items-center gap-3"
                >
                    <input type="hidden" name="tab" value="teachers">
                    <input type="hidden" name="subtab" value="teachers">
                    <input type="hidden" name="admins_q" value="{{ $adminsQ }}" data-cross-param="admins_q" @disabled($adminsQ === '')>
                    <input type="hidden" name="admins_page" value="{{ request('admins_page') }}" data-cross-param="admins_page" @disabled(!request('admins_page'))>
                    <input type="hidden" name="admins_per_page" value="{{ request('admins_per_page') }}" data-cross-param="admins_per_page" @disabled(!request('admins_per_page'))>

                    <div class="relative w-full sm:w-72">
                        <i data-lucide="search" x-show="!isSearching" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <svg x-show="isSearching" x-cloak class="w-3.5 h-3.5 text-emerald-700 animate-spin absolute left-3 top-1/2 -translate-y-1/2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <input
                            type="text"
                            name="teachers_q"
                            x-model="search"
                            @input.debounce.300ms="$el.form.requestSubmit()"
                            placeholder="Cari guru pembimbing..."
                            class="w-full pl-9 pr-8 py-2 rounded-xl border border-slate-200 bg-slate-50/50 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:bg-white transition-all"
                            aria-label="Cari guru pembimbing"
                        >
                        <button
                            type="button"
                            x-show="search.length > 0"
                            x-cloak
                            @click="search = ''; $nextTick(() => $el.form.requestSubmit())"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 p-0.5 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-200 transition-colors cursor-pointer"
                            title="Bersihkan pencarian"
                            aria-label="Bersihkan pencarian guru"
                        >
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                </form>

                <turbo-frame id="school_teachers_table" target="_top" class="block">
                    <!-- Table Guru -->
                    <div class="rounded-xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-slate-200/80">
                                    <tr>
                                        <th class="py-3 px-4">Nama Guru &amp; Kredensial</th>
                                        <th class="py-3 px-4">NIP / Identitas</th>
                                        <th class="py-3 px-4">Jurusan &amp; Spesialisasi</th>
                                        <th class="py-3 px-4">Wali Kelas</th>
                                        <th class="py-3 px-4">Kontak (WA)</th>
                                        <th class="py-3 px-4">Status</th>
                                        <th class="py-3 px-4 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-slate-700">
                                    @forelse($teachers as $teacher)
                                        @php
                                            $tProfile = $teacher->profile;
                                            $homeroomClass = $teacher->homeroomClassrooms->first();
                                        @endphp
                                        <tr class="hover:bg-slate-50/70 transition-colors">
                                            <td class="py-3 px-4">
                                                <div class="flex items-center gap-3">
                                                    <div class="w-8 h-8 rounded-full bg-emerald-100 text-[#0c3c26] font-bold flex items-center justify-center text-xs shrink-0">
                                                        {{ strtoupper(substr($teacher->name, 0, 2)) }}
                                                    </div>
                                                    <div class="min-w-0">
                                                        <p class="font-semibold text-slate-900 truncate">{{ $teacher->name }}</p>
                                                        <p class="text-[11px] text-slate-500 font-mono truncate">{{ $teacher->email }}</p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-3 px-4 font-mono text-slate-700">
                                                {{ $tProfile?->identifier_number ?: '—' }}
                                            </td>
                                            <td class="py-3 px-4">
                                                <div class="space-y-0.5">
                                                    @if($tProfile?->department)
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-50 text-emerald-800 border border-emerald-200/60">
                                                            {{ $tProfile->department }}
                                                        </span>
                                                    @endif
                                                    <div class="text-[11px] text-slate-600">
                                                        {{ $tProfile?->specialization ?: 'Agronomi & IoT Pertanian' }}
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-3 px-4">
                                                @if($homeroomClass)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium bg-indigo-50 text-indigo-700 border border-indigo-200/60">
                                                        <i data-lucide="graduation-cap" class="w-3 h-3 text-indigo-500"></i>
                                                        {{ $homeroomClass->name }}
                                                    </span>
                                                @else
                                                    <span class="text-slate-400 text-[11px] italic">Bukan Wali Kelas</span>
                                                @endif
                                            </td>
                                            <td class="py-3 px-4 font-mono text-slate-600">
                                                {{ $tProfile?->phone ?: '—' }}
                                            </td>
                                            <td class="py-3 px-4">
                                                @if($teacher->is_active)
                                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                        Aktif
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                                        Nonaktif
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="py-3 px-4 text-right">
                                                <div class="flex items-center justify-end gap-1">
                                                    <button
                                                        type="button"
                                                        @click="openEditTeacher({{ json_encode($teacher) }}, {{ json_encode($tProfile) }})"
                                                        class="p-1.5 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition-colors cursor-pointer"
                                                        title="Edit Data Guru"
                                                    >
                                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                                    </button>

                                                    <form method="POST" action="{{ route('master.teachers.toggle-status', $teacher->id) }}" class="inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button
                                                            type="submit"
                                                            class="p-1.5 rounded-lg text-slate-400 hover:text-amber-600 hover:bg-amber-50 transition-colors cursor-pointer"
                                                            title="{{ $teacher->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}"
                                                        >
                                                            <i data-lucide="{{ $teacher->is_active ? 'user-x' : 'user-check' }}" class="w-3.5 h-3.5"></i>
                                                        </button>
                                                    </form>

                                                    <button
                                                        type="button"
                                                        @click="$dispatch('open-confirm-modal', {
                                                            actionUrl: '{{ route('master.teachers.destroy', $teacher->id) }}?redirect_to={{ urlencode(route('master.schools.show', ['school' => $school->id, 'tab' => 'teachers', 'subtab' => 'teachers'], false)) }}',
                                                            method: 'DELETE',
                                                            theme: 'danger',
                                                            countdown: 5,
                                                            title: 'Hapus Akun Guru',
                                                            badge: 'Tindakan Kritis & Permanen',
                                                            itemName: '{{ $teacher->name }} ({{ $teacher->email }})',
                                                            itemDetails: 'Menghapus akun guru ini akan menghapus akses login dan data profil. Riwayat penugasan wali kelas akan dikosongkan. Tindakan ini permanen.',
                                                            confirmText: 'Ya, Hapus Permanen Sekarang'
                                                        })"
                                                        class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                                        title="Hapus Akun"
                                                        aria-label="Hapus {{ $teacher->name }}"
                                                    >
                                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="py-8 text-center text-slate-400 italic">
                                                <div class="space-y-2">
                                                    <i data-lucide="{{ $teachersQ !== '' ? 'search-x' : 'graduation-cap' }}" class="w-6 h-6 text-slate-300 mx-auto"></i>
                                                    @if($teachersQ !== '')
                                                        <p>Tidak ada guru pembimbing yang cocok dengan "<span class="font-semibold text-slate-600 not-italic">{{ $teachersQ }}</span>".</p>
                                                    @else
                                                        <p>Belum ada guru pembimbing yang terdaftar di sekolah ini.</p>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <x-table-pagination :paginator="$teachers" page-name="teachers_page" per-page-name="teachers_per_page" :options="[10, 25, 50, 100]" />
                    </div>
                </turbo-frame>
            </div>
        </div>
    </div>

    <!-- TAB 4: TRAINER KIT -->
    <div x-show="activeTab === 'devices'" class="space-y-6">
        <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <i data-lucide="cpu" class="w-4 h-4 text-emerald-600"></i>
                        <span>Armada Unit Trainer Kit Sekolah</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Unit perangkat keras 7-in-1 Modbus RS485 portabel yang dialokasikan ke sekolah ini.</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('master.trainer-kits.index', ['school_id' => $school->id]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 transition-colors">
                        <i data-lucide="boxes" class="w-3.5 h-3.5"></i>
                        <span>Manajemen Fleet Unit</span>
                    </a>
                </div>
            </div>

            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-semibold text-slate-500 uppercase border-b border-slate-200">
                        <tr>
                            <th class="py-2.5 px-3">Kode Kit</th>
                            <th class="py-2.5 px-3">Nama / Penempatan Unit</th>
                            <th class="py-2.5 px-3">Status Koneksi</th>
                            <th class="py-2.5 px-3">IP / Komunikasi</th>
                            <th class="py-2.5 px-3">Firmware</th>
                            <th class="py-2.5 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($devices as $kit)
                            <tr class="hover:bg-slate-50/60">
                                <td class="py-2.5 px-3 font-mono font-bold text-slate-900">{{ $kit->code }}</td>
                                <td class="py-2.5 px-3 text-slate-700">{{ $kit->name }}@if($kit->bench_location) <span class="text-slate-400">&bull; {{ $kit->bench_location }}</span>@endif</td>
                                <td class="py-2.5 px-3">
                                    @if($kit->is_online)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                            Online
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                            Offline
                                        </span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 font-mono text-[11px] text-slate-600">
                                    {{ $kit->ip_address ?: '192.168.10.x' }} ({{ $kit->connection_type }})
                                </td>
                                <td class="py-2.5 px-3 font-mono text-slate-600">{{ $kit->firmware_version ?: 'v2.4.1' }}</td>
                                <td class="py-2.5 px-3 text-right">
                                    <a
                                        href="{{ url('/iot-monitoring?device_id=' . $kit->id) }}"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] transition-colors"
                                    >
                                        <i data-lucide="gauge" class="w-3 h-3"></i>
                                        <span>Monitoring</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-slate-400 italic">Belum ada Trainer Kit yang dialokasikan ke sekolah ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <x-table-pagination :paginator="$devices" page-name="devices_page" per-page-name="devices_per_page" />
            </div>
        </div>
    </div>

    <!-- TAB 5: JADWAL PRAKTIKUM -->
    <div x-show="activeTab === 'schedules'" class="space-y-6">
        <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <i data-lucide="calendar" class="w-4 h-4 text-emerald-600"></i>
                        <span>Agenda Jadwal Praktikum Laboratorium</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Jadwal penggunaan laboratorium oleh kelas-kelas di sekolah ini.</p>
                </div>
                <a href="{{ url('/schedules') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 transition-colors">
                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                    <span>Kelola Jadwal Lengkap</span>
                </a>
            </div>

            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-semibold text-slate-500 uppercase border-b border-slate-200">
                        <tr>
                            <th class="py-2.5 px-3">Agenda / Praktikum</th>
                            <th class="py-2.5 px-3">Tanggal &amp; Waktu</th>
                            <th class="py-2.5 px-3">Kelas</th>
                            <th class="py-2.5 px-3">Unit Kit</th>
                            <th class="py-2.5 px-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($schedules as $sch)
                            <tr class="hover:bg-slate-50/60">
                                <td class="py-2.5 px-3 font-semibold text-slate-900">{{ $sch->title }}</td>
                                <td class="py-2.5 px-3 font-mono text-slate-600">
                                    {{ $sch->activity_date?->format('d/m/Y') }} ({{ substr($sch->start_time ?? '', 0, 5) }}–{{ substr($sch->end_time ?? '', 0, 5) }} WIB)
                                </td>
                                <td class="py-2.5 px-3 text-slate-700">{{ $sch->classroom?->name ?? '—' }}</td>
                                <td class="py-2.5 px-3 font-mono text-slate-700">{{ $sch->device?->code ?? '—' }}</td>
                                <td class="py-2.5 px-3">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700">
                                        {{ ucfirst($sch->status ?? 'terjadwal') }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-400 italic">Belum ada agenda jadwal praktikum untuk sekolah ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <x-table-pagination :paginator="$schedules" page-name="schedules_page" per-page-name="schedules_per_page" />
            </div>
        </div>
    </div>

    <!-- TAB 6: LAPORAN PRAKTIKUM -->
    <div x-show="activeTab === 'reports'" class="space-y-6">
        <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <i data-lucide="file-check" class="w-4 h-4 text-emerald-600"></i>
                        <span>Rekap Laporan Praktikum Siswa</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Hasil pengerjaan praktikum siswa dan evaluasi rubrik 4-skala.</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ url('/reports?school_id='.$school->id) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 transition-colors">
                        <i data-lucide="file-check" class="w-3.5 h-3.5"></i>
                        <span>Buka Laporan Praktikum</span>
                    </a>
                </div>
            </div>

            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-semibold text-slate-500 uppercase border-b border-slate-200">
                        <tr>
                            <th class="py-2.5 px-3">Siswa</th>
                            <th class="py-2.5 px-3">Modul Pembelajaran</th>
                            <th class="py-2.5 px-3">Unit Kit</th>
                            <th class="py-2.5 px-3">Nilai Akhir</th>
                            <th class="py-2.5 px-3">Status Review</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($reports as $rep)
                            <tr class="hover:bg-slate-50/60">
                                <td class="py-2.5 px-3 font-semibold text-slate-900">{{ $rep->user?->name ?? '—' }}</td>
                                <td class="py-2.5 px-3 text-slate-700">{{ $rep->module?->title ?? 'Modul Praktikum' }}</td>
                                <td class="py-2.5 px-3 font-mono text-slate-600">{{ $rep->device?->code ?? '—' }}</td>
                                <td class="py-2.5 px-3 font-bold font-tabular text-slate-900">
                                    {{ $rep->final_grade !== null ? number_format($rep->final_grade, 1) : '—' }}
                                </td>
                                <td class="py-2.5 px-3">
                                    @php
                                        $repBadge = match($rep->status) {
                                             'graded', 'approved' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                            'revision_requested' => 'bg-rose-50 text-rose-800 border-rose-200',
                                            default => 'bg-amber-50 text-amber-800 border-amber-200',
                                        };
                                    @endphp
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold border {{ $repBadge }}">
                                        {{ ucfirst(str_replace('_', ' ', $rep->status ?? 'submitted')) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-400 italic">Belum ada laporan praktikum terkumpul dari siswa di sekolah ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <x-table-pagination :paginator="$reports" page-name="reports_page" per-page-name="reports_per_page" />
            </div>
        </div>
    </div>

    <!-- TAB: MODUL PRAKTIKUM -->
    <div x-show="activeTab === 'modules'" class="space-y-6">
        <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <i data-lucide="book-open" class="w-4 h-4 text-[#0c3c26]"></i>
                        <span>Kurikulum &amp; Modul Praktikum SMK Pertanian</span>
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Daftar modul standar Kurikulum Merdeka dan modul kustom yang aktif untuk sekolah ini.</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs text-slate-500 font-medium font-tabular">{{ $modulesCount }} Modul Tersedia</span>
                    <a href="{{ url('/modules') }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors">
                        <span>Katalog Modul</span>
                        <i data-lucide="external-link" class="w-3.5 h-3.5 text-slate-500"></i>
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left text-slate-600">
                    <thead class="bg-slate-50/75 text-slate-700 font-semibold border-y border-slate-200">
                        <tr>
                            <th class="py-3 px-3 w-16 text-center">Pertemuan</th>
                            <th class="py-3 px-3">Judul Modul Praktikum</th>
                            <th class="py-3 px-3 w-36">Tipe Kurikulum</th>
                            <th class="py-3 px-3 w-28 text-center">Durasi</th>
                            <th class="py-3 px-3 w-32 text-center">Laporan Masuk</th>
                            <th class="py-3 px-3 w-24 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($modules as $mod)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-3 text-center font-bold font-tabular text-[#0c3c26]">
                                    P-{{ $mod->meeting_number }}
                                </td>
                                <td class="py-3 px-3">
                                    <div class="font-semibold text-slate-900 text-xs">{{ $mod->title }}</div>
                                    @if($mod->subtitle)
                                        <div class="text-[11px] text-slate-400 mt-0.5">{{ $mod->subtitle }}</div>
                                    @endif
                                </td>
                                <td class="py-3 px-3">
                                    @if($mod->is_global)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Standar Nasional
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                            Kustom Sekolah
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-center font-tabular text-slate-700">
                                    {{ $mod->duration_minutes ? $mod->duration_minutes . ' menit' : '—' }}
                                </td>
                                <td class="py-3 px-3 text-center font-tabular font-semibold text-slate-800">
                                    {{ $mod->student_reports_count ?? 0 }} LKS
                                </td>
                                <td class="py-3 px-3 text-right">
                                    <a
                                        href="{{ url('/modules/' . $mod->id) }}"
                                        target="_blank"
                                        class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 hover:text-emerald-800 hover:underline"
                                    >
                                        <span>Buka</span>
                                        <i data-lucide="arrow-up-right" class="w-3 h-3"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-slate-400 italic">Belum ada modul praktikum yang terhubung dengan sekolah ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <x-table-pagination :paginator="$modules" page-name="modules_page" per-page-name="modules_per_page" />
            </div>
        </div>
    </div>

    {{-- Modal Guru & Admin Sekolah --}}
    @include('pages.master.schools.partials._hub-teacher-admin-modals')


    <!-- Modal: Tambah Program Keahlian / Jurusan -->
    <div
        x-show="showDepartmentModal"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 space-y-4 shadow-xl border border-slate-200" @click.outside="showDepartmentModal = false">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-slate-900 text-base">Tambah Program Keahlian</h3>
                <button type="button" @click="showDepartmentModal = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('classes.departments.store') }}" class="space-y-3.5">
                @csrf
                <input type="hidden" name="school_id" value="{{ $school->id }}">
                <input type="hidden" name="redirect_to" value="{{ route('master.schools.show', ['school' => $school->id, 'tab' => 'classes']) }}">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Jurusan *</label>
                    <input type="text" name="code" required placeholder="Contoh: ATPH, ATP, APHP" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none uppercase font-mono">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Program Keahlian *</label>
                    <input type="text" name="name" required placeholder="Contoh: Agribisnis Tanaman Pangan & Hortikultura" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi / Ruang Lingkup</label>
                    <textarea name="description" rows="3" placeholder="Keterangan singkat fokus kurikulum atau laboratorium..." class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none resize-none"></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button" @click="showDepartmentModal = false" class="px-3.5 py-2 rounded-xl text-xs font-medium text-slate-600 hover:bg-slate-100">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-[#0c3c26] hover:bg-[#082819] transition-colors shadow-2xs">Simpan Jurusan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Edit Program Keahlian / Jurusan -->
    <div
        x-show="showEditDepartmentModal"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 space-y-4 shadow-xl border border-slate-200" @click.outside="showEditDepartmentModal = false">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-slate-900 text-base">Edit Program Keahlian</h3>
                <button type="button" @click="showEditDepartmentModal = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form :action="'{{ url('/classes/departments') }}/' + editDepartmentData.id" method="POST" class="space-y-3.5">
                @csrf
                @method('PUT')
                <input type="hidden" name="school_id" value="{{ $school->id }}">
                <input type="hidden" name="redirect_to" value="{{ route('master.schools.show', ['school' => $school->id, 'tab' => 'classes']) }}">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Jurusan *</label>
                    <input type="text" name="code" x-model="editDepartmentData.code" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none uppercase font-mono">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Program Keahlian *</label>
                    <input type="text" name="name" x-model="editDepartmentData.name" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi / Ruang Lingkup</label>
                    <textarea name="description" x-model="editDepartmentData.description" rows="3" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none resize-none"></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button" @click="showEditDepartmentModal = false" class="px-3.5 py-2 rounded-xl text-xs font-medium text-slate-600 hover:bg-slate-100">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-[#0c3c26] hover:bg-[#082819] transition-colors shadow-2xs">Perbarui Jurusan</button>
                </div>
            </form>
        </div>
    </div>

    @include('pages.master.schools.partials._hub-academic-modals')

</div>
@endsection
