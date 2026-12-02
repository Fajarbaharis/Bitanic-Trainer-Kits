{{-- MODALS UNTUK GURU & ADMIN SEKOLAH DI HUB SEKOLAH --}}

{{-- 1. Modal: Tambah Guru Baru --}}
<div
    x-show="showCreateTeacherModal"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
    @keydown.escape.window="showCreateTeacherModal = false"
>
    <div
        x-data="{
            deptId: '',
            clsId: '',
            classrooms: @js($classrooms->map(fn($c) => ['id' => $c->id, 'name' => $c->name, 'department_id' => $c->department_id])->values()),
            getFilteredClassrooms() {
                if (!this.deptId) return [];
                return this.classrooms.filter(c => String(c.department_id) === String(this.deptId));
            }
        }"
        class="bg-white rounded-2xl max-w-xl w-full shadow-2xl border border-slate-200/80 overflow-hidden"
    >
        <!-- Modal Header -->
        <div class="px-6 py-4.5 bg-slate-50/80 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-100/70 text-[#0c3c26] flex items-center justify-center shrink-0 border border-emerald-200/50">
                    <i data-lucide="graduation-cap" class="w-5 h-5 text-emerald-800"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-base tracking-tight">Tambah Guru Pembimbing</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Institusi: <strong class="text-slate-800">{{ $school->name }}</strong></p>
                </div>
            </div>
            <button type="button" @click="showCreateTeacherModal = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-600 hover:bg-slate-200/60 transition-colors cursor-pointer">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Modal Form -->
        <form method="POST" action="{{ route('master.teachers.store') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="school_id" value="{{ $school->id }}">
            <input type="hidden" name="redirect_to" value="{{ route('master.schools.show', ['school' => $school->id, 'tab' => 'teachers', 'subtab' => 'teachers'], false) }}">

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

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jurusan / Program Keahlian (Opsional)</label>
                        <select
                            name="department_id"
                            x-model="deptId"
                            @change="clsId = ''"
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
                            x-model="clsId"
                            :disabled="!deptId"
                            class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed transition-colors"
                        >
                            <option value="" x-text="!deptId ? '-- Pilih Jurusan Terlebih Dahulu --' : '-- Tanpa Wali Kelas (Atur Nanti) --'"></option>
                            <template x-for="cls in getFilteredClassrooms()" :key="cls.id">
                                <option :value="cls.id" x-text="cls.name"></option>
                            </template>
                        </select>
                    </div>
                </div>
                <div x-show="deptId && getFilteredClassrooms().length === 0" class="p-2.5 rounded-xl bg-amber-50/80 border border-amber-200/70 text-[11px] text-amber-800 flex items-center gap-2">
                    <i data-lucide="alert-circle" class="w-3.5 h-3.5 text-amber-600 shrink-0"></i>
                    <span>Belum ada kelas yang terdaftar pada jurusan ini. Guru tetap dapat didaftarkan tanpa penugasan wali kelas.</span>
                </div>
            </div>

            <!-- Footer Actions -->
            <div class="pt-3.5 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" @click="showCreateTeacherModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-semibold text-xs transition-colors cursor-pointer">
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

{{-- 2. Modal: Edit Data Guru --}}
<div
    x-show="showEditTeacherModal"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
    @keydown.escape.window="showEditTeacherModal = false"
>
    <div class="bg-white rounded-2xl max-w-lg w-full p-5 sm:p-6 space-y-4 shadow-xl border border-slate-200">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-800 flex items-center justify-center shrink-0">
                    <i data-lucide="user-check" class="w-5 h-5 text-emerald-700"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Edit Data Guru</h3>
                    <p class="text-xs text-slate-500">Perbarui profil tenaga pendidik</p>
                </div>
            </div>
            <button type="button" @click="showEditTeacherModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form method="POST" :action="editTeacherData.action_url" class="space-y-3.5">
            @csrf
            @method('PUT')
            <input type="hidden" name="school_id" value="{{ $school->id }}">
            <input type="hidden" name="redirect_to" value="{{ route('master.schools.show', ['school' => $school->id, 'tab' => 'teachers', 'subtab' => 'teachers'], false) }}">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap Guru <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" x-model="editTeacherData.name" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email Akun (Login) <span class="text-rose-500">*</span></label>
                    <input type="email" name="email" x-model="editTeacherData.email" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">NIP / Nomor Identitas</label>
                    <input type="text" name="identifier_number" x-model="editTeacherData.identifier_number" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Program Keahlian / Jurusan</label>
                    <select name="department" x-model="editTeacherData.department" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                        <option value="">-- Umum / Lintas Jurusan --</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->name }}">{{ $dept->code }} - {{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Spesialisasi Kejuruan</label>
                    <input type="text" name="specialization" x-model="editTeacherData.specialization" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Penugasan Wali Kelas</label>
                    <select name="classroom_id" x-model="editTeacherData.classroom_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                        <option value="">-- Bukan Wali Kelas --</option>
                        @foreach($classrooms as $cls)
                            <option value="{{ $cls->id }}">{{ $cls->name }} ({{ $cls->academic_year }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. Kontak / WhatsApp</label>
                    <input type="text" name="phone" x-model="editTeacherData.phone" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] focus:outline-none">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                <button type="button" @click="showEditTeacherModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white text-xs font-semibold transition-colors shadow-2xs cursor-pointer">
                    Perbarui Data Guru
                </button>
            </div>
        </form>
    </div>
</div>

{{-- 3. Modal: Tambah Admin Sekolah --}}
<div
    x-show="showCreateAdminModal"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
    @keydown.escape.window="showCreateAdminModal = false"
>
    <div class="bg-white rounded-2xl max-w-lg w-full p-5 sm:p-6 space-y-4 shadow-xl border border-slate-200">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <i data-lucide="shield-check" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Buat Akun Admin Sekolah</h3>
                    <p class="text-xs text-slate-500">Institusi: <strong class="text-slate-800">{{ $school->name }}</strong></p>
                </div>
            </div>
            <button type="button" @click="showCreateAdminModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('master.schools.admins.store', $school) }}" class="space-y-4">
            @csrf
            <input type="hidden" name="subtab" value="admins">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap Admin <span class="text-rose-500">*</span></label>
                <input type="text" name="name" required placeholder="Contoh: Budi Santoso, S.Kom" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Email Akun (Login) <span class="text-rose-500">*</span></label>
                <input type="email" name="email" required placeholder="admin@sekolah.sch.id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">No. Kontak / WhatsApp</label>
                <input type="text" name="phone" placeholder="Contoh: 08123456789" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Awal <span class="text-rose-500">*</span></label>
                <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 focus:outline-none">
                <p class="text-[11px] text-slate-400 mt-1">Admin wajib mengganti kata sandi ini pada saat login perdana.</p>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                <button type="button" @click="showCreateAdminModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold transition-colors shadow-2xs cursor-pointer">
                    Simpan Akun Admin
                </button>
            </div>
        </form>
    </div>
</div>

{{-- 4. Modal: Edit Admin Sekolah --}}
<div
    x-show="showEditAdminModal"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
    @keydown.escape.window="showEditAdminModal = false"
>
    <div class="bg-white rounded-2xl max-w-lg w-full p-5 sm:p-6 space-y-4 shadow-xl border border-slate-200">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <i data-lucide="user-cog" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Edit Akun Admin Sekolah</h3>
                    <p class="text-xs text-slate-500">Perbarui informasi kontak admin</p>
                </div>
            </div>
            <button type="button" @click="showEditAdminModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form method="POST" :action="editAdminData.action_url" class="space-y-4">
            @csrf
            @method('PUT')
            <input type="hidden" name="role" value="admin_sekolah">
            <input type="hidden" name="school_id" value="{{ $school->id }}">
            <input type="hidden" name="redirect_to" value="{{ route('master.schools.show', ['school' => $school->id, 'tab' => 'teachers', 'subtab' => 'admins'], false) }}">

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap Admin <span class="text-rose-500">*</span></label>
                <input type="text" name="name" x-model="editAdminData.name" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Email Akun (Login) <span class="text-rose-500">*</span></label>
                <input type="email" name="email" x-model="editAdminData.email" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">No. Kontak / WhatsApp</label>
                <input type="text" name="phone" x-model="editAdminData.phone" placeholder="Contoh: 08123456789" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Baru (Opsional)</label>
                <input type="password" name="password" id="edit_admin_password" minlength="8" placeholder="Kosongkan jika tidak ingin mengubah" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 focus:outline-none">
                <p class="text-[11px] text-slate-400 mt-1">Isi minimal 8 karakter hanya jika ingin mengganti kata sandi admin.</p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-slate-700">Status Akun</p>
                        <p class="text-[11px] text-slate-500" x-text="editAdminData.is_active ? 'Akun aktif dan dapat login.' : 'Akun nonaktif dan tidak dapat login.'"></p>
                    </div>
                    <input type="hidden" name="is_active" :value="editAdminData.is_active ? 1 : 0">
                    <button
                        type="button"
                        role="switch"
                        @click="editAdminData.is_active = !Boolean(editAdminData.is_active)"
                        class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors cursor-pointer focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        :class="Boolean(editAdminData.is_active) ? 'bg-emerald-500' : 'bg-slate-300'"
                        :aria-checked="Boolean(editAdminData.is_active).toString()"
                        aria-label="Ubah status aktif akun admin"
                    >
                        <span
                            class="inline-block h-4 w-4 rounded-full bg-white shadow-xs transition-transform"
                            :style="Boolean(editAdminData.is_active) ? 'transform: translateX(1.5rem)' : 'transform: translateX(0.25rem)'"
                        ></span>
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                <button type="button" @click="showEditAdminModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold transition-colors shadow-2xs cursor-pointer">
                    Perbarui Akun Admin
                </button>
            </div>
        </form>
    </div>
</div>
