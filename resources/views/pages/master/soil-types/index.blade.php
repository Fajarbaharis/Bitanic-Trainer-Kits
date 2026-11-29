@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    createModalOpen: false,
    editModalOpen: false,
    activeItem: {},
    formItem: {
        name: '',
        code: '',
        characteristics: '',
        description: '',
        target_scope: '{{ $tab === 'school' ? 'school' : 'national' }}',
        school_id: '{{ $schoolFilter ?? '' }}',
        ideal_ph_min: 6.0,
        ideal_ph_max: 7.0,
        ideal_ec_min: 1000,
        ideal_ec_max: 2200,
        ideal_moisture_min: 50,
        ideal_moisture_max: 70,
        recommended_crops: ''
    },
    resetForm(scope = '{{ $tab === 'school' ? 'school' : 'national' }}') {
        this.formItem = {
            name: '',
            code: '',
            characteristics: '',
            description: '',
            target_scope: scope,
            school_id: '{{ $schoolFilter ?? '' }}',
            ideal_ph_min: 6.0,
            ideal_ph_max: 7.0,
            ideal_ec_min: 1000,
            ideal_ec_max: 2200,
            ideal_moisture_min: 50,
            ideal_moisture_max: 70,
            recommended_crops: ''
        };
    }
}">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight font-sans">
                Master Data Jenis Tanah & Media Tanam
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Katalog acuan karakteristik media tanam & standar agronomi praktikum ATPH 4.0
            </p>
        </div>

        @can('create', \App\Models\SoilType::class)
            {{-- Tombol Tambah hanya tampil jika Superuser (di kedua tab) ATAU jika Admin/Guru saat berada di Tab Racikan Sekolah --}}
            @if(Auth::user()->isSuperuser() || $tab === 'school')
                <div class="flex items-center gap-2.5">
                    @if(Auth::user()->isSuperuser())
                        @if($tab === 'school')
                            <button
                                type="button"
                                @click="resetForm('school'); createModalOpen = true"
                                class="px-3.5 py-2 rounded-xl bg-indigo-700 hover:bg-indigo-800 text-white text-xs font-semibold shadow-xs transition-colors flex items-center gap-1.5 cursor-pointer"
                            >
                                <i data-lucide="plus" class="w-4 h-4"></i>
                                <span>Tambah Racikan Sekolah</span>
                            </button>
                        @else
                            <button
                                type="button"
                                @click="resetForm('national'); createModalOpen = true"
                                class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold shadow-xs transition-colors flex items-center gap-1.5 cursor-pointer"
                            >
                                <i data-lucide="plus" class="w-4 h-4"></i>
                                <span>Tambah Standar Nasional</span>
                            </button>
                        @endif
                    @else
                        <button
                            type="button"
                            @click="resetForm('school'); createModalOpen = true"
                            class="px-3.5 py-2 rounded-xl bg-indigo-700 hover:bg-indigo-800 text-white text-xs font-semibold shadow-xs transition-colors flex items-center gap-1.5 cursor-pointer"
                        >
                            <i data-lucide="plus" class="w-4 h-4"></i>
                            <span>Tambah Racikan Sekolah</span>
                        </button>
                    @endif
                </div>
            @endif
        @endcan
    </div>

    @if(! Auth::user()->isSuperuser())
        <!-- Segmented Navigation Tabs -->
        <div class="border-b border-slate-200">
            <nav class="flex space-x-2 -mb-px" aria-label="Tabs">
                <a
                    href="{{ route('master.soil-types.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'national'])) }}"
                    class="inline-flex items-center gap-2 py-3 px-4 border-b-2 text-xs font-semibold transition-colors {{ $tab === 'national' ? 'border-emerald-600 text-emerald-700 bg-emerald-50/50' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}"
                >
                    <i data-lucide="shield-check" class="w-4 h-4 {{ $tab === 'national' ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                    <span>Standar Nasional Bitanic</span>
                    <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-bold font-tabular {{ $tab === 'national' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                        {{ $nationalCount }}
                    </span>
                </a>

                <a
                    href="{{ route('master.soil-types.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'school'])) }}"
                    class="inline-flex items-center gap-2 py-3 px-4 border-b-2 text-xs font-semibold transition-colors {{ $tab === 'school' ? 'border-indigo-600 text-indigo-700 bg-indigo-50/50' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}"
                >
                    <i data-lucide="flask-conical" class="w-4 h-4 {{ $tab === 'school' ? 'text-indigo-600' : 'text-slate-400' }}"></i>
                    <span>Racikan Khusus Sekolah</span>
                    <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-bold font-tabular {{ $tab === 'school' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-100 text-slate-600' }}">
                        {{ $schoolCount }}
                    </span>
                </a>
            </nav>
        </div>
    @endif


    <!-- Filter & Search Toolbar -->
    <div class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col sm:flex-row items-center justify-between gap-3">
        <form
            method="GET"
            action="{{ route('master.soil-types.index') }}"
            data-turbo-frame="soil_types_table"
            data-turbo-action="replace"
            class="w-full sm:w-auto flex-1 flex flex-col sm:flex-row items-center gap-2"
        >
            <input type="hidden" name="tab" value="{{ $tab }}" />

            <div class="relative w-full sm:max-w-xs">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    @input.debounce.400ms="$el.form.requestSubmit()"
                    placeholder="Cari nama jenis tanah, kode, atau tekstur..."
                    class="w-full pl-9 pr-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500"
                />
            </div>

            <!-- Filter Sekolah Khusus Superuser di Tab Sekolah -->
            @if($tab === 'school' && Auth::user()->isSuperuser() && $schools->isNotEmpty())
                <div class="w-full sm:w-auto">
                    <select
                        name="school_id"
                        onchange="this.form.requestSubmit()"
                        class="w-full sm:w-auto px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-700 focus:bg-white focus:ring-1 focus:ring-indigo-500 font-medium cursor-pointer"
                    >
                        <option value="">Semua Sekolah (Nasional)</option>
                        @foreach($schools as $sch)
                            <option value="{{ $sch->id }}" {{ (string)$schoolFilter === (string)$sch->id ? 'selected' : '' }}>
                                {{ $sch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <button type="submit" class="w-full sm:w-auto px-3.5 py-2 text-xs font-semibold rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors cursor-pointer">
                Cari
            </button>
            @if(!empty($search) || !empty($schoolFilter))
                <a
                    href="{{ route('master.soil-types.index', ['tab' => $tab]) }}"
                    data-turbo-frame="soil_types_table"
                    data-turbo-action="replace"
                    class="w-full sm:w-auto text-center px-2.5 py-2 text-xs font-medium text-slate-500 hover:text-slate-800"
                >
                    Reset
                </a>
            @endif
        </form>

        <div class="text-xs text-slate-500 font-mono">
            Total: <span class="font-bold text-slate-800 font-tabular">{{ $tab === 'national' ? $nationalCount : $schoolCount }}</span> Jenis Tanah
        </div>
    </div>

    <!-- Table Card -->
    <turbo-frame id="soil_types_table" target="_top" class="block">
    <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-600 font-medium bg-slate-50/70">
                        <th class="py-3 px-4">Kode & Nama Jenis Tanah</th>
                        <th class="py-3 px-4">Karakteristik & Tekstur</th>
                        <th class="py-3 px-4">Rentang pH Ideal</th>
                        <th class="py-3 px-4">Rentang EC (µS/cm)</th>
                        <th class="py-3 px-4">Kelembapan Ideal (%)</th>
                        <th class="py-3 px-4">Rekomendasi Tanaman</th>
                        @if(Auth::user()->isSuperuser() || $tab === 'school')
                            <th class="py-3 px-4 text-right">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($soilTypes as $soil)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-900 text-sm">{{ $soil->name }}</div>
                                <div class="font-mono text-[11px] text-slate-400 mt-0.5">{{ $soil->code ?? '—' }}</div>
                                <div class="mt-1">
                                    @if($tab === 'national')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200/80">
                                            <i data-lucide="shield-check" class="w-3 h-3 text-emerald-600"></i> Standar Nasional
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-indigo-50 text-indigo-800 border border-indigo-200/80">
                                            <i data-lucide="building-2" class="w-3 h-3 text-indigo-600"></i> {{ $soil->school?->name ?? 'Racikan Sekolah' }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 max-w-xs leading-relaxed">
                                {{ $soil->characteristics ?? $soil->description ?? '—' }}
                            </td>
                            <td class="py-3.5 px-4 font-tabular font-medium text-slate-800">
                                {{ number_format($soil->ideal_ph_min, 1) }} – {{ number_format($soil->ideal_ph_max, 1) }}
                            </td>
                            <td class="py-3.5 px-4 font-tabular font-medium text-slate-800">
                                {{ number_format($soil->ideal_ec_min, 0) }} – {{ number_format($soil->ideal_ec_max, 0) }}
                            </td>
                            <td class="py-3.5 px-4 font-tabular font-medium text-slate-800">
                                {{ number_format($soil->ideal_moisture_min, 0) }}% – {{ number_format($soil->ideal_moisture_max, 0) }}%
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex flex-wrap gap-1 max-w-xs">
                                    @forelse($soil->recommended_crops ?? [] as $crop)
                                        <span class="px-2 py-0.5 rounded text-[10px] font-medium bg-emerald-50 text-emerald-800 border border-emerald-100">
                                            {{ $crop }}
                                        </span>
                                    @empty
                                        <span class="text-slate-400 italic text-[11px]">Umum</span>
                                    @endforelse
                                </div>
                            </td>
                            @if(Auth::user()->isSuperuser() || $tab === 'school')
                                <td class="py-3.5 px-4 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @can('update', $soil)
                                            <button
                                                type="button"
                                                @click="activeItem = {{ json_encode($soil) }}; activeItem.recommended_crops_str = ({{ json_encode($soil->recommended_crops ?? []) }}).join(', '); editModalOpen = true"
                                                class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-700 hover:bg-slate-100 transition-colors cursor-pointer"
                                                title="Ubah"
                                            >
                                                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                            </button>
                                        @endcan

                                        @can('delete', $soil)
                                            <button
                                                type="button"
                                                @click="$dispatch('open-confirm-modal', {
                                                    actionUrl: '{{ route('master.soil-types.destroy', $soil->id) }}',
                                                    method: 'DELETE',
                                                    theme: 'danger',
                                                    countdown: 5,
                                                    title: 'Hapus Master Jenis Tanah',
                                                    badge: 'Tindakan Kritis & Permanen',
                                                    itemName: '{{ $soil->name }} ({{ $soil->code }})',
                                                    itemDetails: 'Menghapus master referensi jenis tanah ini secara permanen. Tindakan ini tidak dapat dibatalkan.',
                                                    confirmText: 'Ya, Hapus Permanen Sekarang'
                                                })"
                                                class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                                title="Hapus"
                                                aria-label="Hapus {{ $soil->name }}"
                                            >
                                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                            </button>
                                        @endcan
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ (Auth::user()->isSuperuser() || $tab === 'school') ? 7 : 6 }}" class="py-12 px-4 text-center">

                                @if($tab === 'school')
                                    <div class="max-w-md mx-auto space-y-3">
                                        <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center mx-auto text-indigo-600">
                                            <i data-lucide="flask-conical" class="w-6 h-6"></i>
                                        </div>
                                        <h3 class="text-sm font-bold text-slate-800">Belum Ada Racikan Media Khusus Sekolah</h3>
                                        <p class="text-xs text-slate-500 leading-relaxed">
                                            Sekolah Anda dapat langsung menggunakan 11 Jenis Tanah Standar Nasional Bitanic untuk seluruh modul praktikum, atau membuat racikan formula media tanam sendiri di greenhouse.
                                        </p>
                                        @can('create', \App\Models\SoilType::class)
                                            <div class="pt-2">
                                                <button
                                                    type="button"
                                                    @click="resetForm('school'); createModalOpen = true"
                                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-indigo-700 hover:bg-indigo-800 text-white text-xs font-semibold shadow-2xs transition-colors cursor-pointer"
                                                >
                                                    <i data-lucide="plus" class="w-4 h-4"></i>
                                                    <span>Buat Racikan Media Sekolah</span>
                                                </button>
                                            </div>
                                        @endcan
                                    </div>
                                @else
                                    <div class="text-slate-400 text-xs py-4">
                                        Belum ada data jenis tanah standar nasional ditemukan.
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-table-pagination :paginator="$soilTypes" />
    </div>
    </turbo-frame>

    <!-- Modal Tambah Jenis Tanah / Racikan -->
    <div x-cloak x-show="createModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
        <div @click.away="createModalOpen = false" class="w-full max-w-lg bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">
                        <span x-text="formItem.target_scope === 'national' ? 'Tambah Standar Nasional Jenis Tanah' : 'Tambah Racikan Media Tanam Sekolah'"></span>
                    </h3>
                    <p class="text-[11px] text-slate-500">
                        <span x-text="formItem.target_scope === 'national' ? 'Data ini akan menjadi acuan baku nasional untuk seluruh sekolah.' : 'Data ini akan tersimpan khusus untuk laboratorium sekolah Anda.'"></span>
                    </p>
                </div>
                <button type="button" @click="createModalOpen = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
            </div>
            <form method="POST" action="{{ route('master.soil-types.store') }}" class="p-5 space-y-3.5 text-xs">
                @csrf
                <input type="hidden" name="target_scope" x-model="formItem.target_scope" />
                <input type="hidden" name="tab" value="{{ $tab }}" />

                @if(Auth::user()->isSuperuser())
                    <template x-if="formItem.target_scope === 'school'">
                        <div class="space-y-1 p-3 rounded-xl bg-indigo-50/70 border border-indigo-100">
                            <label class="font-semibold text-indigo-900">Pilih Sekolah Pemilik Racikan <span class="text-rose-500">*</span></label>
                            <select name="school_id" x-model="formItem.school_id" required class="w-full px-3 py-2 rounded-xl bg-white border border-indigo-200 text-slate-800 focus:ring-1 focus:ring-indigo-500">
                                <option value="">-- Pilih Sekolah --</option>
                                @foreach($schools as $sch)
                                    <option value="{{ $sch->id }}">{{ $sch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </template>
                @endif

                <div class="grid grid-cols-2 gap-3">
                    <div class="col-span-2 space-y-1">
                        <label class="font-semibold text-slate-700">Nama Jenis Tanah / Formula Media <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" x-model="formItem.name" required placeholder="Contoh: Substrat Kompos Daun Gamal + Arang Sekam" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500" />
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-slate-700">Kode Acuan</label>
                        <input type="text" name="code" x-model="formItem.code" placeholder="SOIL-KUS-01" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500 font-mono" />
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-slate-700">Rekomendasi Tanaman</label>
                        <input type="text" name="recommended_crops" x-model="formItem.recommended_crops" placeholder="Cabai, Tomat, Melon" list="availableCropsList" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500" />
                        <datalist id="availableCropsList">
                            @foreach($availableCrops as $cropName)
                                <option value="{{ $cropName }}">
                            @endforeach
                        </datalist>
                        <p class="text-[10px] text-slate-400 mt-0.5">Pisahkan dengan koma</p>
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="font-semibold text-slate-700">Karakteristik & Tekstur</label>
                    <textarea name="characteristics" x-model="formItem.characteristics" rows="2" placeholder="Porositas, permeabilitas, drainase air, aerasi perakaran..." class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500"></textarea>
                </div>

                <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-100">
                    <div class="space-y-1">
                        <label class="font-semibold text-slate-700">pH Min - Max</label>
                        <div class="flex items-center gap-1">
                            <input type="number" step="0.1" name="ideal_ph_min" x-model="formItem.ideal_ph_min" required class="w-full px-2 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular" />
                            <span>-</span>
                            <input type="number" step="0.1" name="ideal_ph_max" x-model="formItem.ideal_ph_max" required class="w-full px-2 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular" />
                        </div>
                        <p class="text-[10px] text-slate-400">Umum: 6.0 – 7.2</p>
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-slate-700">EC Min - Max (µS)</label>
                        <div class="flex items-center gap-1">
                            <input type="number" step="50" name="ideal_ec_min" x-model="formItem.ideal_ec_min" required class="w-full px-2 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular" />
                            <span>-</span>
                            <input type="number" step="50" name="ideal_ec_max" x-model="formItem.ideal_ec_max" required class="w-full px-2 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular" />
                        </div>
                        <p class="text-[10px] text-slate-400">1000 – 2200 µS</p>
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-slate-700">Kelembapan (%)</label>
                        <div class="flex items-center gap-1">
                            <input type="number" step="1" name="ideal_moisture_min" x-model="formItem.ideal_moisture_min" required class="w-full px-2 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular" />
                            <span>-</span>
                            <input type="number" step="1" name="ideal_moisture_max" x-model="formItem.ideal_moisture_max" required class="w-full px-2 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular" />
                        </div>
                        <p class="text-[10px] text-slate-400">50 – 70%</p>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="createModalOpen = false" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold cursor-pointer">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Ubah Jenis Tanah -->
    <div x-cloak x-show="editModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
        <div @click.away="editModalOpen = false" class="w-full max-w-lg bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">Ubah Master Jenis Tanah</h3>
                <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
            </div>
            <form method="POST" :action="'/master/soil-types/' + activeItem.id" class="p-5 space-y-3.5 text-xs">
                @csrf
                @method('PUT')
                <input type="hidden" name="tab" value="{{ $tab }}" />

                <div class="grid grid-cols-2 gap-3">
                    <div class="col-span-2 space-y-1">
                        <label class="font-semibold text-slate-700">Nama Jenis Tanah <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" x-model="activeItem.name" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500" />
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-slate-700">Kode Acuan</label>
                        <input type="text" name="code" x-model="activeItem.code" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500 font-mono" />
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-slate-700">Rekomendasi Tanaman (Koma)</label>
                        <input type="text" name="recommended_crops" x-model="activeItem.recommended_crops_str" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500" />
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="font-semibold text-slate-700">Karakteristik & Tekstur</label>
                    <textarea name="characteristics" x-model="activeItem.characteristics" rows="2" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500"></textarea>
                </div>

                <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-100">
                    <div class="space-y-1">
                        <label class="font-semibold text-slate-700">pH Min - Max</label>
                        <div class="flex items-center gap-1">
                            <input type="number" step="0.1" name="ideal_ph_min" x-model="activeItem.ideal_ph_min" required class="w-full px-2 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular" />
                            <span>-</span>
                            <input type="number" step="0.1" name="ideal_ph_max" x-model="activeItem.ideal_ph_max" required class="w-full px-2 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular" />
                        </div>
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-slate-700">EC Min - Max (µS)</label>
                        <div class="flex items-center gap-1">
                            <input type="number" step="50" name="ideal_ec_min" x-model="activeItem.ideal_ec_min" required class="w-full px-2 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular" />
                            <span>-</span>
                            <input type="number" step="50" name="ideal_ec_max" x-model="activeItem.ideal_ec_max" required class="w-full px-2 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular" />
                        </div>
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-slate-700">Kelembapan Min - Max (%)</label>
                        <div class="flex items-center gap-1">
                            <input type="number" step="1" name="ideal_moisture_min" x-model="activeItem.ideal_moisture_min" required class="w-full px-2 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular" />
                            <span>-</span>
                            <input type="number" step="1" name="ideal_moisture_max" x-model="activeItem.ideal_moisture_max" required class="w-full px-2 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular" />
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="editModalOpen = false" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
