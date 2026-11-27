@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb & Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 font-medium mb-1">
                <span>Data Master</span>
                <span>/</span>
                <span class="text-slate-800 font-semibold">Sekolah Mitra</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                Direktori Sekolah Mitra
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Pengelolaan direktori institusi pendidikan vokasi dan tenant sekolah mitra Bitanic.
            </p>
        </div>

        <!-- Add School Button -->
        <div class="flex items-center gap-2 shrink-0">
            <a
                href="{{ route('master.schools.create') }}"
                class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold rounded-xl bg-[#0c3c26] text-white hover:bg-[#092d1c] shadow-xs shadow-[#0c3c26]/20 transition-colors"
            >
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Tambah Sekolah</span>
            </a>
        </div>
    </div>

    <!-- Summary KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Total Sekolah Mitra -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-4.5 shadow-xs">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-medium text-slate-500">Total Sekolah Mitra</span>
                    <span class="w-8 h-8 rounded-xl bg-emerald-50 text-[#0c3c26] flex items-center justify-center">
                        <i data-lucide="graduation-cap" class="w-4 h-4"></i>
                    </span>
                </div>
                <div class="flex items-baseline gap-2">
                    <span class="text-2xl sm:text-3xl font-bold text-slate-900 font-tabular">{{ $summary['total_schools'] }}</span>
                    <span class="text-xs text-slate-500 font-medium">Institusi Mitra</span>
                </div>
                <p class="text-[11px] text-slate-400 mt-2 flex items-center gap-1">
                    <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-600"></i>
                    <span>{{ $summary['npsn_verified'] }} NPSN Terdata</span>
                </p>
            </div>

            <!-- Sekolah Aktif -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-4.5 shadow-xs">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-medium text-slate-500">Status Sekolah</span>
                    <span class="w-8 h-8 rounded-xl bg-leaf-100 text-[#0c3c26] flex items-center justify-center">
                        <i data-lucide="shield-check" class="w-4 h-4"></i>
                    </span>
                </div>
                <div class="flex items-baseline gap-2">
                    <span class="text-2xl sm:text-3xl font-bold text-emerald-700 font-tabular">{{ $summary['active_schools'] }}</span>
                    <span class="text-xs text-slate-500 font-medium">Sekolah Aktif</span>
                </div>
                <div class="flex items-center gap-2 text-[11px] text-slate-400 mt-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    <span>{{ $summary['inactive_schools'] }} Nonaktif (Arsip)</span>
                </div>
            </div>

            <!-- Total Pengguna Terdaftar -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-4.5 shadow-xs">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-medium text-slate-500">Pengguna Terdaftar</span>
                    <span class="w-8 h-8 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center">
                        <i data-lucide="users" class="w-4 h-4"></i>
                    </span>
                </div>
                <div class="flex items-baseline gap-2">
                    <span class="text-2xl sm:text-3xl font-bold text-slate-900 font-tabular">{{ $summary['total_users'] }}</span>
                    <span class="text-xs text-slate-500 font-medium">Akun Terhubung</span>
                </div>
                <p class="text-[11px] text-slate-400 mt-2 flex items-center gap-1">
                    <i data-lucide="user-check" class="w-3.5 h-3.5 text-blue-600"></i>
                    <span>Guru, Siswa, &amp; Admin</span>
                </p>
            </div>

            <!-- Total Perangkat IoT Aktif -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-4.5 shadow-xs">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-medium text-slate-500">Perangkat IoT</span>
                    <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-700 flex items-center justify-center">
                        <i data-lucide="cpu" class="w-4 h-4"></i>
                    </span>
                </div>
                <div class="flex items-baseline gap-2">
                    <span class="text-2xl sm:text-3xl font-bold text-slate-900 font-tabular">{{ $summary['total_devices'] }}</span>
                    <span class="text-xs text-slate-500 font-medium">Unit Terpasang</span>
                </div>
                <p class="text-[11px] text-slate-400 mt-2 flex items-center gap-1">
                    <i data-lucide="radio" class="w-3.5 h-3.5 text-indigo-600"></i>
                    <span>Trainer Kit &amp; Node</span>
                </p>
            </div>
        </div>

        <!-- Filter and Search Toolbar -->
        <div
            class="bg-white border border-slate-200 rounded-2xl p-3.5 shadow-xs"
            x-data="{
                search: '{{ addslashes($search ?? '') }}',
                status: '{{ addslashes($status ?? '') }}',
                province: '{{ addslashes($provinceCode ?? '') }}',
                regency: '{{ addslashes($regencyCode ?? '') }}',
                regencies: @js($regencies->map(fn($r) => ['code' => $r->code, 'name' => $r->name])),
                loadingRegencies: false,
                isTableLoading: false,
                init() {
                    const form = document.getElementById('schools-filter-form');
                    if (form) {
                        form.addEventListener('turbo:submit-start', () => { this.isTableLoading = true; });
                        form.addEventListener('turbo:submit-end', () => { this.isTableLoading = false; });
                    }
                    const frame = document.getElementById('schools_table');
                    if (frame) {
                        frame.addEventListener('turbo:frame-load', () => {
                            this.isTableLoading = false;
                            if (window.createIcons && window.lucideIcons) {
                                window.createIcons({ icons: window.lucideIcons });
                            }
                        });
                        frame.addEventListener('turbo:fetch-error', () => { this.isTableLoading = false; });
                    }
                },
                onProvinceChange() {
                    // 1. Reset nilai kabupaten yang dipilih saat provinsi berganti
                    this.regency = '';

                    // 2. Langsung trigger submit filter tabel secara instan (tidak perlu menunggu API kabupaten selesai)
                    this.$nextTick(() => {
                        const form = document.getElementById('schools-filter-form');
                        if (form) form.requestSubmit();
                    });

                    // 3. Jika kembali ke Semua Provinsi, kosongkan opsi kabupaten
                    if (!this.province) {
                        this.regencies = [];
                        return;
                    }

                    // 4. Muat opsi kabupaten di background secara paralel
                    this.loadingRegencies = true;
                    fetch(`/api/regions/regencies?province_code=${this.province}`)
                        .then(res => res.json())
                        .then(json => {
                            if (json.success && Array.isArray(json.data)) {
                                this.regencies = json.data;
                            } else {
                                this.regencies = [];
                            }
                        })
                        .catch(e => {
                            console.error('Gagal mengambil data kabupaten:', e);
                            this.regencies = [];
                        })
                        .finally(() => {
                            this.loadingRegencies = false;
                        });
                }
            }"
        >
            <form
                id="schools-filter-form"
                method="GET"
                action="{{ route('master.schools.index') }}"
                data-turbo-frame="schools_table"
                data-turbo-action="replace"
                class="flex flex-col sm:flex-row gap-3"
            >
                <div class="relative flex-1">
                    <template x-if="!isTableLoading">
                        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    </template>
                    <template x-if="isTableLoading">
                        <svg class="w-4 h-4 text-emerald-600 animate-spin absolute left-3 top-1/2 -translate-y-1/2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </template>
                    <input
                        type="text"
                        name="search"
                        x-model="search"
                        @input.debounce.450ms="$el.form.requestSubmit()"
                        value="{{ $search }}"
                        placeholder="Cari nama sekolah, NPSN, slug, wilayah, kota, alamat..."
                        class="w-full pl-9 pr-8 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26]"
                    >
                    <button
                        type="button"
                        x-show="search && search.length > 0"
                        x-cloak
                        @click="search = ''; $nextTick(() => { $el.form.requestSubmit(); })"
                        class="absolute right-3 top-1/2 -translate-y-1/2 p-0.5 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-200 transition-colors cursor-pointer"
                        title="Bersihkan pencarian"
                    >
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </button>
                </div>

                <div class="sm:w-40">
                    <select
                        name="status"
                        x-model="status"
                        class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-700 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26] cursor-pointer"
                        onchange="this.form.requestSubmit()"
                    >
                        <option value="">Semua Status</option>
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif (Arsip)</option>
                    </select>
                </div>

                <div class="sm:w-48">
                    <select
                        name="province_code"
                        x-model="province"
                        @change="onProvinceChange()"
                        class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-700 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26] cursor-pointer"
                    >
                        <option value="">Semua Provinsi</option>
                        @foreach($provinces as $prov)
                            <option value="{{ $prov->code }}">
                                {{ $prov->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:w-48">
                    <select
                        name="regency_code"
                        x-model="regency"
                        :disabled="!province || loadingRegencies"
                        class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-700 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26] disabled:opacity-60 disabled:cursor-not-allowed disabled:bg-slate-100/70 cursor-pointer"
                        onchange="this.form.requestSubmit()"
                    >
                        <option value="" x-text="!province ? 'Kab/Kota' : (loadingRegencies ? 'Memuat Kab/Kota...' : 'Semua Kab / Kota')"></option>
                        <template x-for="item in regencies" :key="item.code">
                            <option :value="item.code" x-text="item.name" :selected="item.code === regency"></option>
                        </template>
                    </select>
                </div>
            </form>
        </div>

        <!-- Schools Directory Table -->
        <turbo-frame id="schools_table" target="_top" class="block">
        <div class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden relative">
            <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <th class="py-2.5 px-4">Sekolah / NPSN</th>
                        <th class="py-2.5 px-4">Wilayah Administratif</th>
                        <th class="py-2.5 px-4 text-center">Pengguna</th>
                        <th class="py-2.5 px-4 text-center">Trainer Kit</th>
                        <th class="py-2.5 px-4 text-center">Status</th>
                        <th class="py-2.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($schools as $school)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4">
                                <a href="{{ route('master.schools.show', $school) }}" data-turbo-prefetch="false" class="block group" title="Buka Workspace Hub {{ $school->name }}">
                                    <div class="flex items-center gap-1.5 font-semibold text-slate-900 group-hover:text-emerald-700 transition-colors">
                                        <span>{{ $school->name }}</span>
                                        <i data-lucide="arrow-up-right" class="w-3.5 h-3.5 opacity-0 -translate-x-1 group-hover:opacity-100 group-hover:translate-x-0 transition-all text-emerald-600 shrink-0"></i>
                                    </div>
                                    <div class="text-[11px] text-slate-400 font-mono mt-0.5">
                                        NPSN: {{ $school->npsn ?: '—' }}
                                    </div>
                                </a>
                            </td>

                            <td class="py-3 px-4 text-slate-700">
                                <div class="font-medium text-slate-900">
                                    {{ $school->regencyRelation?->name ?? ($school->city ?: '—') }}
                                </div>
                                <div class="text-[11px] text-slate-500">
                                    {{ $school->provinceRelation?->name ?? ($school->province ?: '—') }}
                                    @if($school->districtRelation)
                                        <span class="text-slate-400">&bull; Kec. {{ $school->districtRelation->name }}</span>
                                    @endif
                                </div>
                                @if($school->latitude !== null && $school->longitude !== null)
                                    <div class="mt-0.5 flex items-center gap-1 text-[11px] text-slate-400 font-tabular">
                                        <i data-lucide="map-pin" class="w-3 h-3 text-slate-400 shrink-0"></i>
                                        <span>{{ number_format($school->latitude, 4) }}, {{ number_format($school->longitude, 4) }}</span>
                                    </div>
                                @endif
                            </td>

                            <td class="py-3 px-4 text-center font-tabular font-medium text-slate-800">
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">
                                    {{ $school->users_count }}
                                </span>
                            </td>

                            <td class="py-3 px-4 text-center font-tabular font-medium text-slate-800">
                                @php
                                    $activeKits = $school->devices_count > 0 ? $school->devices_count : ($school->handed_over_kits_count ?? 0);
                                    $pendingKits = $school->pending_kits_count ?? max(0, ($school->trainer_kit_inventories_count ?? 0) - $activeKits);
                                @endphp
                                @if($activeKits > 0)
                                    <div class="inline-flex flex-col items-center gap-0.5">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/80 font-bold" title="{{ $activeKits }} unit boks Trainer Kit aktif / serah terima fisik (BAST)">
                                            <i data-lucide="cpu" class="w-3 h-3 text-emerald-600"></i>
                                            <span>{{ $activeKits }} Kit</span>
                                        </span>
                                        @if($pendingKits > 0)
                                            <span class="text-[10px] text-slate-500 font-normal" title="{{ $pendingKits }} unit telah dialokasikan namun belum serah terima fisik (BAST)">
                                                +{{ $pendingKits }} menunggu BAST
                                            </span>
                                        @endif
                                    </div>
                                @elseif($pendingKits > 0)
                                    <div class="inline-flex flex-col items-center gap-0.5">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-xs font-normal" title="{{ $pendingKits }} unit terjual tapi belum serah terima fisik (BAST)">
                                            <span>{{ $pendingKits }} Menunggu BAST</span>
                                        </span>
                                    </div>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-400">
                                        0 Kit
                                    </span>
                                @endif
                            </td>

                            <td class="py-3 px-4 text-center">
                                @if($school->status === 'active')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        Nonaktif
                                    </span>
                                @endif
                            </td>

                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <a
                                        href="{{ route('master.schools.show', $school) }}"
                                        data-turbo-prefetch="false"
                                        class="p-1.5 rounded-lg text-emerald-700 hover:text-emerald-900 hover:bg-emerald-50 transition-colors"
                                        title="Buka Workspace Hub"
                                    >
                                        <i data-lucide="external-link" class="w-4 h-4"></i>
                                    </a>

                                    <a
                                        href="{{ route('master.schools.edit', $school) }}"
                                        data-turbo-prefetch="false"
                                        class="p-1.5 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition-colors"
                                        title="Edit Data"
                                    >
                                        <i data-lucide="edit" class="w-4 h-4"></i>
                                    </a>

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
                                            itemDetails: 'Mengubah status sekolah menjadi {{ $school->status === 'active' ? 'Nonaktif (akses layanan sekolah ditangguhkan)' : 'Aktif (seluruh layanan dapat digunakan)' }}.',
                                            confirmText: 'Ya, {{ $school->status === 'active' ? 'Nonaktifkan Sekolah' : 'Aktifkan Sekolah' }}'
                                        })"
                                        class="p-1.5 rounded-lg transition-colors cursor-pointer {{ $school->status === 'active' ? 'text-amber-600 hover:bg-amber-50' : 'text-emerald-600 hover:bg-emerald-50' }}"
                                        title="{{ $school->status === 'active' ? 'Nonaktifkan Sekolah' : 'Aktifkan Sekolah' }}"
                                    >
                                        <i data-lucide="{{ $school->status === 'active' ? 'power-off' : 'power' }}" class="w-4 h-4"></i>
                                    </button>

                                    @if($school->users_count === 0 && $school->devices_count === 0 && $school->schedules_count === 0 && $school->audit_logs_count === 0)
                                        <button
                                            type="button"
                                            @click="$dispatch('open-confirm-modal', {
                                                actionUrl: '{{ route('master.schools.destroy', $school) }}',
                                                method: 'DELETE',
                                                theme: 'danger',
                                                countdown: 5,
                                                title: 'Hapus Sekolah Mitra',
                                                badge: 'Tindakan Kritis & Permanen',
                                                itemName: '{{ $school->name }} ({{ $school->npsn ?: 'Tanpa NPSN' }})',
                                                itemDetails: 'Menghapus data sekolah mitra ini secara permanen dari basis data Bitanic. Tindakan ini tidak dapat dibatalkan.',
                                                confirmText: 'Ya, Hapus Permanen Sekarang'
                                            })"
                                            class="p-1.5 rounded-lg text-rose-500 hover:text-rose-700 hover:bg-rose-50 transition-colors cursor-pointer"
                                            title="Hapus Sekolah"
                                            aria-label="Hapus {{ $school->name }}"
                                        >
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-500">
                                <div class="flex flex-col items-center justify-center">
                                    <i data-lucide="building" class="w-9 h-9 text-slate-300 mb-2"></i>
                                    <p class="text-sm font-medium text-slate-700">Tidak ada sekolah yang ditemukan</p>
                                    <p class="text-xs text-slate-400 mt-0.5">Ubah kata kunci pencarian atau tambah sekolah baru.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-table-pagination :paginator="$schools" />
    </div>
    </turbo-frame>
</div>
@endsection

