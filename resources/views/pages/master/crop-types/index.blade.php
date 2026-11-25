@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    createModalOpen: false,
    editModalOpen: false,
    activeItem: {},
    formItem: {
        name: '',
        scientific_name: '',
        category: 'Sayuran Buah',
        growing_days: '',
        description: '',
        optimal_ph_min: 6.0,
        optimal_ph_max: 6.8,
        optimal_ec_min: 1500,
        optimal_ec_max: 2500,
        optimal_temp_min: 22,
        optimal_temp_max: 30,
        optimal_moisture_min: 60,
        optimal_moisture_max: 80,
        optimal_n_min: 100,
        optimal_n_max: 180,
        optimal_p_min: 40,
        optimal_p_max: 80,
        optimal_k_min: 120,
        optimal_k_max: 220
    },
    resetForm() {
        this.formItem = {
            name: '',
            scientific_name: '',
            category: 'Sayuran Buah',
            growing_days: '',
            description: '',
            optimal_ph_min: 6.0,
            optimal_ph_max: 6.8,
            optimal_ec_min: 1500,
            optimal_ec_max: 2500,
            optimal_temp_min: 22,
            optimal_temp_max: 30,
            optimal_moisture_min: 60,
            optimal_moisture_max: 80,
            optimal_n_min: 100,
            optimal_n_max: 180,
            optimal_p_min: 40,
            optimal_p_max: 80,
            optimal_k_min: 120,
            optimal_k_max: 220
        };
    },
    cloneCrop(crop) {
        this.formItem = {
            name: crop.name + ' (Kustom)',
            scientific_name: crop.scientific_name || '',
            category: crop.category || 'Sayuran Buah',
            growing_days: crop.growing_days || '',
            description: crop.description ? ('Salinan dari ' + crop.name + '. ' + crop.description) : ('Varietas lokal adaptasi dari ' + crop.name),
            optimal_ph_min: crop.optimal_ph_min,
            optimal_ph_max: crop.optimal_ph_max,
            optimal_ec_min: crop.optimal_ec_min,
            optimal_ec_max: crop.optimal_ec_max,
            optimal_temp_min: crop.optimal_temp_min,
            optimal_temp_max: crop.optimal_temp_max,
            optimal_moisture_min: crop.optimal_moisture_min,
            optimal_moisture_max: crop.optimal_moisture_max,
            optimal_n_min: crop.optimal_n_min || 100,
            optimal_n_max: crop.optimal_n_max || 180,
            optimal_p_min: crop.optimal_p_min || 40,
            optimal_p_max: crop.optimal_p_max || 80,
            optimal_k_min: crop.optimal_k_min || 120,
            optimal_k_max: crop.optimal_k_max || 220
        };
        this.createModalOpen = true;
    }
}">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight font-sans">
                    Master Data Jenis Tanaman
                </h1>
                @if(Auth::user()->isSuperuser())
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                        <i data-lucide="shield-check" class="w-3.5 h-3.5"></i> Standar Nasional
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-100 text-indigo-800 border border-indigo-200">
                        <i data-lucide="building-2" class="w-3.5 h-3.5"></i> {{ Auth::user()->school?->name ?? 'Tenant Sekolah' }}
                    </span>
                @endif
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Katalog komoditas hortikultura & standar baku parameter nutrisi praktikum ATPH 4.0
            </p>
        </div>

        @can('create', \App\Models\CropType::class)
            <div class="flex items-center gap-2.5">
                <button
                    type="button"
                    @click="resetForm(); createModalOpen = true"
                    class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold shadow-2xs transition-colors flex items-center gap-1.5 cursor-pointer"
                >
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>{{ Auth::user()->isSuperuser() ? 'Tambah Standar Nasional' : 'Tambah Varietas Sekolah' }}</span>
                </button>
            </div>
        @endcan
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col md:flex-row items-center justify-between gap-3">
        <form method="GET" action="{{ route('master.crop-types.index') }}" class="w-full md:w-auto flex-1 flex flex-col sm:flex-row items-center gap-2">
            <div class="relative w-full sm:max-w-xs">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari komoditas, nama latin..."
                    class="w-full pl-9 pr-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500"
                />
            </div>

            <!-- Filter Sumber / Origin -->
            <div class="w-full sm:w-auto">
                <select
                    name="origin"
                    onchange="this.form.submit()"
                    class="w-full sm:w-auto px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-700 focus:bg-white focus:ring-1 focus:ring-emerald-500 font-medium"
                >
                    <option value="all" {{ ($selectedOrigin ?? 'all') === 'all' ? 'selected' : '' }}>Semua Sumber</option>
                    <option value="global" {{ ($selectedOrigin ?? '') === 'global' ? 'selected' : '' }}>Standar Nasional (Bitanic)</option>
                    <option value="school" {{ ($selectedOrigin ?? '') === 'school' ? 'selected' : '' }}>Kustom Sekolah</option>
                </select>
            </div>

            <!-- Filter Kategori -->
            <div class="w-full sm:w-auto">
                <select
                    name="category"
                    onchange="this.form.submit()"
                    class="w-full sm:w-auto px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-700 focus:bg-white focus:ring-1 focus:ring-emerald-500"
                >
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ $selectedCategory === $cat ? 'selected' : '' }}>
                            {{ $cat }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="w-full sm:w-auto px-3 py-2 text-xs font-semibold rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors">
                Filter
            </button>
            @if(!empty($search) || !empty($selectedCategory) || ($selectedOrigin ?? 'all') !== 'all')
                <a href="{{ route('master.crop-types.index') }}" class="w-full sm:w-auto text-center px-2.5 py-2 text-xs font-medium text-slate-500 hover:text-slate-800">
                    Reset
                </a>
            @endif
        </form>

        <div class="text-xs text-slate-500 font-mono">
            Total: <span class="font-bold text-slate-800 font-tabular">{{ $totalCount }}</span> Komoditas
        </div>
    </div>

    <!-- Table Card -->
    <turbo-frame id="crop_types_table" target="_top" class="block">
    <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-600 font-medium bg-slate-50/70">
                        <th class="py-3 px-4">Nama & Sumber</th>
                        <th class="py-3 px-4">Kategori & Umur</th>
                        <th class="py-3 px-4">pH Ideal</th>
                        <th class="py-3 px-4">EC (µS/cm)</th>
                        <th class="py-3 px-4">Suhu (°C)</th>
                        <th class="py-3 px-4">Kelembapan (%)</th>
                        <th class="py-3 px-4">NPK Target (mg/kg)</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($cropTypes as $crop)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-900 text-sm">{{ $crop->name }}</div>
                                <div class="italic text-[11px] text-slate-400 mt-0.5">{{ $crop->scientific_name ?? '—' }}</div>
                                <div class="mt-1">
                                    @if($crop->is_global || empty($crop->school_id))
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200/80">
                                            <i data-lucide="shield-check" class="w-3 h-3 text-emerald-600"></i> Standar Nasional
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-indigo-50 text-indigo-800 border border-indigo-200/80">
                                            <i data-lucide="building-2" class="w-3 h-3 text-indigo-600"></i> {{ $crop->school?->name ?? 'Kustom Sekolah' }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="inline-block px-2 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-800 border border-slate-200">
                                    {{ $crop->category }}
                                </span>
                                @if($crop->growing_days)
                                    <div class="text-[11px] text-slate-500 mt-1 font-tabular">
                                        {{ $crop->growing_days }} HST
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 font-tabular font-medium text-slate-800">
                                {{ number_format($crop->optimal_ph_min, 1) }} – {{ number_format($crop->optimal_ph_max, 1) }}
                            </td>
                            <td class="py-3.5 px-4 font-tabular font-medium text-slate-800">
                                {{ number_format($crop->optimal_ec_min, 0) }} – {{ number_format($crop->optimal_ec_max, 0) }}
                            </td>
                            <td class="py-3.5 px-4 font-tabular font-medium text-slate-800">
                                {{ number_format($crop->optimal_temp_min, 0) }}° – {{ number_format($crop->optimal_temp_max, 0) }}°
                            </td>
                            <td class="py-3.5 px-4 font-tabular font-medium text-slate-800">
                                {{ number_format($crop->optimal_moisture_min, 0) }}% – {{ number_format($crop->optimal_moisture_max, 0) }}%
                            </td>
                            <td class="py-3.5 px-4 font-tabular text-[11px] text-slate-600">
                                <span title="Nitrogen">N: {{ number_format($crop->optimal_n_min, 0) }}-{{ number_format($crop->optimal_n_max, 0) }}</span> |
                                <span title="Fosfor">P: {{ number_format($crop->optimal_p_min, 0) }}-{{ number_format($crop->optimal_p_max, 0) }}</span> |
                                <span title="Kalium">K: {{ number_format($crop->optimal_k_min, 0) }}-{{ number_format($crop->optimal_k_max, 0) }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    @can('update', $crop)
                                        <button
                                            type="button"
                                            @click="activeItem = {{ json_encode($crop) }}; editModalOpen = true"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-700 hover:bg-slate-100 transition-colors"
                                            title="Ubah"
                                        >
                                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                        </button>
                                    @else
                                        @can('create', \App\Models\CropType::class)
                                            {{-- Tombol Salin ke Sekolah (Fork/Clone Template) untuk Guru/Admin Sekolah --}}
                                            @if(!Auth::user()->isSuperuser() && ($crop->is_global || empty($crop->school_id)))
                                                <button
                                                    type="button"
                                                    @click="cloneCrop({{ json_encode($crop) }})"
                                                    class="px-2 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-semibold transition-colors flex items-center gap-1"
                                                    title="Salin acuan ini menjadi varietas kustom sekolah Anda"
                                                >
                                                    <i data-lucide="copy" class="w-3 h-3"></i>
                                                    <span>Salin ke Sekolah</span>
                                                </button>
                                            @endif
                                        @endcan
                                    @endcan

                                    @can('delete', $crop)
                                        <form
                                            method="POST"
                                            action="{{ route('master.crop-types.destroy', $crop->id) }}"
                                            onsubmit="return confirm('Hapus master komoditas tanaman ini?')"
                                            class="inline"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                                title="Hapus"
                                            >
                                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </form>
                                    @else
                                        @if($crop->is_global || empty($crop->school_id))
                                            <span title="Acuan nasional dilindungi" class="p-1.5 text-slate-300 cursor-not-allowed">
                                                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                                            </span>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400">
                                Belum ada data jenis tanaman ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-table-pagination :paginator="$cropTypes" />
    </div>
    </turbo-frame>

    <!-- Modal Tambah Jenis Tanaman -->
    <div x-cloak x-show="createModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
        <div @click.away="createModalOpen = false" class="w-full max-w-xl bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden max-h-[90vh] flex flex-col">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">
                        {{ Auth::user()->isSuperuser() ? 'Tambah Standar Nasional Tanaman' : 'Tambah Varietas Tanaman Sekolah' }}
                    </h3>
                    <p class="text-[11px] text-slate-500">
                        {{ Auth::user()->isSuperuser() ? 'Data ini akan menjadi acuan global untuk semua sekolah.' : 'Data ini akan tersimpan khusus untuk laboratorium sekolah Anda.' }}
                    </p>
                </div>
                <button type="button" @click="createModalOpen = false" class="text-slate-400 hover:text-slate-600">✕</button>
            </div>
            <form method="POST" action="{{ route('master.crop-types.store') }}" class="p-5 space-y-3.5 text-xs overflow-y-auto">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div class="col-span-2 sm:col-span-1 space-y-1">
                        <label class="font-semibold text-slate-700">Nama Tanaman / Varietas <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" x-model="formItem.name" required placeholder="Contoh: Tomat Cherry Servo" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500" />
                    </div>
                    <div class="col-span-2 sm:col-span-1 space-y-1">
                        <label class="font-semibold text-slate-700">Nama Latin/Ilmiah</label>
                        <input type="text" name="scientific_name" x-model="formItem.scientific_name" placeholder="Solanum lycopersicum" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500 italic" />
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-slate-700">Kategori <span class="text-rose-500">*</span></label>
                        <input type="text" name="category" x-model="formItem.category" required placeholder="Sayuran Buah" list="cropCategoriesList" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500" />
                        <datalist id="cropCategoriesList">
                            <option value="Sayuran Buah">
                            <option value="Sayuran Daun">
                            <option value="Buah Semusim">
                            <option value="Tanaman Pangan">
                            <option value="Tanaman Biofarmaka">
                            <option value="Tanaman Hias">
                        </datalist>
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-slate-700">Umur Panen (Hari / HST)</label>
                        <input type="number" name="growing_days" x-model="formItem.growing_days" placeholder="60" min="1" max="365" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500 font-tabular" />
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="font-semibold text-slate-700">Deskripsi & Karakteristik Agronomi</label>
                    <textarea name="description" x-model="formItem.description" rows="2" placeholder="Sensitivitas genangan air, kebutuhan cahaya, kebiasaan pertumbuhan..." class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500"></textarea>
                </div>

                <div class="pt-2 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-semibold text-slate-800 text-[11px] uppercase tracking-wider block">Ambang Batas Lingkungan & Tanah Ideal</span>
                        <span class="text-[10px] text-slate-400">Nilai rujukan sensor IoT</span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <div class="space-y-1">
                            <label class="text-[11px] font-medium text-slate-600">pH Min - Max</label>
                            <div class="flex items-center gap-1">
                                <input type="number" step="0.1" name="optimal_ph_min" x-model="formItem.optimal_ph_min" required class="w-full px-1.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                                <span>-</span>
                                <input type="number" step="0.1" name="optimal_ph_max" x-model="formItem.optimal_ph_max" required class="w-full px-1.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                            </div>
                            <p class="text-[10px] text-slate-400">Umum: 5.5 – 7.2</p>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[11px] font-medium text-slate-600">EC Min - Max (µS)</label>
                            <div class="flex items-center gap-1">
                                <input type="number" step="50" name="optimal_ec_min" x-model="formItem.optimal_ec_min" required class="w-full px-1.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                                <span>-</span>
                                <input type="number" step="50" name="optimal_ec_max" x-model="formItem.optimal_ec_max" required class="w-full px-1.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                            </div>
                            <p class="text-[10px] text-slate-400">Umum: 1000 – 2500</p>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[11px] font-medium text-slate-600">Suhu (°C)</label>
                            <div class="flex items-center gap-1">
                                <input type="number" step="1" name="optimal_temp_min" x-model="formItem.optimal_temp_min" required class="w-full px-1.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                                <span>-</span>
                                <input type="number" step="1" name="optimal_temp_max" x-model="formItem.optimal_temp_max" required class="w-full px-1.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                            </div>
                            <p class="text-[10px] text-slate-400">Umum: 20 – 32 °C</p>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[11px] font-medium text-slate-600">Kelembapan (%)</label>
                            <div class="flex items-center gap-1">
                                <input type="number" step="1" name="optimal_moisture_min" x-model="formItem.optimal_moisture_min" required class="w-full px-1.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                                <span>-</span>
                                <input type="number" step="1" name="optimal_moisture_max" x-model="formItem.optimal_moisture_max" required class="w-full px-1.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                            </div>
                            <p class="text-[10px] text-slate-400">Umum: 50 – 80%</p>
                        </div>
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100">
                    <span class="font-semibold text-slate-800 text-[11px] uppercase tracking-wider block mb-2">Kandungan NPK Ideal (mg/kg)</span>
                    <div class="grid grid-cols-3 gap-2">
                        <div class="space-y-1">
                            <label class="text-[11px] text-slate-600">Nitrogen (N)</label>
                            <div class="flex items-center gap-1">
                                <input type="number" step="5" name="optimal_n_min" x-model="formItem.optimal_n_min" class="w-full px-1.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                                <span>-</span>
                                <input type="number" step="5" name="optimal_n_max" x-model="formItem.optimal_n_max" class="w-full px-1.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                            </div>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[11px] text-slate-600">Fosfor (P)</label>
                            <div class="flex items-center gap-1">
                                <input type="number" step="5" name="optimal_p_min" x-model="formItem.optimal_p_min" class="w-full px-1.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                                <span>-</span>
                                <input type="number" step="5" name="optimal_p_max" x-model="formItem.optimal_p_max" class="w-full px-1.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                            </div>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[11px] text-slate-600">Kalium (K)</label>
                            <div class="flex items-center gap-1">
                                <input type="number" step="5" name="optimal_k_min" x-model="formItem.optimal_k_min" class="w-full px-1.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                                <span>-</span>
                                <input type="number" step="5" name="optimal_k_max" x-model="formItem.optimal_k_max" class="w-full px-1.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="createModalOpen = false" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Ubah Jenis Tanaman -->
    <div x-cloak x-show="editModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
        <div @click.away="editModalOpen = false" class="w-full max-w-xl bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden max-h-[90vh] flex flex-col">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">Ubah Master Jenis Tanaman</h3>
                <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600">✕</button>
            </div>
            <form method="POST" :action="'/master/crop-types/' + activeItem.id" class="p-5 space-y-3.5 text-xs overflow-y-auto">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-3">
                    <div class="col-span-2 sm:col-span-1 space-y-1">
                        <label class="font-semibold text-slate-700">Nama Tanaman <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" x-model="activeItem.name" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500" />
                    </div>
                    <div class="col-span-2 sm:col-span-1 space-y-1">
                        <label class="font-semibold text-slate-700">Nama Latin/Ilmiah</label>
                        <input type="text" name="scientific_name" x-model="activeItem.scientific_name" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500 italic" />
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-slate-700">Kategori <span class="text-rose-500">*</span></label>
                        <input type="text" name="category" x-model="activeItem.category" required list="cropCategoriesListEdit" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500" />
                        <datalist id="cropCategoriesListEdit">
                            <option value="Sayuran Buah">
                            <option value="Sayuran Daun">
                            <option value="Buah Semusim">
                            <option value="Tanaman Pangan">
                            <option value="Tanaman Biofarmaka">
                            <option value="Tanaman Hias">
                        </datalist>
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-slate-700">Umur Panen (Hari / HST)</label>
                        <input type="number" name="growing_days" x-model="activeItem.growing_days" min="1" max="365" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500 font-tabular" />
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="font-semibold text-slate-700">Deskripsi & Catatan Agronomi</label>
                    <textarea name="description" x-model="activeItem.description" rows="2" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500"></textarea>
                </div>

                <div class="pt-2 border-t border-slate-100">
                    <span class="font-semibold text-slate-800 text-[11px] uppercase tracking-wider block mb-2">Parameter Fisik Lingkungan & Tanah</span>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <div class="space-y-1">
                            <label class="text-[11px] text-slate-600">pH Min - Max</label>
                            <div class="flex items-center gap-1">
                                <input type="number" step="0.1" name="optimal_ph_min" x-model="activeItem.optimal_ph_min" required class="w-full px-1.5 py-1 rounded bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                                <span>-</span>
                                <input type="number" step="0.1" name="optimal_ph_max" x-model="activeItem.optimal_ph_max" required class="w-full px-1.5 py-1 rounded bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                            </div>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[11px] text-slate-600">EC Min - Max (µS)</label>
                            <div class="flex items-center gap-1">
                                <input type="number" step="50" name="optimal_ec_min" x-model="activeItem.optimal_ec_min" required class="w-full px-1.5 py-1 rounded bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                                <span>-</span>
                                <input type="number" step="50" name="optimal_ec_max" x-model="activeItem.optimal_ec_max" required class="w-full px-1.5 py-1 rounded bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                            </div>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[11px] text-slate-600">Suhu (°C)</label>
                            <div class="flex items-center gap-1">
                                <input type="number" step="1" name="optimal_temp_min" x-model="activeItem.optimal_temp_min" required class="w-full px-1.5 py-1 rounded bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                                <span>-</span>
                                <input type="number" step="1" name="optimal_temp_max" x-model="activeItem.optimal_temp_max" required class="w-full px-1.5 py-1 rounded bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                            </div>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[11px] text-slate-600">Kelembapan (%)</label>
                            <div class="flex items-center gap-1">
                                <input type="number" step="1" name="optimal_moisture_min" x-model="activeItem.optimal_moisture_min" required class="w-full px-1.5 py-1 rounded bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                                <span>-</span>
                                <input type="number" step="1" name="optimal_moisture_max" x-model="activeItem.optimal_moisture_max" required class="w-full px-1.5 py-1 rounded bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100">
                    <span class="font-semibold text-slate-800 text-[11px] uppercase tracking-wider block mb-2">Kandungan NPK Ideal (mg/kg)</span>
                    <div class="grid grid-cols-3 gap-2">
                        <div class="space-y-1">
                            <label class="text-[11px] text-slate-600">Nitrogen (N)</label>
                            <div class="flex items-center gap-1">
                                <input type="number" step="5" name="optimal_n_min" x-model="activeItem.optimal_n_min" class="w-full px-1.5 py-1 rounded bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                                <span>-</span>
                                <input type="number" step="5" name="optimal_n_max" x-model="activeItem.optimal_n_max" class="w-full px-1.5 py-1 rounded bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                            </div>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[11px] text-slate-600">Fosfor (P)</label>
                            <div class="flex items-center gap-1">
                                <input type="number" step="5" name="optimal_p_min" x-model="activeItem.optimal_p_min" class="w-full px-1.5 py-1 rounded bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                                <span>-</span>
                                <input type="number" step="5" name="optimal_p_max" x-model="activeItem.optimal_p_max" class="w-full px-1.5 py-1 rounded bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                            </div>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[11px] text-slate-600">Kalium (K)</label>
                            <div class="flex items-center gap-1">
                                <input type="number" step="5" name="optimal_k_min" x-model="activeItem.optimal_k_min" class="w-full px-1.5 py-1 rounded bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                                <span>-</span>
                                <input type="number" step="5" name="optimal_k_max" x-model="activeItem.optimal_k_max" class="w-full px-1.5 py-1 rounded bg-slate-50 border border-slate-200 text-center font-tabular text-xs" />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="editModalOpen = false" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
