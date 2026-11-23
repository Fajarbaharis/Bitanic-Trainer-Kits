@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    showCreateModal: false,
    showEditModal: false,
    showImportModal: false,
    editStudentData: {
        id: null,
        name: '',
        email: '',
        identifier_number: '',
        phone: '',
        classroom_id: '',
        student_group_id: '',
        assigned_kit_id: ''
    },

    openEdit(s, p) {
        this.editStudentData = {
            id: s.id,
            name: s.name,
            email: s.email,
            identifier_number: p ? (p.identifier_number || '') : '',
            phone: p ? (p.phone || '') : '',
            classroom_id: p ? (p.classroom_id || '') : '',
            student_group_id: p ? (p.student_group_id || '') : '',
            assigned_kit_id: p ? (p.assigned_kit_id || '') : ''
        };
        this.showEditModal = true;
    },

    importFile: null,
    importPreview: null,
    importLoading: false,
    importError: null,
    uploadProgress: false,

    async handleFileSelect(e) {
        const file = e.target.files[0];
        if (!file) return;
        this.importFile = file;
        this.importError = null;
        this.importLoading = true;
        this.importPreview = null;

        const formData = new FormData();
        formData.append('file', file);
        formData.append('_token', '{{ csrf_token() }}');
        @if($selectedSchoolId)
        formData.append('school_id', '{{ $selectedSchoolId }}');
        @endif

        try {
            const res = await fetch('{{ route('users.import.preview') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: formData
            });
            const data = await res.json();
            if (!res.ok) {
                this.importError = data.message || Object.values(data.errors || {})[0]?.[0] || 'Gagal memproses berkas.';
            } else {
                this.importPreview = data;
            }
        } catch (err) {
            this.importError = 'Terjadi kesalahan jaringan saat mengunggah berkas.';
        } finally {
            this.importLoading = false;
        }
    },

    async submitImport() {
        if (!this.importPreview || !this.importPreview.rows) return;
        const validRows = this.importPreview.rows.filter(r => r.is_valid);
        if (validRows.length === 0) return;

        this.uploadProgress = true;
        try {
            const res = await fetch('{{ route('users.import.execute') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    rows: validRows,
                    @if($selectedSchoolId)
                    school_id: '{{ $selectedSchoolId }}'
                    @endif
                })
            });
            const data = await res.json();
            if (res.ok) {
                window.location.reload();
            } else {
                this.importError = data.message || 'Gagal mengeksekusi impor data.';
                this.uploadProgress = false;
            }
        } catch (err) {
            this.importError = 'Terjadi kesalahan sistem saat mengeksekusi impor.';
            this.uploadProgress = false;
        }
    }
}">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-semibold px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                    Master Data
                </span>
                <span class="text-xs text-slate-400">/</span>
                <span class="text-xs font-medium text-slate-500">Peserta Didik</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight font-sans mt-1">
                Data Siswa Praktikan
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Kelola rombel belajar, kelompok kerja laboratorium, dan alokasi meja Trainer Kit siswa
            </p>
        </div>

        <!-- School Scope / Selector & Actions -->
        <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
            @if(!empty($isSuperuser) && $schools->isNotEmpty())
                <form method="GET" action="{{ route('master.students.index') }}" class="flex items-center gap-2">
                    @if($search !== '')<input type="hidden" name="q" value="{{ $search }}">@endif
                    @if($currentClass)<input type="hidden" name="classroom_id" value="{{ $currentClass }}">@endif
                    @if($currentGroup)<input type="hidden" name="student_group_id" value="{{ $currentGroup }}">@endif
                    @if($currentStatus)<input type="hidden" name="status" value="{{ $currentStatus }}">@endif
                    <label for="school_id" class="text-xs text-slate-500 font-medium">Sekolah:</label>
                    <select id="school_id" name="school_id" onchange="this.form.requestSubmit()" class="px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] shadow-2xs">
                        <option value="">Semua Sekolah</option>
                        @foreach($schools as $school)
                            <option value="{{ $school->id }}" {{ (string) $selectedSchoolId === (string) $school->id ? 'selected' : '' }}>{{ $school->name }}</option>
                        @endforeach
                    </select>
                </form>
            @elseif(!empty($schoolName))
                <span class="text-xs text-slate-600 font-medium bg-white px-3 py-1.5 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-1.5">
                    <i data-lucide="building-2" class="w-3.5 h-3.5 text-slate-400"></i>
                    {{ $schoolName }}
                </span>
            @endif

            <button
                type="button"
                @click="showImportModal = true"
                class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs flex items-center gap-2 transition-colors border border-slate-200/80 shadow-2xs cursor-pointer"
            >
                <i data-lucide="upload" class="w-4 h-4 text-slate-500"></i>
                <span>Impor Siswa</span>
            </button>

            <button
                type="button"
                @click="showCreateModal = true"
                class="px-4 py-2 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white font-semibold text-xs flex items-center gap-2 transition-colors shadow-2xs cursor-pointer"
            >
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                <span>Tambah Siswa</span>
            </button>
        </div>
    </div>

    <!-- Flash Messages -->
    @if (session('success'))
        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800 flex items-center gap-2">
            <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 space-y-1">
            <div class="font-bold flex items-center gap-1.5">
                <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0"></i>
                <span>Perhatian: Ada kesalahan validasi</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5 text-rose-700">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Summary Metrics Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="p-3.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-medium text-slate-500">Total Siswa</span>
                <i data-lucide="users" class="w-4 h-4 text-slate-400"></i>
            </div>
            <span class="font-tabular font-bold text-lg text-slate-900 mt-1 block">{{ $stats['total'] }}</span>
        </div>
        <div class="p-3.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-medium text-slate-500">Siswa Aktif</span>
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            </div>
            <span class="font-tabular font-bold text-lg text-emerald-700 mt-1 block">{{ $stats['active'] }}</span>
        </div>
        <div class="p-3.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-medium text-slate-500">Terdaftar Rombel</span>
                <i data-lucide="graduation-cap" class="w-4 h-4 text-indigo-500"></i>
            </div>
            <span class="font-tabular font-bold text-lg text-indigo-700 mt-1 block">{{ $stats['in_class'] }}</span>
        </div>
        <div class="p-3.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-medium text-slate-500">Terbagi Kelompok</span>
                <i data-lucide="layers" class="w-4 h-4 text-amber-500"></i>
            </div>
            <span class="font-tabular font-bold text-lg text-amber-700 mt-1 block">{{ $stats['in_group'] }}</span>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="p-3.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <!-- Filter Kelas & Kelompok -->
        <form method="GET" action="{{ route('master.students.index') }}" class="flex items-center gap-2 flex-wrap">
            @if($search !== '')<input type="hidden" name="q" value="{{ $search }}">@endif
            @if($currentStatus)<input type="hidden" name="status" value="{{ $currentStatus }}">@endif
            @if($selectedSchoolId)<input type="hidden" name="school_id" value="{{ $selectedSchoolId }}">@endif

            <!-- Filter Kelas -->
            <select name="classroom_id" onchange="this.form.requestSubmit()" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] shadow-2xs">
                <option value="">Semua Rombel / Kelas</option>
                @foreach($classrooms as $cls)
                    <option value="{{ $cls->id }}" {{ (string)$currentClass === (string)$cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                @endforeach
            </select>

            <!-- Filter Kelompok -->
            <select name="student_group_id" onchange="this.form.requestSubmit()" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] shadow-2xs">
                <option value="">Semua Kelompok</option>
                @foreach($groups as $grp)
                    <option value="{{ $grp->id }}" {{ (string)$currentGroup === (string)$grp->id ? 'selected' : '' }}>{{ $grp->name }}</option>
                @endforeach
            </select>

            @if($currentClass || $currentGroup)
                <a href="{{ route('master.students.index', array_filter(['q' => $search, 'status' => $currentStatus, 'school_id' => $selectedSchoolId])) }}" class="text-xs text-rose-600 hover:text-rose-800 font-medium px-2 py-1">
                    Reset Filter
                </a>
            @endif
        </form>

        <!-- Search Input -->
        <form method="GET" action="{{ route('master.students.index') }}" class="relative min-w-[260px]">
            @if($currentClass)<input type="hidden" name="classroom_id" value="{{ $currentClass }}">@endif
            @if($currentGroup)<input type="hidden" name="student_group_id" value="{{ $currentGroup }}">@endif
            @if($currentStatus)<input type="hidden" name="status" value="{{ $currentStatus }}">@endif
            @if($selectedSchoolId)<input type="hidden" name="school_id" value="{{ $selectedSchoolId }}">@endif
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input
                type="text"
                name="q"
                value="{{ $search }}"
                placeholder="Cari siswa berdasarkan nama, NIS/NISN..."
                class="w-full pl-9 pr-8 py-1.5 rounded-xl border border-slate-200 bg-slate-50/50 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:bg-white transition-all shadow-2xs"
            >
            @if($search !== '')
                <a
                    href="{{ route('master.students.index', array_filter(['classroom_id' => $currentClass, 'student_group_id' => $currentGroup, 'status' => $currentStatus, 'school_id' => $selectedSchoolId])) }}"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-0.5"
                    title="Hapus pencarian"
                >
                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                </a>
            @endif
        </form>
    </div>

    <!-- Data Table Container -->
    <div class="rounded-xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-3 px-4">Nama Siswa &amp; Email</th>
                        <th class="py-3 px-4">NIS / NISN</th>
                        <th class="py-3 px-4">Kelas / Rombel</th>
                        <th class="py-3 px-4">Kelompok Praktikum</th>
                        <th class="py-3 px-4">Meja Kit Alokasi</th>
                        <th class="py-3 px-4">Kontak</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($students as $student)
                        @php
                            $profile = $student->profile;
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <!-- Nama Siswa & Email -->
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-slate-100 text-slate-700 font-bold flex items-center justify-center text-xs shrink-0">
                                        {{ strtoupper(substr($student->name, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-900 truncate">
                                            {{ $student->name }}
                                        </p>
                                        <p class="text-[11px] text-slate-500 font-mono truncate">
                                            {{ $student->email }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <!-- NIS / NISN -->
                            <td class="py-3 px-4 font-mono text-slate-700">
                                {{ $profile?->identifier_number ?: '—' }}
                            </td>

                            <!-- Kelas / Rombel -->
                            <td class="py-3 px-4">
                                @if($profile?->classroom)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                        <i data-lucide="graduation-cap" class="w-3 h-3 text-slate-500"></i>
                                        {{ $profile->classroom->name }}
                                    </span>
                                @else
                                    <span class="text-slate-400 italic text-[11px]">Belum Ada Kelas</span>
                                @endif
                            </td>

                            <!-- Kelompok Praktikum -->
                            <td class="py-3 px-4">
                                @if($profile?->studentGroup)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium bg-indigo-50 text-indigo-700 border border-indigo-200/60">
                                        <i data-lucide="users" class="w-3 h-3 text-indigo-500"></i>
                                        {{ $profile->studentGroup->name }}
                                    </span>
                                @else
                                    <span class="text-slate-400 italic text-[11px]">Mandiri / Belum Terbagi</span>
                                @endif
                            </td>

                            <!-- Meja Kit Alokasi -->
                            <td class="py-3 px-4">
                                @if($profile?->assigned_kit_id)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-mono font-medium bg-emerald-50 text-emerald-800 border border-emerald-200/60">
                                        <i data-lucide="cpu" class="w-3 h-3 text-emerald-600"></i>
                                        {{ $profile->assigned_kit_id }}
                                    </span>
                                @else
                                    <span class="text-slate-400 text-[11px]">—</span>
                                @endif
                            </td>

                            <!-- Kontak -->
                            <td class="py-3 px-4 font-mono text-slate-600">
                                {{ $profile?->phone ?: '—' }}
                            </td>

                            <!-- Status -->
                            <td class="py-3 px-4">
                                @if($student->is_active)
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
                                        @click="openEdit({{ json_encode($student) }}, {{ json_encode($profile) }})"
                                        class="p-1.5 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition-colors cursor-pointer"
                                        title="Edit Data Siswa"
                                        aria-label="Edit {{ $student->name }}"
                                    >
                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                    </button>

                                    <!-- Toggle Active Status -->
                                    <form method="POST" action="{{ route('master.students.toggle-status', $student->id) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            class="p-1.5 rounded-lg text-slate-400 hover:text-amber-600 hover:bg-amber-50 transition-colors cursor-pointer"
                                            title="{{ $student->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}"
                                        >
                                            <i data-lucide="{{ $student->is_active ? 'user-x' : 'user-check' }}" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>

                                    <!-- Delete Button -->
                                    <form method="POST" action="{{ route('master.students.destroy', $student->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun siswa ini? Pastikan siswa belum memiliki riwayat praktikum atau laporan.')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                            title="Hapus Akun"
                                        >
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400 text-xs">
                                <i data-lucide="users" class="w-8 h-8 text-slate-300 mx-auto mb-2"></i>
                                <p class="font-medium">Tidak ada data siswa yang ditemukan.</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">Klik tombol "+ Tambah Siswa" atau "Impor Siswa" untuk mendaftarkan peserta didik baru.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($students->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $students->links() }}
            </div>
        @endif
    </div>

    <!-- ============================================================== -->
    <!-- POP-UP MODAL: TAMBAH SISWA BARU                                -->
    <!-- ============================================================== -->
    <div
        x-show="showCreateModal"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div class="bg-white rounded-2xl max-w-lg w-full p-5 sm:p-6 space-y-4 shadow-xl border border-slate-200" @click.outside="showCreateModal = false">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Tambah Siswa Baru</h3>
                    <p class="text-xs text-slate-500">Pendaftaran akun peserta didik praktikum di sekolah aktif</p>
                </div>
                <button type="button" @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('master.students.store') }}" class="space-y-3.5">
                @csrf
                @if($isSuperuser)
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Sekolah Target *</label>
                        <select name="school_id" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                            <option value="">-- Pilih Sekolah --</option>
                            @foreach($schools as $school)
                                <option value="{{ $school->id }}" {{ (string) $selectedSchoolId === (string) $school->id ? 'selected' : '' }}>{{ $school->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <input type="hidden" name="school_id" value="{{ $selectedSchoolId }}">
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" name="name" required placeholder="Contoh: Ahmad Rizki" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email Resmi / Akun *</label>
                        <input type="email" name="email" required placeholder="ahmad@smk.belajar.id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">NIS / NISN</label>
                        <input type="text" name="identifier_number" placeholder="20241001" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Kontak / WhatsApp</label>
                        <input type="text" name="phone" placeholder="08xxxxxxxxxx" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kelas / Rombel</label>
                        <select name="classroom_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                            <option value="">-- Tanpa Rombel --</option>
                            @foreach($classrooms as $cls)
                                <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kelompok Belajar</label>
                        <select name="student_group_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                            <option value="">-- Tanpa Kelompok --</option>
                            @foreach($groups as $grp)
                                <option value="{{ $grp->id }}">{{ $grp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Meja Kit Alokasi</label>
                        <select name="assigned_kit_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none font-mono">
                            <option value="">-- Belum Ada --</option>
                            @foreach($devices as $dev)
                                <option value="{{ $dev->name }}">{{ $dev->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold text-xs transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white font-semibold text-xs transition-colors shadow-2xs cursor-pointer">
                        Simpan Siswa
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- POP-UP MODAL: EDIT SISWA                                       -->
    <!-- ============================================================== -->
    <div
        x-show="showEditModal"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div class="bg-white rounded-2xl max-w-lg w-full p-5 sm:p-6 space-y-4 shadow-xl border border-slate-200" @click.outside="showEditModal = false">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Edit Data Siswa</h3>
                    <p class="text-xs text-slate-500">Perbarui identitas, rombel, kelompok, dan alokasi meja Trainer Kit</p>
                </div>
                <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" :action="'{{ url('/master-data/siswa') }}/' + editStudentData.id" class="space-y-3.5">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" name="name" x-model="editStudentData.name" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email Resmi *</label>
                        <input type="email" name="email" x-model="editStudentData.email" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">NIS / NISN</label>
                        <input type="text" name="identifier_number" x-model="editStudentData.identifier_number" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Kontak / WhatsApp</label>
                        <input type="text" name="phone" x-model="editStudentData.phone" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kelas / Rombel</label>
                        <select name="classroom_id" x-model="editStudentData.classroom_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                            <option value="">-- Tanpa Rombel --</option>
                            @foreach($classrooms as $cls)
                                <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kelompok Belajar</label>
                        <select name="student_group_id" x-model="editStudentData.student_group_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                            <option value="">-- Tanpa Kelompok --</option>
                            @foreach($groups as $grp)
                                <option value="{{ $grp->id }}">{{ $grp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Meja Kit Alokasi</label>
                        <select name="assigned_kit_id" x-model="editStudentData.assigned_kit_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none font-mono">
                            <option value="">-- Belum Ada --</option>
                            @foreach($devices as $dev)
                                <option value="{{ $dev->name }}">{{ $dev->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold text-xs transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white font-semibold text-xs transition-colors shadow-2xs cursor-pointer">
                        Perbarui Data
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- POP-UP MODAL: IMPOR SISWA                                      -->
    <!-- ============================================================== -->
    <div
        x-show="showImportModal"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div class="bg-white rounded-2xl max-w-xl w-full p-5 sm:p-6 space-y-4 shadow-xl border border-slate-200" @click.outside="showImportModal = false">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Impor Data Siswa Massal</h3>
                    <p class="text-xs text-slate-500">Unggah berkas CSV/Excel untuk mendaftarkan siswa sekaligus</p>
                </div>
                <button type="button" @click="showImportModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="space-y-4">
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600 flex items-center justify-between">
                    <div>
                        <p class="font-semibold text-slate-800">Unduh Format Berkas Standar</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">Format kolom: nama, email, role (siswa), nomor_induk, no_hp, kelas, kelompok</p>
                    </div>
                    <a
                        href="{{ route('users.import.template') }}"
                        class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-[#0c3c26] font-semibold text-xs hover:bg-slate-50 transition-colors shrink-0 shadow-2xs"
                    >
                        Unduh Template CSV
                    </a>
                </div>

                <div class="border-2 border-dashed border-slate-200 hover:border-[#0c3c26]/50 rounded-xl p-6 text-center cursor-pointer transition-colors relative">
                    <input
                        type="file"
                        accept=".csv,.txt"
                        @change="handleFileSelect($event)"
                        class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                    >
                    <i data-lucide="file-up" class="w-8 h-8 text-slate-400 mx-auto mb-2"></i>
                    <p class="text-xs font-semibold text-slate-700">Pilih berkas CSV untuk diunggah</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Maksimum ukuran berkas 2MB</p>
                </div>

                <!-- Loading State -->
                <div x-show="importLoading" class="p-3 text-center text-xs text-slate-500">
                    <i data-lucide="loader" class="w-4 h-4 animate-spin inline mr-1 text-[#0c3c26]"></i>
                    Menganalisis dan memvalidasi berkas...
                </div>

                <!-- Error Box -->
                <div x-show="importError" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700" x-text="importError"></div>

                <!-- Preview Area -->
                <template x-if="importPreview">
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold text-slate-700">Ringkasan Pratinjau:</span>
                            <span class="text-slate-500" x-text="`${importPreview.summary.valid_count} baris valid dari total ${importPreview.summary.total_rows} data`"></span>
                        </div>

                        <div class="max-h-48 overflow-y-auto border border-slate-200 rounded-xl text-xs divide-y divide-slate-100">
                            <template x-for="(row, idx) in importPreview.rows" :key="idx">
                                <div class="p-2.5 flex items-center justify-between" :class="row.is_valid ? 'bg-white' : 'bg-rose-50/50'">
                                    <div class="min-w-0">
                                        <p class="font-medium text-slate-800 truncate" x-text="row.name"></p>
                                        <p class="text-[10px] text-slate-400 font-mono truncate" x-text="row.email"></p>
                                    </div>
                                    <div>
                                        <span x-show="row.is_valid" class="text-[10px] px-2 py-0.5 rounded-full font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Siap Impor</span>
                                        <span x-show="!row.is_valid" class="text-[10px] px-2 py-0.5 rounded-full font-semibold bg-rose-50 text-rose-700 border border-rose-200" x-text="row.errors.join(', ')"></span>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" @click="showImportModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold text-xs transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="submitImport()"
                        :disabled="!importPreview || importPreview.summary.valid_count === 0 || uploadProgress"
                        class="px-4 py-2 rounded-xl bg-[#0c3c26] hover:bg-[#082819] disabled:opacity-50 text-white font-semibold text-xs transition-colors shadow-2xs flex items-center gap-2 cursor-pointer"
                    >
                        <i x-show="uploadProgress" data-lucide="loader" class="w-3.5 h-3.5 animate-spin"></i>
                        <span>Eksekusi Impor</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
