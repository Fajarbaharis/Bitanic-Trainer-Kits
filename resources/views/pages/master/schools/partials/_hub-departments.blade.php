{{-- LEVEL 1: KATALOG PROGRAM KEAHLIAN / JURUSAN --}}
<div class="space-y-6">
    <!-- Quick Stats Summary -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="p-4 rounded-xl bg-white border border-slate-200/80 shadow-2xs flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-[#0c3c26] flex items-center justify-center shrink-0">
                <i data-lucide="book-open" class="w-5 h-5 text-emerald-700"></i>
            </div>
            <div>
                <p class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">Total Program Keahlian</p>
                <p class="text-lg font-bold text-slate-900 font-tabular">{{ $departments->total() }} <span class="text-xs font-normal text-slate-400">Jurusan</span></p>
            </div>
        </div>

        <div class="p-4 rounded-xl bg-white border border-slate-200/80 shadow-2xs flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center shrink-0">
                <i data-lucide="school" class="w-5 h-5 text-blue-600"></i>
            </div>
            <div>
                <p class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">Total Kelas Terdaftar</p>
                <p class="text-lg font-bold text-slate-900 font-tabular">{{ $totalClasses }} <span class="text-xs font-normal text-slate-400">Kelas</span></p>
            </div>
        </div>

        <div class="p-4 rounded-xl bg-white border border-slate-200/80 shadow-2xs flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-700 flex items-center justify-center shrink-0">
                <i data-lucide="users" class="w-5 h-5 text-indigo-600"></i>
            </div>
            <div>
                <p class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">Total Siswa di Kelas</p>
                <p class="text-lg font-bold text-slate-900 font-tabular">{{ $totalStudentsInClasses }} <span class="text-xs font-normal text-slate-400">Siswa</span></p>
            </div>
        </div>
    </div>

    <!-- Toolbar & Mode Switcher -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs">
        <div class="flex items-center gap-2">
            <span class="text-xs font-semibold text-slate-700">Daftar Jurusan / Program Keahlian</span>
            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-600 font-tabular">
                {{ $departments->total() }} Data
            </span>
        </div>

        <div class="flex items-center gap-3">
            <!-- View Mode Switcher -->
            <div class="inline-flex p-0.5 rounded-lg bg-slate-100 border border-slate-200/80">
                <button
                    type="button"
                    @click="deptViewMode = 'card'"
                    :class="deptViewMode === 'card' ? 'bg-white text-slate-900 shadow-2xs font-semibold' : 'text-slate-600 hover:text-slate-900'"
                    class="flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium transition-colors cursor-pointer"
                    title="Tampilan Card"
                >
                    <i data-lucide="layout-grid" class="w-3.5 h-3.5"></i>
                    <span>Card</span>
                </button>
                <button
                    type="button"
                    @click="deptViewMode = 'table'"
                    :class="deptViewMode === 'table' ? 'bg-white text-slate-900 shadow-2xs font-semibold' : 'text-slate-600 hover:text-slate-900'"
                    class="flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium transition-colors cursor-pointer"
                    title="Tampilan Tabel"
                >
                    <i data-lucide="table" class="w-3.5 h-3.5"></i>
                    <span>Tabel</span>
                </button>
            </div>

            <!-- Tombol Tambah Program Keahlian -->
            <button
                type="button"
                @click="showDepartmentModal = true"
                class="px-3.5 py-1.5 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white font-semibold text-xs flex items-center gap-1.5 transition-colors shadow-2xs cursor-pointer"
            >
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Tambah Program Keahlian</span>
            </button>
        </div>
    </div>

    <!-- Mode Card View -->
    <div x-show="deptViewMode === 'card'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($departments as $dept)
            <div class="rounded-2xl bg-white border border-slate-200/80 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between overflow-hidden group">
                <div class="p-5 space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="space-y-1">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-mono font-bold bg-emerald-50 text-emerald-800 border border-emerald-200/60">
                                {{ $dept->code }}
                            </span>
                            <h2 class="text-base font-bold text-slate-900 group-hover:text-[#0c3c26] transition-colors leading-snug">
                                {{ $dept->name }}
                            </h2>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <button
                                type="button"
                                @click="openEditDepartment({{ json_encode($dept) }})"
                                class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer"
                                title="Edit Jurusan"
                            >
                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>

                    <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed">
                        {{ $dept->description ?: 'Program keahlian terpadu vokasi pertanian presisi dan laboratorium agronomi IoT.' }}
                    </p>

                    <!-- Stat Pill -->
                    <div class="pt-2 flex items-center gap-4 text-xs text-slate-600">
                        <div class="flex items-center gap-1.5">
                            <i data-lucide="school" class="w-4 h-4 text-slate-400"></i>
                            <span><strong class="font-tabular font-bold text-slate-800">{{ $dept->classrooms_count }}</strong> Kelas</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <i data-lucide="users" class="w-4 h-4 text-slate-400"></i>
                            <span><strong class="font-tabular font-bold text-slate-800">{{ $dept->students_count ?? 0 }}</strong> Siswa</span>
                        </div>
                    </div>
                </div>

                <!-- Footer Card Action: Masuk ke Daftar Kelas Jurusan Ini (In-Place) -->
                <div class="p-3.5 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-[11px] text-slate-400 font-medium">Buka kelas dalam hub</span>
                    <a
                        href="{{ route('master.schools.show', ['school' => $school->id, 'tab' => 'classes', 'department_id' => $dept->id]) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white font-semibold text-xs transition-colors shadow-2xs"
                    >
                        <span>Kelola Kelas</span>
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full py-12 px-6 rounded-2xl bg-white border border-slate-200/80 text-center space-y-3">
                <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center mx-auto text-slate-500">
                    <i data-lucide="book-open" class="w-6 h-6"></i>
                </div>
                <div class="space-y-1">
                    <h3 class="font-bold text-slate-800 text-sm">Belum ada Program Keahlian / Jurusan</h3>
                    <p class="text-xs text-slate-500 max-w-sm mx-auto">
                        Belum ada kelas yang terdaftar dan belum ada data siswa terdaftar. Mulai dengan menambahkan program keahlian pertama sekolah untuk membuka rombongan belajar.
                    </p>
                </div>
                <button
                    type="button"
                    @click="showDepartmentModal = true"
                    class="px-4 py-2 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white font-semibold text-xs inline-flex items-center gap-1.5 transition-colors shadow-2xs cursor-pointer"
                >
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah Program Keahlian</span>
                </button>
            </div>
        @endforelse
    </div>

    <!-- Mode Table View -->
    <div x-show="deptViewMode === 'table'" class="bg-white rounded-xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-semibold text-slate-500 uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Kode &amp; Jurusan</th>
                        <th class="py-3 px-4">Deskripsi / Ruang Lingkup</th>
                        <th class="py-3 px-4 text-center">Kelas</th>
                        <th class="py-3 px-4 text-center">Total Siswa</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($departments as $dept)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-mono font-bold bg-emerald-50 text-emerald-800 border border-emerald-200/60">
                                        {{ $dept->code }}
                                    </span>
                                    <span class="font-semibold text-slate-900">{{ $dept->name }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 max-w-xs truncate">
                                {{ $dept->description ?: '—' }}
                            </td>
                            <td class="py-3.5 px-4 text-center font-tabular font-bold text-slate-800">
                                {{ $dept->classrooms_count }}
                            </td>
                            <td class="py-3.5 px-4 text-center font-tabular font-bold text-slate-800">
                                {{ $dept->students_count ?? 0 }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <button
                                        type="button"
                                        @click="openEditDepartment({{ json_encode($dept) }})"
                                        class="p-1 rounded-md text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors"
                                        title="Edit Jurusan"
                                    >
                                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                                    </button>
                                    <a
                                        href="{{ route('master.schools.show', ['school' => $school->id, 'tab' => 'classes', 'department_id' => $dept->id]) }}"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#0c3c26] hover:bg-[#082819] text-white font-semibold text-xs transition-colors"
                                    >
                                        <span>Kelola Kelas</span>
                                        <i data-lucide="arrow-right" class="w-3 h-3"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400 italic">Belum ada jurusan yang terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($departments->hasPages() || $departments->total() > 0)
        <x-table-pagination
            :paginator="$departments"
            page-name="departments_page"
            per-page-name="departments_per_page"
            class="rounded-xl border border-slate-200/80 shadow-2xs bg-white"
        />
    @endif

    {{-- Daftar Rombongan Belajar / Kelas --}}
    @if($classrooms->isNotEmpty())
        <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <i data-lucide="layers" class="w-4 h-4 text-emerald-600"></i>
                        <span>Daftar Kelas &amp; Rombongan Belajar</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Struktur rombongan belajar aktif yang terdaftar pada sekolah ini.</p>
                </div>
                <a href="{{ url('/classes') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 transition-colors">
                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                    <span>Kelola Kelas Lengkap</span>
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @forelse($classrooms as $cls)
                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-900 text-sm">{{ $cls->name }}</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                {{ $cls->department ?: 'Umum' }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500">
                            Wali Kelas: <strong class="text-slate-700">{{ $cls->homeroomTeacher?->name ?? 'Belum ditentukan' }}</strong>
                        </p>
                        <div class="pt-2 border-t border-slate-200/60 flex items-center justify-between text-xs text-slate-600">
                            <span>Siswa: <strong class="font-tabular text-slate-900">{{ $cls->profiles_count }}</strong></span>
                            <span>Kelompok: <strong class="font-tabular text-slate-900">{{ $cls->groups->count() }}</strong></span>
                        </div>
                    </div>
                @empty
                    <div class="col-span-3 py-6 text-center text-xs text-slate-400 italic">
                        Belum ada kelas yang terdaftar.
                    </div>
                @endforelse
            </div>
        </div>
    @endif

    {{-- Daftar Siswa Terdaftar di Sekolah Ini --}}
    <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i data-lucide="users" class="w-4 h-4 text-emerald-600"></i>
                    <span>Daftar Siswa Terdaftar di Sekolah Ini</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">Siswa aktif yang terdaftar dalam rombongan belajar di sekolah ini.</p>
            </div>
            <a href="{{ url('/students') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 transition-colors">
                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                <span>Kelola Data Siswa</span>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-semibold text-slate-500 uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-3">Nama Siswa</th>
                        <th class="py-2.5 px-3 font-mono">NISN / NIS</th>
                        <th class="py-2.5 px-3">Kelas</th>
                        <th class="py-2.5 px-3">Kelompok</th>
                        <th class="py-2.5 px-3 font-mono">Email Akun</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($students as $stu)
                        <tr class="hover:bg-slate-50/60">
                            <td class="py-2.5 px-3 font-semibold text-slate-900">{{ $stu->name }}</td>
                            <td class="py-2.5 px-3 font-mono text-slate-600">{{ $stu->profile?->identifier_number ?: '—' }}</td>
                            <td class="py-2.5 px-3 text-slate-700">{{ $stu->profile?->classroom?->name ?? ($stu->profile?->class_grade ?: '—') }}</td>
                            <td class="py-2.5 px-3 text-slate-700">{{ $stu->profile?->studentGroup?->name ?? ($stu->profile?->group_name ?: '—') }}</td>
                            <td class="py-2.5 px-3 font-mono text-slate-500">{{ $stu->email }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-slate-400 italic">Belum ada data siswa terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
