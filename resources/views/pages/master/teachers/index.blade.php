@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    showCreateModal: false,
    showEditModal: false,
    departmentsList: {{ Js::from($departments->map(fn($d) => ['id' => (int) $d->id, 'name' => $d->name, 'code' => $d->code])) }},
    classroomsList: {{ Js::from($classrooms->map(fn($c) => ['id' => (int) $c->id, 'name' => $c->name, 'department_id' => $c->department_id ? (int) $c->department_id : null, 'homeroom_teacher_id' => $c->homeroom_teacher_id])) }},
    createDepartmentId: '',
    createClassroomId: '',
    editTeacherData: {
        id: null,
        name: '',
        email: '',
        identifier_number: '',
        phone: '',
        department_id: '',
        department: '',
        specialization: '',
        classroom_id: ''
    },

    openCreate() {
        this.createDepartmentId = '';
        this.createClassroomId = '';
        this.showCreateModal = true;
    },

    getFilteredClassrooms(deptId) {
        if (!deptId) return [];
        return this.classroomsList.filter(c => String(c.department_id) === String(deptId));
    },

    openEdit(t, p) {
        // Cari kelas yang diampu guru ini sebagai wali kelas
        const hrClass = this.classroomsList.find(c => c.homeroom_teacher_id === t.id);
        const activeClassroomId = hrClass ? String(hrClass.id) : (p && p.classroom_id ? String(p.classroom_id) : '');
        
        let deptId = '';
        if (activeClassroomId) {
            const cls = this.classroomsList.find(c => String(c.id) === String(activeClassroomId));
            if (cls && cls.department_id) {
                deptId = String(cls.department_id);
            }
        }
        if (!deptId && p && p.department) {
            const dept = this.departmentsList.find(d => d.name === p.department || d.code === p.department);
            if (dept) {
                deptId = String(dept.id);
            }
        }

        this.editTeacherData = {
            id: t.id,
            name: t.name,
            email: t.email,
            identifier_number: p ? (p.identifier_number || '') : '',
            phone: p ? (p.phone || '') : '',
            department_id: deptId,
            department: p ? (p.department || '') : '',
            specialization: p ? (p.specialization || '') : '',
            classroom_id: activeClassroomId
        };
        this.showEditModal = true;
    },

    deleteModal: {
        open: false,
        title: '',
        itemName: '',
        itemDetails: '',
        actionUrl: '',
        countdown: 5,
        timer: null,
        startTimer() {
            this.countdown = 5;
            if (this.timer) clearInterval(this.timer);
            this.timer = setInterval(() => {
                if (this.countdown > 0) {
                    this.countdown--;
                } else {
                    clearInterval(this.timer);
                    this.timer = null;
                }
            }, 1000);
        },
        close() {
            this.open = false;
            if (this.timer) clearInterval(this.timer);
            this.timer = null;
        }
    },

    confirmDelete(url, title, name, details) {
        this.deleteModal.actionUrl = url;
        this.deleteModal.title = title;
        this.deleteModal.itemName = name;
        this.deleteModal.itemDetails = details;
        this.deleteModal.open = true;
        this.deleteModal.startTimer();
    }
}">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            @if(!empty($isSuperuser) && !empty($selectedSchoolId))
                <nav class="flex items-center gap-1.5 text-xs text-slate-500 font-medium mb-1.5 flex-wrap">
                    <a href="{{ route('master.schools.index') }}" class="hover:text-slate-800 transition-colors">Direktori Sekolah</a>
                    <span>/</span>
                    <a href="{{ route('master.schools.show', $selectedSchoolId) }}" class="hover:text-slate-900 font-semibold text-slate-800 transition-colors">
                        {{ $schoolName ?: 'Sekolah Mitra' }}
                    </a>
                    <span>/</span>
                    <span class="text-slate-700 font-semibold">Data Guru</span>
                </nav>
            @else
                <div class="flex items-center gap-2 mb-1.5">
                    <span class="text-xs font-semibold px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 border border-slate-200/60">
                        Master Data
                    </span>
                    <span class="text-xs text-slate-400">/</span>
                    <span class="text-xs font-medium text-slate-700">Data Guru</span>
                </div>
            @endif

            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight font-sans">
                Data Guru Pembimbing
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Kelola profil pengajar vokasi, bidang spesialisasi agronomi, dan penugasan perwalian kelas
            </p>
        </div>

        <!-- School Scope / Selector & Actions -->
        <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
            @if(!empty($isSuperuser) && !empty($selectedSchoolId))
                <!-- Tombol Kembali ke Workspace Hub Sekolah (Khusus Superuser) -->
                <a
                    href="{{ route('master.schools.show', $selectedSchoolId) }}"
                    class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs flex items-center gap-1.5 transition-colors border border-slate-200/80 shadow-2xs"
                    title="Kembali ke Workspace Hub {{ $schoolName }}"
                >
                    <i data-lucide="arrow-left" class="w-4 h-4 text-slate-500"></i>
                    <span>Kembali ke Hub</span>
                </a>
            @endif


            @if(!empty($isSuperuser) && $schools->isNotEmpty())
                <form method="GET" action="{{ route('master.teachers.index') }}" class="flex items-center gap-2">
                    @if($search !== '')<input type="hidden" name="q" value="{{ $search }}">@endif
                    @if($currentStatus)<input type="hidden" name="status" value="{{ $currentStatus }}">@endif
                    <label for="school_id" class="text-xs text-slate-500 font-medium">Sekolah:</label>
                    <select id="school_id" name="school_id" onchange="this.form.requestSubmit()" class="px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] shadow-2xs">
                        <option value="">Pilih Sekolah...</option>
                        @foreach($schools as $school)
                            <option value="{{ $school->id }}" {{ (string) $selectedSchoolId === (string) $school->id ? 'selected' : '' }}>{{ $school->name }}</option>
                        @endforeach
                    </select>
                </form>
            @endif

            <button
                type="button"
                @click="openCreate()"
                class="px-4 py-2 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white font-semibold text-xs flex items-center gap-2 transition-colors shadow-2xs cursor-pointer"
            >
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                <span>Tambah Guru</span>
            </button>
        </div>
    </div>

    <x-validation-errors />

    <!-- Summary Metrics Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="p-3.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-medium text-slate-500">Total Guru</span>
                <i data-lucide="users" class="w-4 h-4 text-slate-400"></i>
            </div>
            <span class="font-tabular font-bold text-lg text-slate-900 mt-1 block">{{ $stats['total'] }}</span>
        </div>
        <div class="p-3.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-medium text-slate-500">Status Aktif</span>
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            </div>
            <span class="font-tabular font-bold text-lg text-emerald-700 mt-1 block">{{ $stats['active'] }}</span>
        </div>
        <div class="p-3.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-medium text-slate-500">Wali Kelas</span>
                <i data-lucide="graduation-cap" class="w-4 h-4 text-indigo-500"></i>
            </div>
            <span class="font-tabular font-bold text-lg text-indigo-700 mt-1 block">{{ $stats['homeroom'] }}</span>
        </div>
        <div class="p-3.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-medium text-slate-500">Nonaktif</span>
                <span class="w-2 h-2 rounded-full bg-slate-300"></span>
            </div>
            <span class="font-tabular font-bold text-lg text-slate-500 mt-1 block">{{ $stats['inactive'] }}</span>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="p-3.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <!-- Status Tabs -->
        <div class="flex items-center gap-1.5 flex-wrap">
            <a
                href="{{ route('master.teachers.index', array_filter(['q' => $search, 'school_id' => $selectedSchoolId])) }}"
                class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ empty($currentStatus) ? 'bg-[#0c3c26] text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
            >
                Semua Status
            </a>
            <a
                href="{{ route('master.teachers.index', array_filter(['status' => 'active', 'q' => $search, 'school_id' => $selectedSchoolId])) }}"
                class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ $currentStatus === 'active' ? 'bg-[#0c3c26] text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
            >
                Aktif ({{ $stats['active'] }})
            </a>
            <a
                href="{{ route('master.teachers.index', array_filter(['status' => 'inactive', 'q' => $search, 'school_id' => $selectedSchoolId])) }}"
                class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ $currentStatus === 'inactive' ? 'bg-[#0c3c26] text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
            >
                Nonaktif ({{ $stats['inactive'] }})
            </a>
        </div>

        <!-- Search Input -->
        <form method="GET" action="{{ route('master.teachers.index') }}" class="relative min-w-[260px]">
            @if($currentStatus)<input type="hidden" name="status" value="{{ $currentStatus }}">@endif
            @if($selectedSchoolId)<input type="hidden" name="school_id" value="{{ $selectedSchoolId }}">@endif
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input
                type="text"
                name="q"
                value="{{ $search }}"
                placeholder="Cari guru berdasarkan nama, NIP, spesialisasi..."
                class="w-full pl-9 pr-8 py-1.5 rounded-xl border border-slate-200 bg-slate-50/50 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:bg-white transition-all shadow-2xs"
            >
            @if($search !== '')
                <a
                    href="{{ route('master.teachers.index', array_filter(['status' => $currentStatus, 'school_id' => $selectedSchoolId])) }}"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-0.5"
                    title="Hapus pencarian"
                >
                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                </a>
            @endif
        </form>
    </div>

    <!-- Data Table Container -->
    <turbo-frame id="teachers_table" target="_top" class="block">
    <div class="rounded-xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-3 px-4">Nama &amp; Kredensial</th>
                        <th class="py-3 px-4">NIP / Identitas</th>
                        <th class="py-3 px-4">Spesialisasi Agronomi</th>
                        <th class="py-3 px-4">Wali Kelas</th>
                        <th class="py-3 px-4">Kontak (WA)</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($teachers as $teacher)
                        @php
                            $profile = $teacher->profile;
                            $homeroomClass = $classrooms->firstWhere('homeroom_teacher_id', $teacher->id);
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <!-- Nama & Kredensial -->
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-emerald-100 text-[#0c3c26] font-bold flex items-center justify-center text-xs shrink-0">
                                        {{ strtoupper(substr($teacher->name, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-900 truncate">
                                            {{ $teacher->name }}
                                        </p>
                                        <p class="text-[11px] text-slate-500 font-mono truncate">
                                            {{ $teacher->email }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <!-- NIP -->
                            <td class="py-3 px-4 font-mono text-slate-700">
                                {{ $profile?->identifier_number ?: '—' }}
                            </td>

                            <!-- Spesialisasi -->
                            <td class="py-3 px-4">
                                @if($profile?->specialization)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium bg-emerald-50 text-emerald-800 border border-emerald-200/60">
                                        <i data-lucide="sprout" class="w-3 h-3 text-emerald-600"></i>
                                        {{ $profile->specialization }}
                                    </span>
                                @else
                                    <span class="text-slate-400 italic text-[11px]">{{ $profile?->department ?: 'Agribisnis Pertanian' }}</span>
                                @endif
                            </td>

                            <!-- Wali Kelas -->
                            <td class="py-3 px-4">
                                @if($homeroomClass)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium bg-indigo-50 text-indigo-700 border border-indigo-200/60">
                                        <i data-lucide="graduation-cap" class="w-3 h-3 text-indigo-500"></i>
                                        {{ $homeroomClass->name }}
                                    </span>
                                @else
                                    <span class="text-slate-400 text-[11px]">Bukan Wali Kelas</span>
                                @endif
                            </td>

                            <!-- Kontak -->
                            <td class="py-3 px-4 font-mono text-slate-600">
                                {{ $profile?->phone ?: '—' }}
                            </td>

                            <!-- Status -->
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

                            <!-- Aksi (Pop-up Modal Trigger) -->
                            <td class="py-3 px-4 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <!-- Edit Button (Opens Edit Modal) -->
                                    <button
                                        type="button"
                                        @click="openEdit({{ json_encode($teacher) }}, {{ json_encode($profile) }})"
                                        class="p-1.5 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition-colors cursor-pointer"
                                        title="Edit Data Guru"
                                        aria-label="Edit {{ $teacher->name }}"
                                    >
                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                    </button>

                                    <!-- Toggle Active Status -->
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

                                    <!-- Delete Button with 5s Safety Countdown -->
                                    <button
                                        type="button"
                                        @click="confirmDelete('{{ route('master.teachers.destroy', $teacher->id) }}', 'Hapus Akun Guru', '{{ $teacher->name }} ({{ $teacher->email }})', 'Menghapus akun guru ini akan menghapus akses login dan data profil. Riwayat penugasan wali kelas akan dikosongkan. Tindakan ini permanen.')"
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
                            <td colspan="7" class="py-12 text-center text-slate-400 text-xs">
                                <i data-lucide="users" class="w-8 h-8 text-slate-300 mx-auto mb-2"></i>
                                <p class="font-medium">Tidak ada data guru yang ditemukan.</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">Klik tombol "+ Tambah Guru" untuk mendaftarkan pengajar baru.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-table-pagination :paginator="$teachers" />
    </div>
    </turbo-frame>

    <!-- ============================================================== -->
    <!-- POP-UP MODAL: TAMBAH GURU BARU                                 -->
    <!-- ============================================================== -->
    <div
        x-show="showCreateModal"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 sm:p-6"
    >
        <div class="bg-white rounded-2xl max-w-xl w-full shadow-2xl border border-slate-200/80 overflow-hidden transform transition-all" @click.outside="showCreateModal = false">
            <!-- Modal Header -->
            <div class="px-6 py-4.5 bg-slate-50/80 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-100/70 text-[#0c3c26] flex items-center justify-center shrink-0 border border-emerald-200/50">
                        <i data-lucide="graduation-cap" class="w-5 h-5 text-emerald-800"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 text-base tracking-tight">Tambah Guru Baru</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Daftarkan akun pendidik vokasi untuk sekolah aktif</p>
                    </div>
                </div>
                <button type="button" @click="showCreateModal = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-600 hover:bg-slate-200/60 transition-colors cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Modal Form -->
            <form method="POST" action="{{ route('master.teachers.store') }}" class="p-6 space-y-4">
                @csrf
                @if($isSuperuser)
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Sekolah Target <span class="text-rose-500">*</span></label>
                        <select name="school_id" required class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 bg-white focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none transition-shadow">
                            <option value="">-- Pilih Sekolah --</option>
                            @foreach($schools as $school)
                                <option value="{{ $school->id }}" {{ (string) $selectedSchoolId === (string) $school->id ? 'selected' : '' }}>{{ $school->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <input type="hidden" name="school_id" value="{{ $selectedSchoolId }}">
                @endif

                <!-- Section: Identitas Akun -->
                <div class="space-y-3">
                    <div class="flex items-center gap-2 pb-1 border-b border-slate-100">
                        <i data-lucide="user" class="w-3.5 h-3.5 text-slate-400"></i>
                        <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Identitas Akun &amp; Kredensial</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap &amp; Gelar <span class="text-rose-500">*</span></label>
                            <input type="text" name="name" required placeholder="Contoh: Ir. Budi Santoso, M.P." class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none transition-all placeholder:text-slate-400">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Email Resmi / Akun Login <span class="text-rose-500">*</span></label>
                            <input type="email" name="email" required placeholder="budi@smk.belajar.id" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none transition-all placeholder:text-slate-400 font-mono">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">NIP / NUPTK</label>
                            <input type="text" name="identifier_number" placeholder="19800512 200501 1 003" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none transition-all placeholder:text-slate-400 font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor WhatsApp / Kontak</label>
                            <input type="text" name="phone" placeholder="08xxxxxxxxxx" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none transition-all placeholder:text-slate-400 font-mono">
                        </div>
                    </div>
                </div>

                <!-- Section: Kompetensi & Penugasan Kelas -->
                <div class="space-y-3 pt-1">
                    <div class="flex items-center gap-2 pb-1 border-b border-slate-100">
                        <i data-lucide="award" class="w-3.5 h-3.5 text-slate-400"></i>
                        <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Kompetensi &amp; Penugasan Wali Kelas</span>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Bidang Spesialisasi &amp; Keahlian Agronomi</label>
                        <input type="text" name="specialization" placeholder="Contoh: Hidroponik NFT, Pemupukan Presisi, IoT Pertanian" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none transition-all placeholder:text-slate-400">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jurusan / Program Keahlian (Opsional)</label>
                            <select
                                name="department_id"
                                x-model="createDepartmentId"
                                @change="createClassroomId = ''"
                                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 bg-white focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none transition-all"
                            >
                                <option value="">-- Pilih Jurusan --</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->name }} ({{ $dept->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Penugasan Wali Kelas (Opsional)</label>
                            <select
                                name="classroom_id"
                                x-model="createClassroomId"
                                :disabled="!createDepartmentId"
                                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed transition-colors"
                            >
                                <option value="" x-text="!createDepartmentId ? '-- Pilih Jurusan Terlebih Dahulu --' : '-- Tanpa Wali Kelas (Atur Nanti) --'"></option>
                                <template x-for="cls in getFilteredClassrooms(createDepartmentId)" :key="cls.id">
                                    <option :value="cls.id" x-text="cls.name"></option>
                                </template>
                            </select>
                        </div>
                    </div>
                    <div x-show="createDepartmentId && getFilteredClassrooms(createDepartmentId).length === 0" class="p-2.5 rounded-xl bg-amber-50/80 border border-amber-200/70 text-[11px] text-amber-800 flex items-center gap-2">
                        <i data-lucide="alert-circle" class="w-3.5 h-3.5 text-amber-600 shrink-0"></i>
                        <span>Belum ada kelas yang terdaftar pada jurusan ini. Guru tetap dapat didaftarkan tanpa penugasan wali kelas.</span>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200/60 text-[11px] text-emerald-900 flex items-center gap-2.5">
                    <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                    <span>Akun guru akan otomatis aktif dan dapat langsung melakukan evaluasi praktikum serta memandu sesi laboratorium.</span>
                </div>

                <!-- Footer Actions -->
                <div class="pt-3.5 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-semibold text-xs transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white font-semibold text-xs transition-all shadow-2xs hover:shadow cursor-pointer flex items-center gap-1.5">
                        <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
                        <span>Simpan Guru</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- POP-UP MODAL: EDIT GURU                                        -->
    <!-- ============================================================== -->
    <div
        x-show="showEditModal"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 sm:p-6"
    >
        <div class="bg-white rounded-2xl max-w-xl w-full shadow-2xl border border-slate-200/80 overflow-hidden transform transition-all" @click.outside="showEditModal = false">
            <!-- Modal Header -->
            <div class="px-6 py-4.5 bg-slate-50/80 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-100/70 text-[#0c3c26] flex items-center justify-center shrink-0 border border-emerald-200/50">
                        <i data-lucide="user-cog" class="w-5 h-5 text-emerald-800"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 text-base tracking-tight">Edit Data Guru</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Perbarui profil, spesialisasi, dan penugasan perwalian</p>
                    </div>
                </div>
                <button type="button" @click="showEditModal = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-600 hover:bg-slate-200/60 transition-colors cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form method="POST" :action="'{{ url('/master-data/guru') }}/' + editTeacherData.id" class="p-6 space-y-4">
                @csrf
                @method('PUT')

                <!-- Section: Identitas Akun -->
                <div class="space-y-3">
                    <div class="flex items-center gap-2 pb-1 border-b border-slate-100">
                        <i data-lucide="user" class="w-3.5 h-3.5 text-slate-400"></i>
                        <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Identitas Akun &amp; Kredensial</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap &amp; Gelar <span class="text-rose-500">*</span></label>
                            <input type="text" name="name" x-model="editTeacherData.name" required class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Email Akun Login <span class="text-rose-500">*</span></label>
                            <input type="email" name="email" x-model="editTeacherData.email" required class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none transition-all font-mono">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">NIP / NUPTK</label>
                            <input type="text" name="identifier_number" x-model="editTeacherData.identifier_number" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none transition-all font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor WhatsApp / Kontak</label>
                            <input type="text" name="phone" x-model="editTeacherData.phone" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none transition-all font-mono">
                        </div>
                    </div>
                </div>

                <!-- Section: Kompetensi & Penugasan Kelas -->
                <div class="space-y-3 pt-1">
                    <div class="flex items-center gap-2 pb-1 border-b border-slate-100">
                        <i data-lucide="award" class="w-3.5 h-3.5 text-slate-400"></i>
                        <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Kompetensi &amp; Penugasan Wali Kelas</span>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Bidang Spesialisasi &amp; Keahlian Agronomi</label>
                        <input type="text" name="specialization" x-model="editTeacherData.specialization" placeholder="Contoh: Hidroponik NFT, Pemupukan Presisi" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none transition-all">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jurusan / Program Keahlian (Opsional)</label>
                            <select
                                name="department_id"
                                x-model="editTeacherData.department_id"
                                @change="editTeacherData.classroom_id = ''"
                                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 bg-white focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none transition-all"
                            >
                                <option value="">-- Pilih Jurusan --</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->name }} ({{ $dept->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Wali Kelas (Opsional)</label>
                            <select
                                name="classroom_id"
                                x-model="editTeacherData.classroom_id"
                                :disabled="!editTeacherData.department_id"
                                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed transition-colors"
                            >
                                <option value="" x-text="!editTeacherData.department_id ? '-- Pilih Jurusan Terlebih Dahulu --' : '-- Tanpa Wali Kelas --'"></option>
                                <template x-for="cls in getFilteredClassrooms(editTeacherData.department_id)" :key="cls.id">
                                    <option :value="String(cls.id)" x-text="cls.name" :selected="String(cls.id) === String(editTeacherData.classroom_id)"></option>
                                </template>
                            </select>
                        </div>
                    </div>
                    <div x-show="editTeacherData.department_id && getFilteredClassrooms(editTeacherData.department_id).length === 0" class="p-2.5 rounded-xl bg-amber-50/80 border border-amber-200/70 text-[11px] text-amber-800 flex items-center gap-2">
                        <i data-lucide="alert-circle" class="w-3.5 h-3.5 text-amber-600 shrink-0"></i>
                        <span>Belum ada kelas yang terdaftar pada jurusan ini.</span>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-indigo-50/70 border border-indigo-200/60 text-[11px] text-indigo-900 flex items-center gap-2.5">
                    <i data-lucide="info" class="w-4 h-4 text-indigo-600 shrink-0"></i>
                    <span>Penugasan wali kelas juga dapat dikelola secara terpusat pada menu <strong>Manajemen Kelas</strong>.</span>
                </div>

                <!-- Footer Actions -->
                <div class="pt-3.5 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-semibold text-xs transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white font-semibold text-xs transition-all shadow-2xs hover:shadow cursor-pointer flex items-center gap-1.5">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i>
                        <span>Perbarui Data</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus dengan Countdown 5 Detik -->
    <x-delete-confirm-modal />
</div>
@endsection
