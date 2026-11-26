{{-- MODALS UNTUK KELAS, WALI KELAS, SISWA, & KELOMPOK DI HUB SEKOLAH --}}

{{-- 1. Modal: Tambah Kelas Baru --}}
@if(!empty($selectedDepartment))
<div
    x-show="showClassModal"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
>
    <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 space-y-4 shadow-xl border border-slate-200" @click.outside="showClassModal = false">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="font-bold text-slate-900 text-base">Tambah Kelas Baru</h3>
                <p class="text-xs text-slate-500">Program Keahlian: [{{ $selectedDepartment->code }}] {{ $selectedDepartment->name }}</p>
            </div>
            <button type="button" @click="showClassModal = false" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('classes.store') }}" class="space-y-3.5">
            @csrf
            <input type="hidden" name="school_id" value="{{ $school->id }}">
            <input type="hidden" name="department_id" value="{{ $selectedDepartment->id }}">
            <input type="hidden" name="redirect_to" value="{{ route('master.schools.show', ['school' => $school->id, 'tab' => 'classes', 'department_id' => $selectedDepartment->id]) }}">

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kelas *</label>
                <input type="text" name="name" required placeholder="Contoh: X {{ $selectedDepartment->code }} 1" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tahun Ajaran *</label>
                <input type="text" name="academic_year" value="{{ $school->schoolSetting->academic_year ?? '2026/2027' }}" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none font-tabular">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Wali Kelas / Guru Pendamping (Opsional)</label>
                <select name="homeroom_teacher_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                    <option value="">-- Tetapkan Nanti di Ruang Kelas --</option>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}">{{ $teacher->name }} ({{ $teacher->email }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan / Deskripsi Kelas</label>
                <textarea name="description" rows="2" placeholder="Keterangan singkat kelas..." class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none resize-none"></textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" @click="showClassModal = false" class="px-3.5 py-2 rounded-xl text-xs font-medium text-slate-600 hover:bg-slate-100">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-[#0c3c26] hover:bg-[#082819] transition-colors shadow-2xs">Simpan Kelas</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- 2. Modal: Edit Kelas --}}
<div
    x-show="showEditClassModal"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
>
    <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 space-y-4 shadow-xl border border-slate-200" @click.outside="showEditClassModal = false">
        <div class="flex items-center justify-between">
            <h3 class="font-bold text-slate-900 text-base">Edit Kelas</h3>
            <button type="button" @click="showEditClassModal = false" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form :action="'{{ url('/classes') }}/' + editClassData.id" method="POST" class="space-y-3.5">
            @csrf
            @method('PUT')
            <input type="hidden" name="department_id" :value="editClassData.department_id">
            <input type="hidden" name="redirect_to" value="{{ !empty($selectedDepartment) ? route('master.schools.show', ['school' => $school->id, 'tab' => 'classes', 'department_id' => $selectedDepartment->id]) : route('master.schools.show', ['school' => $school->id, 'tab' => 'classes']) }}">

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kelas *</label>
                <input type="text" name="name" x-model="editClassData.name" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tahun Ajaran *</label>
                <input type="text" name="academic_year" x-model="editClassData.academic_year" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none font-tabular">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Wali Kelas / Guru Pendamping</label>
                <select name="homeroom_teacher_id" x-model="editClassData.homeroom_teacher_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                    <option value="">-- Belum Ditentukan --</option>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}">{{ $teacher->name }} ({{ $teacher->email }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan / Deskripsi Kelas</label>
                <textarea name="description" x-model="editClassData.description" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none resize-none"></textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" @click="showEditClassModal = false" class="px-3.5 py-2 rounded-xl text-xs font-medium text-slate-600 hover:bg-slate-100">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-[#0c3c26] hover:bg-[#082819] transition-colors shadow-2xs">Perbarui Kelas</button>
            </div>
        </form>
    </div>
</div>

@if(!empty($selectedClassroom))
{{-- 3. Modal: Tetapkan / Ganti Wali Kelas --}}
<div
    x-show="showHomeroomModal"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
>
    <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 space-y-4 shadow-xl border border-slate-200" @click.outside="showHomeroomModal = false">
        <div class="flex items-center justify-between">
            <h3 class="font-bold text-slate-900 text-base">Tetapkan Wali Kelas</h3>
            <button type="button" @click="showHomeroomModal = false" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('classes.homeroom.update', $selectedClassroom->id) }}" class="space-y-4">
            @csrf
            <input type="hidden" name="redirect_to" value="{{ route('master.schools.show', ['school' => $school->id, 'tab' => 'classes', 'classroom_id' => $selectedClassroom->id]) }}">

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Guru Pembina / Wali Kelas</label>
                <select name="homeroom_teacher_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                    <option value="">-- Kosongkan (Belum Ada Wali Kelas) --</option>
                    @foreach($teachers as $tch)
                        <option value="{{ $tch->id }}" {{ $selectedClassroom->homeroom_teacher_id === $tch->id ? 'selected' : '' }}>
                            {{ $tch->name }} ({{ $tch->email }})
                        </option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-400 mt-1">Daftar guru terverifikasi pada sekolah ini.</p>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" @click="showHomeroomModal = false" class="px-3.5 py-2 rounded-xl text-xs font-medium text-slate-600 hover:bg-slate-100">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-[#0c3c26] hover:bg-[#082819] transition-colors shadow-2xs">Simpan Wali Kelas</button>
            </div>
        </form>
    </div>
</div>

{{-- 4. Modal: Tambah Siswa Baru Langsung ke Kelas --}}
<div
    x-show="showAddStudentModal"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
>
    <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 space-y-4 shadow-xl border border-slate-200" @click.outside="showAddStudentModal = false">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="font-bold text-slate-900 text-base">Tambah Siswa ke Kelas</h3>
                <p class="text-xs text-slate-500">Kelas: {{ $selectedClassroom->name }}</p>
            </div>
            <button type="button" @click="showAddStudentModal = false" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('classes.students.storeDirect', $selectedClassroom->id) }}" class="space-y-3">
            @csrf
            <input type="hidden" name="redirect_to" value="{{ route('master.schools.show', ['school' => $school->id, 'tab' => 'classes', 'classroom_id' => $selectedClassroom->id]) }}">

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap Siswa *</label>
                <input type="text" name="name" required placeholder="Contoh: Muhammad Rizky" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Email Login *</label>
                <input type="email" name="email" required placeholder="rizky@siswa.sekolah.sch.id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">NIS / NISN</label>
                    <input type="text" name="identifier_number" placeholder="202601001" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. WhatsApp</label>
                    <input type="text" name="phone" placeholder="08123456789" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                </div>
            </div>

            <p class="text-[11px] text-slate-400">Password akun siswa default akan diset sesuai nomor identitas / random dan wajib diubah saat login pertama.</p>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" @click="showAddStudentModal = false" class="px-3.5 py-2 rounded-xl text-xs font-medium text-slate-600 hover:bg-slate-100">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-[#0c3c26] hover:bg-[#082819] transition-colors shadow-2xs">Simpan Siswa</button>
            </div>
        </form>
    </div>
</div>

{{-- 5. Modal: Buat Kelompok Praktikum Baru --}}
<div
    x-show="showGroupModal"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
>
    <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 space-y-4 shadow-xl border border-slate-200" @click.outside="showGroupModal = false">
        <div class="flex items-center justify-between">
            <h3 class="font-bold text-slate-900 text-base">Buat Kelompok Praktikum Baru</h3>
            <button type="button" @click="showGroupModal = false" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('classes.groups.store', $selectedClassroom->id) }}" class="space-y-3.5">
            @csrf
            <input type="hidden" name="redirect_to" value="{{ route('master.schools.show', ['school' => $school->id, 'tab' => 'classes', 'classroom_id' => $selectedClassroom->id]) }}">

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kelompok *</label>
                <input type="text" name="name" required placeholder="Contoh: Kelompok 1 - Hidroponik NFT" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Unit Trainer Kit RS485</label>
                <select name="device_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                    <option value="">-- Tetapkan Unit Nanti --</option>
                    @foreach($devices as $dev)
                        <option value="{{ $dev->id }}">[{{ $dev->code }}] {{ $dev->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Ketua Kelompok (Dari Siswa Kelas Ini)</label>
                <select name="leader_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                    <option value="">-- Belum Ditentukan --</option>
                    @foreach($allClassStudents as $stu)
                        <option value="{{ $stu->id }}">{{ $stu->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Kelompok</label>
                <textarea name="notes" rows="2" placeholder="Fokus percobaan / catatan praktikum..." class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none resize-none"></textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" @click="showGroupModal = false" class="px-3.5 py-2 rounded-xl text-xs font-medium text-slate-600 hover:bg-slate-100">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-[#0c3c26] hover:bg-[#082819] transition-colors shadow-2xs">Simpan Kelompok</button>
            </div>
        </form>
    </div>
</div>

{{-- 6. Modal: Edit Kelompok Praktikum --}}
<div
    x-show="showEditGroupModal"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
>
    <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 space-y-4 shadow-xl border border-slate-200" @click.outside="showEditGroupModal = false">
        <div class="flex items-center justify-between">
            <h3 class="font-bold text-slate-900 text-base">Edit Kelompok Praktikum</h3>
            <button type="button" @click="showEditGroupModal = false" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form :action="'{{ url('/groups') }}/' + editGroupData.id" method="POST" class="space-y-3.5">
            @csrf
            @method('PUT')
            <input type="hidden" name="redirect_to" value="{{ route('master.schools.show', ['school' => $school->id, 'tab' => 'classes', 'classroom_id' => $selectedClassroom->id]) }}">

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kelompok *</label>
                <input type="text" name="name" x-model="editGroupData.name" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Unit Trainer Kit RS485</label>
                <select name="device_id" x-model="editGroupData.device_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                    <option value="">-- Lepas Penugasan Unit Kit --</option>
                    @foreach($devices as $dev)
                        <option value="{{ $dev->id }}">[{{ $dev->code }}] {{ $dev->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Ketua Kelompok</label>
                <select name="leader_id" x-model="editGroupData.leader_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                    <option value="">-- Belum Ditentukan --</option>
                    @foreach($allClassStudents as $stu)
                        <option value="{{ $stu->id }}">{{ $stu->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Kelompok</label>
                <textarea name="notes" x-model="editGroupData.notes" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none resize-none"></textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" @click="showEditGroupModal = false" class="px-3.5 py-2 rounded-xl text-xs font-medium text-slate-600 hover:bg-slate-100">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-[#0c3c26] hover:bg-[#082819] transition-colors shadow-2xs">Perbarui Kelompok</button>
            </div>
        </form>
    </div>
</div>

{{-- 7. Modal: Alokasikan Siswa ke Kelompok --}}
<div
    x-show="showAllocateStudentModal"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
>
    <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 space-y-4 shadow-xl border border-slate-200" @click.outside="showAllocateStudentModal = false">
        <div class="flex items-center justify-between">
            <h3 class="font-bold text-slate-900 text-base">Alokasikan Siswa ke Kelompok</h3>
            <button type="button" @click="showAllocateStudentModal = false" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form :action="'{{ url('/students') }}/' + allocateStudentData.student_id + '/allocation'" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="classroom_id" value="{{ $selectedClassroom->id }}">

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Kelompok Praktikum</label>
                <select name="student_group_id" x-model="allocateStudentData.student_group_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                    <option value="">-- Lepas dari Semua Kelompok --</option>
                    @foreach($selectedClassroom->groups as $grp)
                        <option value="{{ $grp->id }}">{{ $grp->name }} (Unit: {{ $grp->device->code ?? 'Belum ada unit' }})</option>
                    @endforeach
                </select>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" @click="showAllocateStudentModal = false" class="px-3.5 py-2 rounded-xl text-xs font-medium text-slate-600 hover:bg-slate-100">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-[#0c3c26] hover:bg-[#082819] transition-colors shadow-2xs">Simpan Penempatan</button>
            </div>
        </form>
    </div>
</div>
@endif
