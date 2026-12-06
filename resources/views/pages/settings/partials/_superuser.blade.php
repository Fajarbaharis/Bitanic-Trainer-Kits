@php
    $suDefaultTab = request()->query('tab');
    if (! in_array($suDefaultTab, ['branding', 'kit-format', 'audit'], true)) {
        $suDefaultTab = (request()->has('page') || request()->has('search') || request()->has('role')) ? 'audit' : 'branding';
    }
@endphp

<div class="space-y-6" x-data="{ suTab: '{{ $suDefaultTab }}' }">
    {{-- ZONA 1: ASYMMETRIC HERO SPLIT (7 COLS KIRI HIJAU GELAP + 5 COLS KANAN PUTIH) --}}
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5" aria-label="Ringkasan Identitas dan Pemeliharaan Platform">
        {{-- Kiri: Kartu Hijau Gelap (#0c3c26) --}}
        <div class="lg:col-span-7 rounded-xl bg-[#0c3c26] text-white p-5 sm:p-6 flex flex-col justify-between gap-5 border border-[#0c3c26]">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                <div class="space-y-2">
                    <div class="text-xs font-medium text-emerald-200/90">Konfigurasi Operasional Platform</div>
                    <div class="text-2xl sm:text-3xl font-bold tracking-tight text-white">
                        {{ $platformBranding['version'] }}
                    </div>
                    <p class="text-xs text-emerald-100/80">
                        {{ $platformBranding['copyright'] }}
                    </p>
                </div>

                <form method="POST" action="{{ route('settings.clear-cache') }}" class="shrink-0">
                    @csrf
                    <input type="hidden" name="tab" :value="suTab">
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-2 min-h-[40px] px-3.5 py-2 rounded-lg bg-white/10 hover:bg-white/20 border border-white/15 text-xs font-semibold text-white transition-colors cursor-pointer"
                    >
                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                        <span>Bersihkan Cache Platform</span>
                    </button>
                </form>
            </div>

            <div class="pt-4 border-t border-white/15 grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="px-3.5 py-2.5 rounded-lg bg-white/5 border border-white/10">
                    <div class="text-[11px] text-emerald-200/75">Sekolah Mitra</div>
                    <div class="font-tabular text-lg font-bold text-white mt-0.5">
                        {{ $superuserStats['schools_active'] }} <span class="text-xs font-normal text-emerald-200/70">/ {{ $superuserStats['schools_total'] }} aktif</span>
                    </div>
                </div>
                <div class="px-3.5 py-2.5 rounded-lg bg-white/5 border border-white/10">
                    <div class="text-[11px] text-emerald-200/75">Perangkat Terdaftar</div>
                    <div class="font-tabular text-lg font-bold text-white mt-0.5">
                        {{ $superuserStats['devices_total'] }} <span class="text-xs font-normal text-emerald-200/70">unit</span>
                    </div>
                </div>
                <div class="px-3.5 py-2.5 rounded-lg bg-white/5 border border-white/10">
                    <div class="text-[11px] text-emerald-200/75">Saran Serial Berikutnya</div>
                    <div class="font-mono text-xs font-bold text-emerald-200 mt-1.5 truncate" title="{{ $suggestedSerialNumber }}">
                        {{ $suggestedSerialNumber }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Kanan: Pintasan Operasional Superuser --}}
        <div class="lg:col-span-5 rounded-xl bg-white border border-slate-200 p-5 sm:p-6 flex flex-col justify-between gap-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Pintasan Operasional Superuser</h2>
                <p class="text-xs text-slate-500 mt-0.5">Akses langsung modul pengelolaan inti di level platform pusat.</p>
            </div>

            <div class="divide-y divide-slate-100 border border-slate-200 rounded-lg overflow-hidden">
                <a href="{{ route('master.schools.index') }}" class="px-3.5 py-2.5 bg-white hover:bg-slate-50 transition-colors flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-xs font-semibold text-slate-900">Master Sekolah Mitra</div>
                        <div class="text-[11px] text-slate-500 truncate">Kelola profil sekolah, wilayah, dan akun admin sekolah</div>
                    </div>
                    <span class="text-[11px] font-semibold text-emerald-700 shrink-0">Buka</span>
                </a>
                <a href="{{ route('master.licenses.index') }}" class="px-3.5 py-2.5 bg-white hover:bg-slate-50 transition-colors flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-xs font-semibold text-slate-900">Master Lisensi LMS</div>
                        <div class="text-[11px] text-slate-500 truncate">Aktivasi, perpanjangan termin, dan masa berlaku lisensi</div>
                    </div>
                    <span class="text-[11px] font-semibold text-emerald-700 shrink-0">Buka</span>
                </a>
                <a href="{{ route('master.trainer-kits.index') }}" class="px-3.5 py-2.5 bg-white hover:bg-slate-50 transition-colors flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-xs font-semibold text-slate-900">Inventori Trainer Kit</div>
                        <div class="text-[11px] text-slate-500 truncate">Stok pabrik, alokasi sekolah, BAST, dan label QR unit</div>
                    </div>
                    <span class="text-[11px] font-semibold text-emerald-700 shrink-0">Buka</span>
                </a>
                <a href="{{ route('serial-debugger.index') }}" class="px-3.5 py-2.5 bg-white hover:bg-slate-50 transition-colors flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-xs font-semibold text-slate-900">Debugger Serial Modbus</div>
                        <div class="text-[11px] text-slate-500 truncate">Inspeksi register Modbus RS485 dan simulasi frame RTU</div>
                    </div>
                    <span class="text-[11px] font-semibold text-emerald-700 shrink-0">Buka</span>
                </a>
            </div>
        </div>
    </section>

    {{-- ZONA 2: STRUCTURED OPERATIONAL METRIC RAIL (3 KOLOM) --}}
    <section class="rounded-xl bg-white border border-slate-200 divide-y lg:divide-y-0 lg:divide-x divide-slate-200 grid grid-cols-1 lg:grid-cols-3" aria-label="Ringkasan Status Konfigurasi Platform">
        {{-- Blok 1: Branding Platform --}}
        <div class="p-5 flex flex-col justify-between gap-3">
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-600">Branding &amp; Identitas</span>
                    <button type="button" @click="suTab = 'branding'" class="text-xs font-semibold text-emerald-700 hover:underline cursor-pointer">Ubah</button>
                </div>
                <div class="text-lg font-bold text-slate-900">
                    {{ !empty($platformBranding['logo_light_path']) || !empty($platformBranding['logo_dark_path']) ? 'Logo Kustom Aktif' : 'Logo Bawaan Sistem' }}
                </div>
                <div class="text-xs text-slate-500">
                    Latar gelap: <strong class="text-slate-700">{{ !empty($platformBranding['logo_light_path']) ? 'Kustom' : 'Default' }}</strong>
                    · Latar terang: <strong class="text-slate-700">{{ !empty($platformBranding['logo_dark_path']) ? 'Kustom' : 'Default' }}</strong>
                </div>
            </div>
        </div>

        {{-- Blok 2: Standar Format Trainer Kit --}}
        <div class="p-5 flex flex-col justify-between gap-3">
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-600">Standar Format Trainer Kit</span>
                    <button type="button" @click="suTab = 'kit-format'" class="text-xs font-semibold text-emerald-700 hover:underline cursor-pointer">Atur</button>
                </div>
                <div class="text-lg font-bold text-slate-900 truncate">{{ $trainerKitConfig['model_name'] }}</div>
                <div class="text-xs text-slate-500 font-mono truncate">
                    {{ $trainerKitConfig['hardware_revision'] }} · Prefix: "{{ $trainerKitConfig['serial_prefix'] }}" ({{ $trainerKitConfig['serial_digits'] }} digit)
                </div>
            </div>
        </div>

        {{-- Blok 3: Audit Trail Platform Global --}}
        <div class="p-5 flex flex-col justify-between gap-3">
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-600">Audit Trail Platform Global</span>
                    <button type="button" @click="suTab = 'audit'" class="text-xs font-semibold text-emerald-700 hover:underline cursor-pointer">Lihat Log</button>
                </div>
                <div class="flex items-baseline gap-2">
                    <span class="font-tabular text-2xl font-bold text-slate-900">{{ $superuserStats['audit_total'] }}</span>
                    <span class="text-xs text-slate-500">total peristiwa tercatat</span>
                </div>
                <div class="text-xs text-slate-500 font-tabular">
                    {{ $superuserStats['audit_24h'] }} aktivitas dalam 24 jam terakhir
                </div>
            </div>
        </div>
    </section>

    {{-- ZONA 3: TAB OPERASIONAL SUPERUSER --}}
    <div class="flex items-center gap-2 border-b border-slate-200 pb-2 flex-wrap">
        <button
            type="button"
            @click="suTab = 'branding'"
            :class="suTab === 'branding' ? 'bg-[#0c3c26] text-white shadow-2xs' : 'bg-white text-slate-600 hover:bg-slate-50 border border-slate-200'"
            class="px-4 py-2 rounded-xl text-xs font-semibold transition-colors flex items-center gap-2 cursor-pointer"
        >
            <i data-lucide="palette" class="w-3.5 h-3.5"></i>
            <span>Branding &amp; Identitas</span>
        </button>
        <button
            type="button"
            @click="suTab = 'kit-format'"
            :class="suTab === 'kit-format' ? 'bg-[#0c3c26] text-white shadow-2xs' : 'bg-white text-slate-600 hover:bg-slate-50 border border-slate-200'"
            class="px-4 py-2 rounded-xl text-xs font-semibold transition-colors flex items-center gap-2 cursor-pointer"
        >
            <i data-lucide="cpu" class="w-3.5 h-3.5"></i>
            <span>Standar Format Trainer Kit</span>
        </button>
        <button
            type="button"
            @click="suTab = 'audit'"
            :class="suTab === 'audit' ? 'bg-[#0c3c26] text-white shadow-2xs' : 'bg-white text-slate-600 hover:bg-slate-50 border border-slate-200'"
            class="px-4 py-2 rounded-xl text-xs font-semibold transition-colors flex items-center gap-2 cursor-pointer"
        >
            <i data-lucide="history" class="w-3.5 h-3.5"></i>
            <span>Audit Trail Platform Global</span>
        </button>
    </div>

    {{-- Tab 1: Branding & Identitas Platform --}}
    <div x-show="suTab === 'branding'" x-cloak class="space-y-6">
        @include('pages.settings.partials._branding-form')
    </div>

    {{-- Tab 2: Standar Format Trainer Kit --}}
    <div x-show="suTab === 'kit-format'" x-cloak class="space-y-6">
        <div class="p-5 sm:p-6 rounded-xl bg-white border border-slate-200 shadow-2xs space-y-5">
            <div class="border-b border-slate-100 pb-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Standar Format &amp; Identitas Bawaan Trainer Kit</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Nilai bawaan yang dipakai otomatis saat Superuser mendaftarkan unit fisik baru di Inventori Trainer Kit.</p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 border border-slate-200 font-mono text-[11px] font-semibold self-start sm:self-auto">
                    Preview: {{ $suggestedSerialNumber }}
                </span>
            </div>

            <form method="POST" action="{{ route('settings.trainer-kit-config.update') }}" class="space-y-5">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    <div class="space-y-1.5">
                        <label for="su_model_name" class="font-semibold text-slate-700 block">
                            Nama Model Bawaan <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="su_model_name"
                            type="text"
                            name="model_name"
                            value="{{ old('model_name', $trainerKitConfig['model_name']) }}"
                            required
                            maxlength="120"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26]"
                        />
                        <p class="text-[11px] text-slate-400">Contoh: Bitanic Trainer Kit V2</p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="su_hardware_revision" class="font-semibold text-slate-700 block">
                            Revisi Hardware Bawaan <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="su_hardware_revision"
                            type="text"
                            name="hardware_revision"
                            value="{{ old('hardware_revision', $trainerKitConfig['hardware_revision']) }}"
                            required
                            maxlength="40"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-slate-900 font-mono focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26]"
                        />
                        <p class="text-[11px] text-slate-400">Contoh: rev2.0</p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="su_serial_prefix" class="font-semibold text-slate-700 block">
                            Prefix Nomor Seri <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="su_serial_prefix"
                            type="text"
                            name="serial_prefix"
                            value="{{ old('serial_prefix', $trainerKitConfig['serial_prefix']) }}"
                            required
                            maxlength="60"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-slate-900 font-mono focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26]"
                        />
                        <p class="text-[11px] text-slate-400">Awalan nomor seri sebelum angka urut otomatis.</p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="su_serial_digits" class="font-semibold text-slate-700 block">
                            Jumlah Digit Nomor Urut <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="su_serial_digits"
                            name="serial_digits"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-900 font-tabular focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26]"
                        >
                            @foreach([2, 3, 4, 5, 6] as $digitOpt)
                                <option value="{{ $digitOpt }}" @selected((int) old('serial_digits', $trainerKitConfig['serial_digits']) === $digitOpt)>
                                    {{ $digitOpt }} Digit (Contoh: {{ str_pad('1', $digitOpt, '0', STR_PAD_LEFT) }})
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-slate-400">Panjang angka nol di depan urutan serial.</p>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <button
                        type="submit"
                        name="reset_to_default"
                        value="1"
                        class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition-colors cursor-pointer"
                    >
                        Reset ke Standar Pabrik
                    </button>
                    <button
                        type="submit"
                        class="px-5 py-2.5 rounded-xl bg-[#0c3c26] hover:bg-[#092d1c] text-white text-xs font-semibold transition-colors shadow-2xs cursor-pointer"
                    >
                        Simpan Standar Format
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Tab 3: Audit Trail Platform Global --}}
    <div x-show="suTab === 'audit'" x-cloak class="space-y-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-4">
            <form method="GET" action="{{ route('settings.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <input type="hidden" name="tab" value="audit">
                <div class="relative flex-1">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input
                        type="text"
                        name="search"
                        value="{{ $auditSearch ?? '' }}"
                        placeholder="Cari nama aktor, jenis aksi, atau keterangan log..."
                        class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26]"
                    >
                </div>
                <div class="sm:w-48">
                    <select
                        name="role"
                        onchange="this.form.submit()"
                        class="w-full text-xs bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-700 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26]"
                    >
                        <option value="">Semua Peran Aktor</option>
                        <option value="superuser" @selected(($auditRole ?? '') === 'superuser')>Superuser</option>
                        <option value="admin_sekolah" @selected(($auditRole ?? '') === 'admin_sekolah')>Admin Sekolah</option>
                        <option value="admin" @selected(($auditRole ?? '') === 'admin')>Admin</option>
                        <option value="guru" @selected(($auditRole ?? '') === 'guru')>Guru</option>
                    </select>
                </div>
                <button
                    type="submit"
                    class="px-4 py-2 rounded-lg bg-[#0c3c26] hover:bg-[#092d1c] text-white text-xs font-semibold transition-colors cursor-pointer shrink-0"
                >
                    Filter Log
                </button>
            </form>

            <div class="overflow-x-auto border border-slate-200 rounded-lg">
                <table class="w-full text-left text-xs min-w-[700px]">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                        <tr>
                            <th class="py-2.5 px-3.5">Waktu (WIB)</th>
                            <th class="py-2.5 px-3">Aktor &amp; Peran</th>
                            <th class="py-2.5 px-3">Sekolah / Lingkup</th>
                            <th class="py-2.5 px-3">Aksi &amp; Rincian</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($auditLogs as $log)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-2.5 px-3.5 font-tabular text-slate-500 whitespace-nowrap">
                                    {{ $log->created_at?->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }}
                                </td>
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <div class="font-semibold text-slate-900">{{ $log->actor_name ?: ($log->user?->name ?? 'Sistem') }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono">{{ $log->actor_role ?: 'system' }}</div>
                                </td>
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    @if($log->school)
                                        <span class="text-slate-700 font-medium">{{ $log->school->name }}</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[11px] font-medium">Global Platform</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="font-mono text-[11px] font-semibold text-slate-800">{{ $log->action }}</div>
                                    @if($log->details)
                                        <div class="text-[11px] text-slate-500 mt-0.5 line-clamp-2">{{ $log->details }}</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-slate-500">
                                    Tidak ada catatan audit yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($auditLogs->hasPages())
                <div class="pt-2">
                    {{ $auditLogs->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
