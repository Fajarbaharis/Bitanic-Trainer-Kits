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
        ideal_ph_min: 6.0,
        ideal_ph_max: 7.0,
        ideal_ec_min: 1000,
        ideal_ec_max: 2200,
        ideal_moisture_min: 50,
        ideal_moisture_max: 70,
        recommended_crops: ''
    },
    resetForm() {
        this.formItem = {
            name: '',
            code: '',
            characteristics: '',
            description: '',
            ideal_ph_min: 6.0,
            ideal_ph_max: 7.0,
            ideal_ec_min: 1000,
            ideal_ec_max: 2200,
            ideal_moisture_min: 50,
            ideal_moisture_max: 70,
            recommended_crops: ''
        };
    },
    cloneSoil(soil) {
        this.formItem = {
            name: soil.name + ' (Kustom)',
            code: soil.code ? (soil.code + '-KUS') : '',
            characteristics: soil.characteristics || '',
            description: soil.description ? ('Salinan dari ' + soil.name + '. ' + soil.description) : ('Karakteristik tanah adaptasi dari ' + soil.name),
            ideal_ph_min: soil.ideal_ph_min,
            ideal_ph_max: soil.ideal_ph_max,
            ideal_ec_min: soil.ideal_ec_min,
            ideal_ec_max: soil.ideal_ec_max,
            ideal_moisture_min: soil.ideal_moisture_min,
            ideal_moisture_max: soil.ideal_moisture_max,
            recommended_crops: Array.isArray(soil.recommended_crops) ? soil.recommended_crops.join(', ') : (soil.recommended_crops || '')
        };
        this.createModalOpen = true;
    }
}">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight font-sans">
                    Master Data Jenis Tanah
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
                Katalog acuan karakteristik media tanam & standar agronomi praktikum ATPH 4.0
            </p>
        </div>

        @can('create', \App\Models\SoilType::class)
            <div class="flex items-center gap-2.5">
                <button
                    type="button"
                    @click="resetForm(); createModalOpen = true"
                    class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold shadow-2xs transition-colors flex items-center gap-1.5 cursor-pointer"
                >
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>{{ Auth::user()->isSuperuser() ? 'Tambah Standar Nasional' : 'Tambah Racikan Tanah Sekolah' }}</span>
                </button>
            </div>
        @endcan
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col sm:flex-row items-center justify-between gap-3">
        <form method="GET" action="{{ route('master.soil-types.index') }}" class="w-full sm:w-auto flex-1 flex flex-col sm:flex-row items-center gap-2">
            <div class="relative w-full sm:max-w-xs">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama jenis tanah, kode, atau karakteristik..."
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

            <button type="submit" class="w-full sm:w-auto px-3 py-2 text-xs font-semibold rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors">
                Cari
            </button>
            @if(!empty($search) || ($selectedOrigin ?? 'all') !== 'all')
                <a href="{{ route('master.soil-types.index') }}" class="w-full sm:w-auto text-center px-2.5 py-2 text-xs font-medium text-slate-500 hover:text-slate-800">
                    Reset
                </a>
            @endif
        </form>

        <div class="text-xs text-slate-500 font-mono">
            Total: <span class="font-bold text-slate-800 font-tabular">{{ $totalCount }}</span> Jenis Tanah
        </div>
    </div>

    <!-- Table Card -->
    <turbo-frame id="soil_types_table" target="_top" class="block">
    <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-600 font-medium bg-slate-50/70">
                        <th class="py-3 px-4">Kode, Nama & Sumber</th>
                        <th class="py-3 px-4">Karakteristik & Tekstur</th>
                        <th class="py-3 px-4">Rentang pH Ideal</th>
                        <th class="py-3 px-4">Rentang EC (µS/cm)</th>
                        <th class="py-3 px-4">Kelembapan Ideal (%)</th>
                        <th class="py-3 px-4">Rekomendasi Tanaman</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($soilTypes as $soil)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-900 text-sm">{{ $soil->name }}</div>
                                <div class="font-mono text-[11px] text-slate-400 mt-0.5">{{ $soil->code ?? '—' }}</div>
                                <div class="mt-1">
                                    @if($soil->is_global || empty($soil->school_id))
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200/80">
                                            <i data-lucide="shield-check" class="w-3 h-3 text-emerald-600"></i> Standar Nasional
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-indigo-50 text-indigo-800 border border-indigo-200/80">
                                            <i data-lucide="building-2" class="w-3 h-3 text-indigo-600"></i> {{ $soil->school?->name ?? 'Kustom Sekolah' }}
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
                            <td class="py-3.5 px-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    @can('update', $soil)
                                        <button
                                            type="button"
                                            @click="activeItem = {{ json_encode($soil) }}; activeItem.recommended_crops_str = ({{ json_encode($soil->recommended_crops ?? []) }}).join(', '); editModalOpen = true"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-700 hover:bg-slate-100 transition-colors"
                                            title="Ubah"
                                        >
                                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                        </button>
                                    @else
                                        @can('create', \App\Models\SoilType::class)
                                            {{-- Tombol Salin ke Sekolah untuk Guru/Admin Sekolah --}}
                                            @if(!Auth::user()->isSuperuser() && ($soil->is_global || empty($soil->school_id)))
                                                <button
                                                    type="button"
                                                    @click="cloneSoil({{ json_encode($soil) }})"
                                                    class="px-2 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-semibold transition-colors flex items-center gap-1"
                                                    title="Salin karakteristik tanah ini menjadi kustom sekolah Anda"
                                                >
                                                    <i data-lucide="copy" class="w-3 h-3"></i>
                                                    <span>Salin ke Sekolah</span>
                                                </button>
                                            @endif
                                        @endcan
                                    @endcan

                                    @can('delete', $soil)
                                        <form
                                            method="POST"
                                            action="{{ route('master.soil-types.destroy', $soil->id) }}"
                                            onsubmit="return confirm('Hapus master jenis tanah ini?')"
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
                                        @if($soil->is_global || empty($soil->school_id))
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
                            <td colspan="7" class="py-8 text-center text-slate-400">
                                Belum ada data jenis tanah ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-table-pagination :paginator="$soilTypes" />
    </div>
    </turbo-frame>

    <!-- Modal Tambah Jenis Tanah -->
    <div x-cloak x-show="createModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
        <div @click.away="createModalOpen = false" class="w-full max-w-lg bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">
                        {{ Auth::user()->isSuperuser() ? 'Tambah Standar Nasional Jenis Tanah' : 'Tambah Racikan Media/Tanah Sekolah' }}
                    </h3>
                    <p class="text-[11px] text-slate-500">
                        {{ Auth::user()->isSuperuser() ? 'Data ini akan menjadi acuan baku untuk semua sekolah.' : 'Data ini akan tersimpan khusus untuk laboratorium sekolah Anda.' }}
                    </p>
                </div>
                <button type="button" @click="createModalOpen = false" class="text-slate-400 hover:text-slate-600">✕</button>
            </div>
            <form method="POST" action="{{ route('master.soil-types.store') }}" class="p-5 space-y-3.5 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div class="col-span-2 space-y-1">
                        <label class="font-semibold text-slate-700">Nama Jenis Tanah / Formula Media <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" x-model="formItem.name" required placeholder="Contoh: Tanah Andosol Vulkanik / Campuran Kompos" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500" />
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-slate-700">Kode Acuan</label>
                        <input type="text" name="code" x-model="formItem.code" placeholder="SOIL-AND-01" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500 font-mono" />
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
                    <button type="button" @click="createModalOpen = false" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Ubah Jenis Tanah -->
    <div x-cloak x-show="editModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
        <div @click.away="editModalOpen = false" class="w-full max-w-lg bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">Ubah Master Jenis Tanah</h3>
                <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600">✕</button>
            </div>
            <form method="POST" :action="'/master/soil-types/' + activeItem.id" class="p-5 space-y-3.5 text-xs">
                @csrf
                @method('PUT')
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
                    <button type="button" @click="editModalOpen = false" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
