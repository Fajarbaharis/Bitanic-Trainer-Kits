{{-- LEVEL 3: RUANG KERJA KELAS (CLASS WORKSPACE) --}}
<div class="space-y-6">
    <!-- Class Hero & Homeroom Card -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <!-- Card 1: Informasi Wali Kelas -->
        <div class="md:col-span-2 p-5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center shrink-0">
                    <i data-lucide="graduation-cap" class="w-6 h-6 text-indigo-600"></i>
                </div>
                <div>
                    <div class="text-[11px] font-semibold text-indigo-600 uppercase tracking-wider">Wali Kelas</div>
                    @if($selectedClassroom->homeroomTeacher)
                        <div class="text-base font-bold text-slate-900 mt-0.5">{{ $selectedClassroom->homeroomTeacher->name }}</div>
                        <div class="text-xs text-slate-500 font-mono mt-0.5">{{ $selectedClassroom->homeroomTeacher->email }}</div>
                    @else
                        <div class="text-sm font-semibold text-slate-400 mt-0.5 italic">Belum ada wali kelas yang ditugaskan</div>
                        <div class="text-[11px] text-slate-400 mt-0.5">Tetapkan guru pembina untuk mendampingi kelas ini.</div>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0 flex-wrap">
                <a
                    href="{{ route('master.schools.show', ['school' => $school->id, 'tab' => 'classes', 'department_id' => $selectedDepartment?->id ?? $selectedClassroom->department_id]) }}"
                    class="px-3 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs flex items-center gap-1.5 transition-colors border border-slate-200/80 shadow-2xs"
                >
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5 text-slate-500"></i>
                    <span>Kembali ke Daftar Kelas</span>
                </a>

                <button
                    type="button"
                    @click="showHomeroomModal = true"
                    class="px-3.5 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold flex items-center gap-1.5 transition-colors border border-indigo-200/60 cursor-pointer"
                >
                    <i data-lucide="user-check" class="w-3.5 h-3.5"></i>
                    <span>{{ $selectedClassroom->homeroomTeacher ? 'Ganti Wali Kelas' : 'Tetapkan Wali Kelas' }}</span>
                </button>
            </div>
        </div>

        <!-- Card 2: Metrik Singkat Kelas -->
        <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Kapasitas Kelas</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-50 text-emerald-800 border border-emerald-200/60">
                    {{ $selectedClassroom->departmentProgram?->code ?? 'ATPH' }}
                </span>
            </div>
            <div class="py-2">
                <div class="text-2xl font-bold text-slate-900 font-tabular">
                    {{ $selectedClassroom->profiles->count() }} <span class="text-xs font-normal text-slate-500">Siswa Terdaftar</span>
                </div>
                <div class="text-xs text-slate-500 mt-0.5">
                    Terbagi dalam <strong class="font-tabular text-slate-800">{{ $selectedClassroom->groups->count() }}</strong> kelompok kerja lab
                </div>
            </div>
            <div class="text-[11px] text-slate-400 border-t border-slate-100 pt-2 font-tabular">
                Tahun Ajaran: {{ $selectedClassroom->academic_year }}
            </div>
        </div>
    </div>

    <!-- Workspace Sub-tabs Navigation -->
    <div class="border-b border-slate-200">
        <nav class="flex space-x-4" aria-label="Tabs Ruang Kelas">
            <button
                type="button"
                @click="classWorkspaceTab = 'students'"
                :class="classWorkspaceTab === 'students' ? 'border-[#0c3c26] text-[#0c3c26] font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 font-medium'"
                class="whitespace-nowrap py-3 px-1 border-b-2 text-xs sm:text-sm flex items-center gap-2 transition-colors cursor-pointer"
            >
                <i data-lucide="users" class="w-4 h-4"></i>
                <span>Siswa Praktikan di Kelas</span>
                <span class="px-2 py-0.5 text-xs rounded-full bg-slate-100 text-slate-600 font-tabular">
                    {{ $selectedClassroom->profiles->count() }}
                </span>
            </button>

            <button
                type="button"
                @click="classWorkspaceTab = 'groups'"
                :class="classWorkspaceTab === 'groups' ? 'border-[#0c3c26] text-[#0c3c26] font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 font-medium'"
                class="whitespace-nowrap py-3 px-1 border-b-2 text-xs sm:text-sm flex items-center gap-2 transition-colors cursor-pointer"
            >
                <i data-lucide="boxes" class="w-4 h-4"></i>
                <span>Kelompok Praktikum &amp; Trainer Kit</span>
                <span class="px-2 py-0.5 text-xs rounded-full bg-slate-100 text-slate-600 font-tabular">
                    {{ $selectedClassroom->groups->count() }}
                </span>
            </button>
        </nav>
    </div>

    <!-- SUB-TAB 1: SISWA PRAKTIKAN -->
    <div x-show="classWorkspaceTab === 'students'" class="space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs">
            <div>
                <h3 class="text-xs font-semibold text-slate-800">Daftar Anggota Siswa (Kelas)</h3>
                <p class="text-[11px] text-slate-500">Siswa yang terdaftar aktif dalam kelas {{ $selectedClassroom->name }}.</p>
            </div>
            <button
                type="button"
                @click="showAddStudentModal = true"
                class="px-3.5 py-1.5 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white font-semibold text-xs inline-flex items-center gap-1.5 transition-colors shadow-2xs cursor-pointer"
            >
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                <span>+ Tambah Siswa ke Kelas Ini</span>
            </button>
        </div>

        <!-- Filter & Pencarian Siswa di Kelas -->
        <div class="p-3 rounded-xl bg-white border border-slate-200/80 shadow-2xs">
            <form method="GET" action="{{ route('master.schools.show', $school->id) }}" class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                <input type="hidden" name="tab" value="classes">
                <input type="hidden" name="classroom_id" value="{{ $selectedClassroom->id }}">
                <input type="hidden" name="class_tab" value="students">

                <div class="relative flex-1">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input
                        type="text"
                        name="student_q"
                        value="{{ $studentQ ?? '' }}"
                        placeholder="Cari nama siswa, NIS, atau email..."
                        class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-3 py-2 text-slate-800 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26]"
                    >
                </div>

                <div class="sm:w-44">
                    <select
                        name="student_status"
                        onchange="this.form.submit()"
                        class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-700 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26] cursor-pointer"
                    >
                        <option value="">Semua Status</option>
                        <option value="active" {{ ($studentStatus ?? '') === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="inactive" {{ ($studentStatus ?? '') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>

                <div class="sm:w-52">
                    <select
                        name="student_group_id"
                        onchange="this.form.submit()"
                        class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-700 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26] cursor-pointer"
                    >
                        <option value="">Semua Kelompok</option>
                        <option value="unassigned" {{ ($studentGroupFilter ?? '') === 'unassigned' ? 'selected' : '' }}>Belum Masuk Kelompok</option>
                        @foreach($selectedClassroom->groups as $grp)
                            <option value="{{ $grp->id }}" {{ (string) ($studentGroupFilter ?? '') === (string) $grp->id ? 'selected' : '' }}>{{ $grp->name }}</option>
                        @endforeach
                    </select>
                </div>

                <button
                    type="submit"
                    class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors cursor-pointer"
                >
                    Cari
                </button>

                @if(!empty($studentQ) || !empty($studentStatus) || !empty($studentGroupFilter))
                    <a
                        href="{{ route('master.schools.show', ['school' => $school->id, 'tab' => 'classes', 'classroom_id' => $selectedClassroom->id, 'class_tab' => 'students']) }}"
                        class="px-2.5 py-2 rounded-xl text-xs text-slate-500 hover:text-slate-800 text-center"
                    >
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- Floating / Sticky Action Bar saat Siswa Dipilih via Checkbox -->
        <div
            x-show="tableSelectedStudentIds.length > 0"
            x-cloak
            class="p-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 flex flex-wrap items-center justify-between gap-3 shadow-xs"
        >
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center justify-center min-w-6 h-6 px-1.5 rounded-full bg-[#0c3c26] text-white text-xs font-bold font-tabular" x-text="tableSelectedStudentIds.length"></span>
                <span class="text-xs font-semibold text-slate-800">Siswa dipilih dari tabel</span>
            </div>

            <form
                :action="'{{ url('/classes/' . $selectedClassroom->id . '/groups') }}/' + tableTargetGroupId + '/bulk-allocate'"
                method="POST"
                class="flex items-center gap-2 flex-wrap"
            >
                @csrf
                <input type="hidden" name="redirect_to" value="{{ route('master.schools.show', ['school' => $school->id, 'tab' => 'classes', 'classroom_id' => $selectedClassroom->id, 'class_tab' => 'students']) }}">
                <template x-for="id in tableSelectedStudentIds" :key="id">
                    <input type="hidden" name="student_ids[]" :value="id">
                </template>

                <div class="flex items-center gap-1.5">
                    <label for="hubTargetGroupSelect" class="text-xs font-medium text-slate-600 shrink-0">Pindahkan ke:</label>
                    <select
                        id="hubTargetGroupSelect"
                        x-model="tableTargetGroupId"
                        required
                        class="text-xs bg-white border border-emerald-300 rounded-xl px-3 py-1.5 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 cursor-pointer font-medium"
                    >
                        <option value="">-- Pilih Kelompok Tujuan --</option>
                        @foreach($selectedClassroom->groups as $grp)
                            <option value="{{ $grp->id }}">{{ $grp->name }}</option>
                        @endforeach
                    </select>
                </div>

                <button
                    type="submit"
                    :disabled="!tableTargetGroupId"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-semibold text-white bg-[#0c3c26] hover:bg-[#082819] transition-colors shadow-2xs disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer flex items-center gap-1.5"
                >
                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    <span>Terapkan</span>
                </button>

                <button
                    type="button"
                    @click="tableSelectedStudentIds = []"
                    class="px-2.5 py-1.5 rounded-xl text-xs font-medium text-slate-600 hover:bg-slate-200/60 transition-colors cursor-pointer"
                >
                    Batal
                </button>
            </form>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-semibold text-slate-500 uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-3 w-10 text-center">
                                <input
                                    type="checkbox"
                                    @click="toggleTableSelectAll({{ json_encode($classroomStudents ? $classroomStudents->pluck('user_id')->all() : []) }})"
                                    :checked="{{ json_encode($classroomStudents ? $classroomStudents->pluck('user_id')->all() : []) }}.length > 0 && {{ json_encode($classroomStudents ? $classroomStudents->pluck('user_id')->all() : []) }}.every(id => tableSelectedStudentIds.includes(id))"
                                    class="w-4 h-4 rounded border-slate-300 text-[#0c3c26] focus:ring-[#0c3c26]/20 cursor-pointer align-middle"
                                    title="Pilih semua siswa di halaman ini"
                                >
                            </th>
                            <th class="py-3 px-4">Nama Siswa</th>
                            <th class="py-3 px-4">NIS / Identitas</th>
                            <th class="py-3 px-4">Email Login</th>
                            <th class="py-3 px-4 text-center">Kelompok Praktikum</th>
                            <th class="py-3 px-4 text-center">Unit Trainer Kit</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($classroomStudents as $profile)
                            @php
                                $studentUser = $profile->user;
                                $group = $profile->studentGroup;
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-3 text-center">
                                    @if($studentUser)
                                        <input
                                            type="checkbox"
                                            :value="{{ $studentUser->id }}"
                                            x-model="tableSelectedStudentIds"
                                            class="w-4 h-4 rounded border-slate-300 text-[#0c3c26] focus:ring-[#0c3c26]/20 cursor-pointer align-middle"
                                        >
                                    @endif
                                </td>
                                <td class="py-3 px-4 font-semibold text-slate-900">
                                    {{ $studentUser?->name ?? '—' }}
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-600">
                                    {{ $profile->identifier_number ?: '—' }}
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-600 text-[11px]">
                                    {{ $studentUser?->email ?? '—' }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($group)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200/60">
                                            {{ $group->name }}
                                        </span>
                                    @else
                                        <span class="text-slate-400 italic text-[11px]">Belum Berkelompok</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($group && $group->device)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-mono font-bold bg-emerald-50 text-emerald-800 border border-emerald-200/60">
                                            {{ $group->device->code }}
                                        </span>
                                    @else
                                        <span class="text-slate-400 italic text-[11px]">—</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        @if($studentUser)
                                            <!-- Tombol Alokasi Kelompok -->
                                            <button
                                                type="button"
                                                @click="allocateStudentData.student_id = '{{ $studentUser->id }}'; showAllocateStudentModal = true"
                                                class="px-2 py-1 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition-colors cursor-pointer"
                                                title="Alokasikan ke Kelompok"
                                            >
                                                {{ $group ? 'Ganti Kelompok' : 'Pilih Kelompok' }}
                                            </button>

                                            <!-- Tombol Lepas dari Kelas dengan Modal Kustom -->
                                            <button
                                                type="button"
                                                @click="$dispatch('open-confirm-modal', {
                                                    actionUrl: '{{ route('classes.students.remove', ['classroom' => $selectedClassroom->id, 'student' => $studentUser->id]) }}?redirect_to={{ urlencode(route('master.schools.show', ['school' => $school->id, 'tab' => 'classes', 'classroom_id' => $selectedClassroom->id])) }}',
                                                    method: 'DELETE',
                                                    theme: 'warning',
                                                    countdown: 0,
                                                    title: 'Keluarkan Siswa dari Kelas',
                                                    badge: 'Pelepasan Anggota',
                                                    itemName: '{{ $studentUser->name }} ({{ $selectedClassroom->name }})',
                                                    itemDetails: 'Siswa akan dikeluarkan dari daftar rombel kelas ini. Akun siswa TETAP AMAN dan tidak terhapus dari sekolah.',
                                                    confirmText: 'Ya, Keluarkan Siswa'
                                                })"
                                                class="p-1 rounded-md text-rose-500 hover:text-rose-700 hover:bg-rose-50 transition-colors cursor-pointer"
                                                title="Keluarkan dari Kelas"
                                            >
                                                <i data-lucide="user-x" class="w-3.5 h-3.5"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-400 italic">
                                    Belum ada siswa praktikan yang terdaftar di kelas ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($classroomStudents)
            <x-table-pagination
                :paginator="$classroomStudents"
                class="rounded-xl border border-slate-200/80 shadow-2xs bg-white"
            />
        @endif
    </div>

    <!-- SUB-TAB 2: KELOMPOK PRAKTIKUM & TRAINER KIT -->
    <div x-show="classWorkspaceTab === 'groups'" class="space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs">
            <div>
                <h3 class="text-xs font-semibold text-slate-800">Daftar Kelompok Kerja Laboratorium &amp; Trainer Kit</h3>
                <p class="text-[11px] text-slate-500">Pembagian regu praktikan untuk mengoperasikan stasiun Trainer Kit secara simultan.</p>
            </div>
            <button
                type="button"
                @click="showGroupModal = true"
                class="px-3.5 py-1.5 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white font-semibold text-xs inline-flex items-center gap-1.5 transition-colors shadow-2xs cursor-pointer"
            >
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>+ Buat Kelompok Baru</span>
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($selectedClassroom->groups as $group)
                <div class="rounded-2xl bg-white border border-slate-200/80 shadow-2xs flex flex-col justify-between overflow-hidden">
                    <div class="p-5 space-y-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h4 class="text-base font-bold text-slate-900">{{ $group->name }}</h4>
                                <div class="flex items-center gap-2 mt-1">
                                    @if($group->device)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-mono font-bold bg-emerald-50 text-emerald-800 border border-emerald-200/60">
                                            <i data-lucide="cpu" class="w-3 h-3 mr-1 text-emerald-600"></i>
                                            {{ $group->device->code }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] bg-slate-100 text-slate-500 border border-slate-200">
                                            Belum Ada Unit Kit
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-center gap-1">
                                <button
                                    type="button"
                                    @click="openEditGroup({{ json_encode($group) }})"
                                    class="p-1 rounded-md text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer"
                                    title="Edit Kelompok"
                                >
                                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                </button>
                                <button
                                    type="button"
                                    @click="$dispatch('open-confirm-modal', {
                                        actionUrl: '{{ route('groups.destroy', $group) }}?redirect_to={{ urlencode(route('master.schools.show', ['school' => $school->id, 'tab' => 'classes', 'classroom_id' => $selectedClassroom->id])) }}',
                                        method: 'DELETE',
                                        theme: 'warning',
                                        countdown: 0,
                                        title: 'Hapus Kelompok Praktikum',
                                        badge: 'Pembubaran Kelompok',
                                        itemName: '{{ $group->name }}',
                                        itemDetails: '{{ $group->schedules_count > 0 ? "Kelompok ini terhubung ke {$group->schedules_count} jadwal; jadwal akan dilepaskan dari kelompok. " : "" }}Seluruh siswa anggota kelompok akan otomatis dilepaskan dan tetap berada di dalam kelas ini.',
                                        confirmText: 'Ya, Hapus Kelompok'
                                    })"
                                    class="p-1 rounded-md text-rose-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                    title="Hapus Kelompok"
                                >
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Leader Info -->
                        <div class="text-xs text-slate-600 bg-slate-50 p-2.5 rounded-xl border border-slate-100 space-y-1">
                            <div class="text-[10px] uppercase font-semibold text-slate-400">Ketua Kelompok</div>
                            <div class="font-semibold text-slate-800 flex items-center gap-1.5">
                                <i data-lucide="user-check" class="w-3.5 h-3.5 text-indigo-600"></i>
                                <span>{{ $group->leader->name ?? 'Belum Ditentukan' }}</span>
                            </div>
                        </div>

                        <!-- Member List -->
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between text-xs text-slate-500">
                                <span>Anggota Kelompok ({{ $group->profiles->count() }} Siswa):</span>
                            </div>
                            <div class="space-y-1 max-h-36 overflow-y-auto pr-1">
                                @forelse($group->profiles as $memberProfile)
                                    <div class="flex items-center justify-between p-1.5 rounded-lg bg-slate-50 text-xs">
                                        <span class="font-medium text-slate-800 truncate">{{ $memberProfile->user?->name ?? 'Siswa' }}</span>
                                        <button
                                            type="button"
                                            @click="$dispatch('open-confirm-modal', {
                                                actionUrl: '{{ route('students.unassign-group', $memberProfile->user_id) }}?redirect_to={{ urlencode(route('master.schools.show', ['school' => $school->id, 'tab' => 'classes', 'classroom_id' => $selectedClassroom->id])) }}',
                                                method: 'POST',
                                                theme: 'warning',
                                                countdown: 0,
                                                title: 'Keluarkan Siswa dari Kelompok',
                                                badge: 'Pelepasan Anggota',
                                                itemName: '{{ $memberProfile->user?->name ?? 'Siswa' }} ({{ $group->name }})',
                                                itemDetails: 'Siswa akan dikeluarkan dari kelompok kerja ini dan statusnya menjadi belum teralokasi ke kelompok manapun di kelas.',
                                                confirmText: 'Ya, Lepas dari Kelompok'
                                            })"
                                            class="text-slate-400 hover:text-rose-600 text-[11px] p-0.5 cursor-pointer"
                                            title="Lepas dari kelompok"
                                        >
                                            <i data-lucide="x" class="w-3 h-3"></i>
                                        </button>
                                    </div>
                                @empty
                                    <div class="text-[11px] text-slate-400 italic py-1">Belum ada siswa di kelompok ini.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <!-- Footer Action: Tambahkan Siswa ke Kelompok Ini -->
                    <div class="p-3 bg-slate-50 border-t border-slate-100 flex items-center justify-end">
                        <button
                            type="button"
                            @click="openAllocateModal('{{ $group->id }}', '{{ $group->name }}')"
                            class="w-full py-2.5 px-3 rounded-xl text-xs font-semibold text-[#0c3c26] bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/80 transition-colors text-center flex items-center justify-center gap-1.5 cursor-pointer shadow-2xs"
                        >
                            <i data-lucide="check-square" class="w-4 h-4 text-emerald-700"></i>
                            <span>+ Tambah Anggota (Pilih Massal Checkbox)</span>
                        </button>
                    </div>
                </div>
            @empty
                <div class="col-span-full py-10 px-6 rounded-2xl bg-white border border-slate-200/80 text-center space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center mx-auto text-slate-500">
                        <i data-lucide="boxes" class="w-6 h-6"></i>
                    </div>
                    <div class="space-y-1">
                        <h4 class="font-bold text-slate-800 text-sm">Belum Ada Kelompok Praktikum</h4>
                        <p class="text-xs text-slate-500 max-w-sm mx-auto">
                            Buat regu praktikum untuk membagi siswa ke stasiun Trainer Kit RS485 yang tersedia di sekolah ini.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="showGroupModal = true"
                        class="px-4 py-2 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white font-semibold text-xs inline-flex items-center gap-1.5 transition-colors shadow-2xs cursor-pointer"
                    >
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        <span>Buat Kelompok Pertama</span>
                    </button>
                </div>
            @endforelse
        </div>
    </div>
</div>
