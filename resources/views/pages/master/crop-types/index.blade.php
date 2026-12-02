@extends('layouts.app')

@section('content')
@php
    $cropGroupsMap = ($cropGroups ?? collect())->mapWithKeys(function ($grp) {
        return [(string) $grp->id => [
            'id' => (int) $grp->id,
            'name' => (string) $grp->name,
            'category' => (string) $grp->category,
            'growing_days' => $grp->growing_days ? (int) $grp->growing_days : '',
            'optimal_ph_min' => (float) ($grp->optimal_ph_min ?? 6.0),
            'optimal_ph_max' => (float) ($grp->optimal_ph_max ?? 6.8),
            'optimal_ec_min' => (float) ($grp->optimal_ec_min ?? 1500),
            'optimal_ec_max' => (float) ($grp->optimal_ec_max ?? 2500),
            'optimal_temp_min' => (float) ($grp->optimal_temp_min ?? 22),
            'optimal_temp_max' => (float) ($grp->optimal_temp_max ?? 30),
            'optimal_moisture_min' => (float) ($grp->optimal_moisture_min ?? 60),
            'optimal_moisture_max' => (float) ($grp->optimal_moisture_max ?? 80),
            'optimal_n_min' => (float) ($grp->optimal_n_min ?? 80),
            'optimal_n_max' => (float) ($grp->optimal_n_max ?? 150),
            'optimal_p_min' => (float) ($grp->optimal_p_min ?? 30),
            'optimal_p_max' => (float) ($grp->optimal_p_max ?? 60),
            'optimal_k_min' => (float) ($grp->optimal_k_min ?? 100),
            'optimal_k_max' => (float) ($grp->optimal_k_max ?? 200),
        ]];
    })->all();
    $initialExpandedGroups = ($nationalGroups ?? collect())->pluck('id')->map(fn ($id) => (int) $id)->take(3)->values()->all();
@endphp
<div class="space-y-6" x-data="{
    createModalOpen: false,
    editModalOpen: false,
    previewModalOpen: false,
    previewItem: {},
    createPhotoPreview: null,
    editPhotoPreview: null,
    removePhoto: false,
    activeItem: {},
    cropGroupsMap: @js($cropGroupsMap),
    expandedGroups: @js($initialExpandedGroups),
    isGroupExpanded(id) {
        return this.expandedGroups.includes(Number(id));
    },
    toggleGroup(id) {
        const num = Number(id);
        const idx = this.expandedGroups.indexOf(num);
        if (idx === -1) {
            this.expandedGroups.push(num);
        } else {
            this.expandedGroups.splice(idx, 1);
        }
    },
    formItem: {
        parent_id: '',
        name: '',
        scientific_name: '',
        category: 'Sayuran Buah',
        target_scope: '{{ $tab === 'school' ? 'school' : 'national' }}',
        school_id: '{{ $schoolFilter ?? '' }}',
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
    applyParentDefaults(parentId) {
        const grp = this.cropGroupsMap[String(parentId)];
        if (!grp) return;
        this.formItem.category = grp.category;
        this.formItem.growing_days = grp.growing_days;
        this.formItem.optimal_ph_min = grp.optimal_ph_min;
        this.formItem.optimal_ph_max = grp.optimal_ph_max;
        this.formItem.optimal_ec_min = grp.optimal_ec_min;
        this.formItem.optimal_ec_max = grp.optimal_ec_max;
        this.formItem.optimal_temp_min = grp.optimal_temp_min;
        this.formItem.optimal_temp_max = grp.optimal_temp_max;
        this.formItem.optimal_moisture_min = grp.optimal_moisture_min;
        this.formItem.optimal_moisture_max = grp.optimal_moisture_max;
        this.formItem.optimal_n_min = grp.optimal_n_min;
        this.formItem.optimal_n_max = grp.optimal_n_max;
        this.formItem.optimal_p_min = grp.optimal_p_min;
        this.formItem.optimal_p_max = grp.optimal_p_max;
        this.formItem.optimal_k_min = grp.optimal_k_min;
        this.formItem.optimal_k_max = grp.optimal_k_max;
    },
    resetForm(scope = '{{ $tab === 'school' ? 'school' : 'national' }}', parentId = '') {
        this.createPhotoPreview = null;
        if (this.$refs.createPhotoInput) {
            this.$refs.createPhotoInput.value = '';
        }
        this.formItem = {
            parent_id: parentId ? String(parentId) : '',
            name: '',
            scientific_name: '',
            category: 'Sayuran Buah',
            target_scope: scope,
            school_id: '{{ $schoolFilter ?? '' }}',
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
        if (parentId) {
            this.applyParentDefaults(parentId);
        }
    }
}">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <x-breadcrumb :items="[
                ['label' => \App\Support\BreadcrumbGroup::for('agronomy')],
                ['label' => 'Jenis Tanaman'],
            ]" />
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight font-sans">
                Master Data Jenis Tanaman
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Katalog komoditas hortikultura & standar baku parameter nutrisi praktikum ATPH 4.0
            </p>
        </div>

        @can('create', \App\Models\CropType::class)
            {{-- Tombol Tambah hanya tampil jika Superuser (di kedua tab) ATAU jika Admin/Guru saat berada di Tab Varietas Sekolah --}}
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
                                <span>Tambah Varietas Sekolah</span>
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
                            <span>Tambah Varietas Sekolah</span>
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
                    href="{{ route('master.crop-types.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'national'])) }}"
                    class="inline-flex items-center gap-2 py-3 px-4 border-b-2 text-xs font-semibold transition-colors {{ $tab === 'national' ? 'border-emerald-600 text-emerald-700 bg-emerald-50/50' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}"
                >
                    <i data-lucide="shield-check" class="w-4 h-4 {{ $tab === 'national' ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                    <span>Standar Nasional Bitanic</span>
                    <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-bold font-tabular {{ $tab === 'national' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                        {{ $nationalCount }}
                    </span>
                </a>

                <a
                    href="{{ route('master.crop-types.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'school'])) }}"
                    class="inline-flex items-center gap-2 py-3 px-4 border-b-2 text-xs font-semibold transition-colors {{ $tab === 'school' ? 'border-indigo-600 text-indigo-700 bg-indigo-50/50' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}"
                >
                    <i data-lucide="sprout" class="w-4 h-4 {{ $tab === 'school' ? 'text-indigo-600' : 'text-slate-400' }}"></i>
                    <span>Varietas Unggulan Sekolah</span>
                    <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-bold font-tabular {{ $tab === 'school' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-100 text-slate-600' }}">
                        {{ $schoolCount }}
                    </span>
                </a>
            </nav>
        </div>
    @endif


    <!-- Filter & Search Toolbar -->
    <div class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col md:flex-row items-center justify-between gap-3">
        <form
            method="GET"
            action="{{ route('master.crop-types.index') }}"
            data-turbo-frame="crop_types_table"
            data-turbo-action="replace"
            class="w-full md:w-auto flex-1 flex flex-col sm:flex-row items-center gap-2"
        >
            <input type="hidden" name="tab" value="{{ $tab }}" />

            <div class="relative w-full sm:max-w-xs">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    @input.debounce.400ms="$el.form.requestSubmit()"
                    placeholder="Cari komoditas, nama latin..."
                    class="w-full pl-9 pr-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500"
                />
            </div>

            <!-- Filter Kategori -->
            <div class="w-full sm:w-auto">
                <select
                    name="category"
                    onchange="this.form.requestSubmit()"
                    class="w-full sm:w-auto px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-700 focus:bg-white focus:ring-1 focus:ring-emerald-500 font-medium cursor-pointer"
                >
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ $selectedCategory === $cat ? 'selected' : '' }}>
                            {{ $cat }}
                        </option>
                    @endforeach
                </select>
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
            @if(!empty($search) || !empty($selectedCategory) || !empty($schoolFilter))
                <a
                    href="{{ route('master.crop-types.index', ['tab' => $tab]) }}"
                    data-turbo-frame="crop_types_table"
                    data-turbo-action="replace"
                    class="w-full sm:w-auto text-center px-2.5 py-2 text-xs font-medium text-slate-500 hover:text-slate-800"
                >
                    Reset
                </a>
            @endif
        </form>

        <div class="text-xs text-slate-500 font-mono">
            Total: <span class="font-bold text-slate-800 font-tabular">{{ $tab === 'national' ? $nationalCount : $schoolCount }}</span> Komoditas
        </div>
    </div>

    <!-- Table / Hierarchy Card -->
    <turbo-frame id="crop_types_table" target="_top" class="block">
    @if($tab === 'national')
        <div class="space-y-3">
            @forelse($nationalGroups as $group)
                <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
                    <!-- Level-1 Group Header -->
                    <div class="px-4 py-3.5 bg-slate-50/70 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <button
                            type="button"
                            @click="toggleGroup({{ $group->id }})"
                            class="flex items-start sm:items-center gap-3 text-left min-w-0 flex-1 cursor-pointer group"
                        >
                            <span class="w-7 h-7 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-slate-500 group-hover:text-emerald-700 group-hover:border-emerald-300 transition-colors shrink-0">
                                <i data-lucide="chevron-down" class="w-4 h-4 transition-transform duration-150" :class="isGroupExpanded({{ $group->id }}) ? 'rotate-180' : ''"></i>
                            </span>
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-bold text-slate-900 text-sm">{{ $group->name }}</span>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200/80">
                                        {{ $group->category }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold font-tabular bg-slate-200/70 text-slate-700">
                                        {{ $group->children->count() }} Tanaman
                                    </span>
                                </div>
                                @if($group->description)
                                    <p class="text-[11px] text-slate-500 line-clamp-1">{{ $group->description }}</p>
                                @endif
                            </div>
                        </button>

                        <div class="flex items-center gap-2 flex-wrap shrink-0">
                            <div class="hidden xl:flex items-center gap-2 text-[10px] text-slate-500 font-tabular bg-white px-2.5 py-1 rounded-lg border border-slate-200/80">
                                <span>Default:</span>
                                <span>pH <strong class="text-slate-700">{{ number_format($group->optimal_ph_min, 1) }}–{{ number_format($group->optimal_ph_max, 1) }}</strong></span>
                                <span>·</span>
                                <span>EC <strong class="text-slate-700">{{ number_format($group->optimal_ec_min, 0) }}–{{ number_format($group->optimal_ec_max, 0) }}</strong></span>
                                <span>·</span>
                                <span>{{ $group->growing_days ? $group->growing_days . ' HST' : '—' }}</span>
                            </div>

                            @can('create', \App\Models\CropType::class)
                                <button
                                    type="button"
                                    @click="resetForm('{{ Auth::user()->isSuperuser() ? 'national' : 'school' }}', {{ $group->id }}); createModalOpen = true"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-semibold transition-colors cursor-pointer"
                                    title="Tambah tanaman baru di bawah kelompok {{ $group->name }}"
                                >
                                    <i data-lucide="plus" class="w-3 h-3"></i>
                                    <span>Tambah Tanaman</span>
                                </button>
                            @endcan

                            @if(Auth::user()->isSuperuser())
                                @can('update', $group)
                                    <button
                                        type="button"
                                        @click="activeItem = {{ json_encode($group) }}; editPhotoPreview = null; removePhoto = false; if($refs.editPhotoInput) $refs.editPhotoInput.value = ''; editModalOpen = true"
                                        class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-700 hover:bg-white border border-transparent hover:border-slate-200 transition-colors cursor-pointer"
                                        title="Ubah Kelompok Induk"
                                    >
                                        <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                    </button>
                                @endcan
                            @endif
                        </div>
                    </div>

                    <!-- Level-2 Children Table -->
                    <div x-show="isGroupExpanded({{ $group->id }})" x-cloak>
                        @if($group->children->isEmpty())
                            <div class="px-5 py-6 text-center text-xs text-slate-400">
                                Belum ada komoditas spesifik di kelompok ini.
                            </div>
                        @else
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead>
                                        <tr class="border-b border-slate-100 text-slate-500 font-medium bg-white">
                                            <th class="py-2.5 px-4">Tanaman &amp; Nama Latin</th>
                                            <th class="py-2.5 px-4">Umur Panen</th>
                                            <th class="py-2.5 px-4">pH Ideal</th>
                                            <th class="py-2.5 px-4">EC (µS/cm)</th>
                                            <th class="py-2.5 px-4">Suhu (°C)</th>
                                            <th class="py-2.5 px-4">Lengas (%)</th>
                                            <th class="py-2.5 px-4">Target NPK (mg/kg)</th>
                                            @if(Auth::user()->isSuperuser())
                                                <th class="py-2.5 px-4 text-right">Aksi</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach($group->children as $crop)
                                            <tr class="hover:bg-slate-50/70 transition-colors">
                                                <td class="py-3 px-4">
                                                    <div class="font-semibold text-slate-900">{{ $crop->name }}</div>
                                                    @if($crop->scientific_name)
                                                        <div class="text-[11px] text-slate-400 italic">{{ $crop->scientific_name }}</div>
                                                    @endif
                                                </td>
                                                <td class="py-3 px-4 font-tabular text-slate-700 font-medium">
                                                    {{ $crop->growing_days ? $crop->growing_days . ' HST' : '—' }}
                                                </td>
                                                <td class="py-3 px-4 font-tabular text-slate-800 font-medium">
                                                    {{ number_format($crop->optimal_ph_min, 1) }} – {{ number_format($crop->optimal_ph_max, 1) }}
                                                </td>
                                                <td class="py-3 px-4 font-tabular text-slate-800 font-medium">
                                                    {{ number_format($crop->optimal_ec_min, 0) }} – {{ number_format($crop->optimal_ec_max, 0) }}
                                                </td>
                                                <td class="py-3 px-4 font-tabular text-slate-800 font-medium">
                                                    {{ number_format($crop->optimal_temp_min, 0) }}° – {{ number_format($crop->optimal_temp_max, 0) }}°
                                                </td>
                                                <td class="py-3 px-4 font-tabular text-slate-800 font-medium">
                                                    {{ number_format($crop->optimal_moisture_min, 0) }}% – {{ number_format($crop->optimal_moisture_max, 0) }}%
                                                </td>
                                                <td class="py-3 px-4 font-tabular text-[11px] text-slate-600">
                                                    N: {{ number_format($crop->optimal_n_min, 0) }}-{{ number_format($crop->optimal_n_max, 0) }} |
                                                    P: {{ number_format($crop->optimal_p_min, 0) }}-{{ number_format($crop->optimal_p_max, 0) }} |
                                                    K: {{ number_format($crop->optimal_k_min, 0) }}-{{ number_format($crop->optimal_k_max, 0) }}
                                                </td>
                                                @if(Auth::user()->isSuperuser())
                                                    <td class="py-3 px-4 text-right">
                                                        <div class="flex items-center justify-end gap-1.5">
                                                            @can('update', $crop)
                                                                <button
                                                                    type="button"
                                                                    @click="activeItem = {{ json_encode($crop) }}; editPhotoPreview = null; removePhoto = false; if($refs.editPhotoInput) $refs.editPhotoInput.value = ''; editModalOpen = true"
                                                                    class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-700 hover:bg-slate-100 transition-colors cursor-pointer"
                                                                    title="Ubah"
                                                                >
                                                                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                                                </button>
                                                            @endcan
                                                            @can('delete', $crop)
                                                                <button
                                                                    type="button"
                                                                    @click="$dispatch('open-confirm-modal', {
                                                                        actionUrl: '{{ route('master.crop-types.destroy', $crop->id) }}',
                                                                        method: 'DELETE',
                                                                        theme: 'danger',
                                                                        countdown: 5,
                                                                        title: 'Hapus Jenis Tanaman',
                                                                        badge: 'Tindakan Kritis & Permanen',
                                                                        itemName: '{{ $crop->name }} ({{ $crop->scientific_name }})',
                                                                        itemDetails: 'Menghapus master referensi jenis tanaman ini secara permanen.',
                                                                        confirmText: 'Ya, Hapus Permanen Sekarang'
                                                                    })"
                                                                    class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                                                    title="Hapus"
                                                                >
                                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                                </button>
                                                            @endcan
                                                        </div>
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="rounded-2xl bg-white border border-slate-200/90 p-12 text-center text-xs text-slate-400">
                    Belum ada kelompok komoditas standar nasional yang cocok dengan pencarian.
                </div>
            @endforelse
        </div>
    @else
    <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-600 font-medium bg-slate-50/70">
                        <th class="py-3 px-4">Komoditas & Nama Latin</th>
                        <th class="py-3 px-4">Kategori & Umur</th>
                        <th class="py-3 px-4">Rentang pH Ideal</th>
                        <th class="py-3 px-4">Rentang EC (µS/cm)</th>
                        <th class="py-3 px-4">Suhu Ideal (°C)</th>
                        <th class="py-3 px-4">Kelembapan (%)</th>
                        <th class="py-3 px-4">Target NPK (mg/kg)</th>
                        @if(Auth::user()->isSuperuser() || $tab === 'school')
                            <th class="py-3 px-4 text-right">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($cropTypes as $crop)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    @if($crop->photo_url)
                                        <button
                                            type="button"
                                            @click="previewItem = {{ json_encode($crop) }}; previewModalOpen = true"
                                            class="relative group w-12 h-12 rounded-xl overflow-hidden border border-slate-200 bg-slate-100 flex-shrink-0 cursor-pointer shadow-2xs hover:ring-2 hover:ring-emerald-500 transition-all"
                                            title="Klik untuk memperbesar foto komoditas"
                                        >
                                            <img src="{{ $crop->photo_url }}" alt="{{ $crop->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200" loading="lazy" />
                                            <div class="absolute inset-0 bg-slate-900/35 opacity-0 group-hover:opacity-100 flex items-center justify-center transition-opacity text-white">
                                                <i data-lucide="zoom-in" class="w-4 h-4"></i>
                                            </div>
                                        </button>
                                    @else
                                        <div class="w-12 h-12 rounded-xl border border-emerald-200/80 bg-emerald-50/70 flex items-center justify-center flex-shrink-0 text-emerald-700/80" title="Belum ada foto komoditas">
                                            <i data-lucide="sprout" class="w-5 h-5"></i>
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-semibold text-slate-900 text-sm leading-snug">{{ $crop->name }}</div>
                                        <div class="italic text-[11px] text-slate-400 mt-0.5">{{ $crop->scientific_name ?? '—' }}</div>
                                        <div class="mt-1">
                                            @if($tab === 'national')
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200/80">
                                                    <i data-lucide="shield-check" class="w-3 h-3 text-emerald-600"></i> Standar Nasional
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-indigo-50 text-indigo-800 border border-indigo-200/80">
                                                    <i data-lucide="building-2" class="w-3 h-3 text-indigo-600"></i> {{ $crop->school?->name ?? 'Varietas Sekolah' }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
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
                            @if(Auth::user()->isSuperuser() || $tab === 'school')
                                <td class="py-3.5 px-4 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @can('update', $crop)
                                            <button
                                                type="button"
                                                @click="activeItem = {{ json_encode($crop) }}; editPhotoPreview = null; removePhoto = false; if($refs.editPhotoInput) $refs.editPhotoInput.value = ''; editModalOpen = true"
                                                class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-700 hover:bg-slate-100 transition-colors cursor-pointer"
                                                title="Ubah"
                                            >
                                                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                            </button>
                                        @endcan

                                        @can('delete', $crop)
                                            <button
                                                type="button"
                                                @click="$dispatch('open-confirm-modal', {
                                                    actionUrl: '{{ route('master.crop-types.destroy', $crop->id) }}',
                                                    method: 'DELETE',
                                                    theme: 'danger',
                                                    countdown: 5,
                                                    title: 'Hapus Jenis Tanaman',
                                                    badge: 'Tindakan Kritis & Permanen',
                                                    itemName: '{{ $crop->name }} ({{ $crop->scientific_name }})',
                                                    itemDetails: 'Menghapus master referensi jenis tanaman ini secara permanen. Tindakan ini tidak dapat dibatalkan.',
                                                    confirmText: 'Ya, Hapus Permanen Sekarang'
                                                })"
                                                class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                                title="Hapus"
                                                aria-label="Hapus {{ $crop->name }}"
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
                            <td colspan="{{ (Auth::user()->isSuperuser() || $tab === 'school') ? 8 : 7 }}" class="py-12 px-4 text-center">

                                @if($tab === 'school')
                                    <div class="max-w-md mx-auto space-y-3">
                                        <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center mx-auto text-indigo-600">
                                            <i data-lucide="sprout" class="w-6 h-6"></i>
                                        </div>
                                        <h3 class="text-sm font-bold text-slate-800">Belum Ada Varietas Tanaman Khusus Sekolah</h3>
                                        <p class="text-xs text-slate-500 leading-relaxed">
                                            Sekolah Anda dapat langsung menggunakan 22 Komoditas Standar Nasional Bitanic untuk seluruh modul praktikum, atau mendaftarkan varietas tanaman lokal greenhouse sendiri.
                                        </p>
                                        @can('create', \App\Models\CropType::class)
                                            <div class="pt-2">
                                                <button
                                                    type="button"
                                                    @click="resetForm('school'); createModalOpen = true"
                                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-indigo-700 hover:bg-indigo-800 text-white text-xs font-semibold shadow-2xs transition-colors cursor-pointer"
                                                >
                                                    <i data-lucide="plus" class="w-4 h-4"></i>
                                                    <span>Daftarkan Varietas Sekolah</span>
                                                </button>
                                            </div>
                                        @endcan
                                    </div>
                                @else
                                    <div class="text-slate-400 text-xs py-4">
                                        Belum ada data jenis tanaman standar nasional ditemukan.
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-table-pagination :paginator="$cropTypes" />
    </div>
    @endif
    </turbo-frame>

    <!-- Modal Tambah Jenis Tanaman -->
    <div x-cloak x-show="createModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
        <div class="w-full max-w-xl bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden max-h-[90vh] flex flex-col">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">
                        <span x-text="formItem.target_scope === 'national' ? 'Tambah Standar Nasional Jenis Tanaman' : 'Tambah Varietas Tanaman Sekolah'"></span>
                    </h3>
                    <p class="text-[11px] text-slate-500">
                        <span x-text="formItem.target_scope === 'national' ? 'Data ini akan menjadi acuan baku nasional untuk seluruh sekolah.' : 'Data ini akan tersimpan khusus untuk laboratorium sekolah Anda.'"></span>
                    </p>
                </div>
                <button type="button" @click="createModalOpen = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
            </div>
            <form method="POST" action="{{ route('master.crop-types.store') }}" enctype="multipart/form-data" class="p-5 space-y-3.5 text-xs overflow-y-auto">
                @csrf
                <input type="hidden" name="target_scope" x-model="formItem.target_scope" />
                <input type="hidden" name="tab" value="{{ $tab }}" />

                @if(Auth::user()->isSuperuser())
                    <template x-if="formItem.target_scope === 'school'">
                        <div class="space-y-1 p-3 rounded-xl bg-indigo-50/70 border border-indigo-100">
                            <label class="font-semibold text-indigo-900">Pilih Sekolah Pemilik Varietas <span class="text-rose-500">*</span></label>
                            <select name="school_id" x-model="formItem.school_id" required class="w-full px-3 py-2 rounded-xl bg-white border border-indigo-200 text-slate-800 focus:ring-1 focus:ring-indigo-500">
                                <option value="">-- Pilih Sekolah --</option>
                                @foreach($schools as $sch)
                                    <option value="{{ $sch->id }}">{{ $sch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </template>
                @endif

                <!-- Kelompok Induk (Auto-Inherit Parameter Nutrisi) -->
                <div class="space-y-1 p-3 rounded-xl bg-emerald-50/60 border border-emerald-200/70">
                    <label class="font-semibold text-emerald-950">Kelompok Komoditas Induk (Opsional)</label>
                    <select
                        name="parent_id"
                        x-model="formItem.parent_id"
                        @change="applyParentDefaults(formItem.parent_id)"
                        class="w-full px-3 py-2 rounded-xl bg-white border border-emerald-200 text-slate-800 focus:ring-1 focus:ring-emerald-500 cursor-pointer"
                    >
                        <option value="">-- Kelompok Utama Baru (Level 1) / Tanpa Induk --</option>
                        @foreach($cropGroups ?? collect() as $grp)
                            <option value="{{ $grp->id }}">{{ $grp->name }} ({{ $grp->category }})</option>
                        @endforeach
                    </select>
                    <p class="text-[10px] text-emerald-800">
                        Memilih Kelompok Induk akan mengisi otomatis nilai pH, EC, suhu, kelembapan, dan NPK standar agar Anda tidak perlu mengetik dari awal.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="col-span-2 sm:col-span-1 space-y-1">
                        <label class="font-semibold text-slate-700">Nama Tanaman / Komoditas <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" x-model="formItem.name" required placeholder="Contoh: Cabai Katokkon Toraja" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500" />
                    </div>
                    <div class="col-span-2 sm:col-span-1 space-y-1">
                        <label class="font-semibold text-slate-700">Nama Latin / Ilmiah</label>
                        <input type="text" name="scientific_name" x-model="formItem.scientific_name" placeholder="Capsicum chinense" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500 italic" />
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-slate-700">Kategori <span class="text-rose-500">*</span></label>
                        <input type="text" name="category" x-model="formItem.category" required list="cropCategoriesList" placeholder="Pilih/Ketik Kategori" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500" />
                        <datalist id="cropCategoriesList">
                            <option value="Sayuran Buah">
                            <option value="Sayuran Daun">
                            <option value="Buah Semusim">
                            <option value="Tanaman Pangan">
                            <option value="Tanaman Biofarmaka">
                            <option value="Tanaman Hias">
                            <option value="Tanaman Perkebunan">
                        </datalist>
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-slate-700">Umur Panen (Hari / HST)</label>
                        <input type="number" name="growing_days" x-model="formItem.growing_days" placeholder="Contoh: 90" min="1" max="365" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500 font-tabular" />
                    </div>
                </div>

                <!-- Foto Komoditas (Opsional) -->
                <div class="space-y-1.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    <label class="font-semibold text-slate-700 flex items-center justify-between">
                        <span>Foto Komoditas / Varietas Tanaman</span>
                        <span class="text-[10px] text-slate-400 font-normal">Opsional (Maks. 2MB, JPG/PNG/WebP)</span>
                    </label>
                    <div class="flex items-center gap-3">
                        <template x-if="createPhotoPreview">
                            <div class="relative w-14 h-14 rounded-xl overflow-hidden border border-emerald-300 shadow-2xs flex-shrink-0">
                                <img :src="createPhotoPreview" class="w-full h-full object-cover" />
                                <button
                                    type="button"
                                    @click="createPhotoPreview = null; if($refs.createPhotoInput) $refs.createPhotoInput.value = ''"
                                    class="absolute top-1 right-1 p-0.5 rounded-full bg-slate-900/75 text-white hover:bg-rose-600 transition-colors"
                                    title="Batal pilih foto"
                                >
                                    <i data-lucide="x" class="w-3 h-3"></i>
                                </button>
                            </div>
                        </template>
                        <template x-if="!createPhotoPreview">
                            <div class="w-14 h-14 rounded-xl border border-dashed border-slate-300 bg-white flex items-center justify-center flex-shrink-0 text-slate-400">
                                <i data-lucide="image-plus" class="w-5 h-5"></i>
                            </div>
                        </template>
                        <div class="flex-1">
                            <input
                                type="file"
                                name="photo"
                                x-ref="createPhotoInput"
                                accept="image/png,image/jpeg,image/webp,image/jpg"
                                @change="const file = $event.target.files[0]; if(file) { createPhotoPreview = URL.createObjectURL(file); }"
                                class="block w-full text-xs text-slate-600 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer"
                            />
                            <p class="text-[10px] text-slate-400 mt-1">Dokumentasi morfologi daun, bunga, atau buah komoditas</p>
                        </div>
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
                    <button type="button" @click="createModalOpen = false" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold cursor-pointer">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Ubah Jenis Tanaman -->
    <div x-cloak x-show="editModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
        <div class="w-full max-w-xl bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden max-h-[90vh] flex flex-col">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">Ubah Master Jenis Tanaman</h3>
                <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
            </div>
            <form method="POST" :action="'/master/crop-types/' + activeItem.id" enctype="multipart/form-data" class="p-5 space-y-3.5 text-xs overflow-y-auto">
                @csrf
                @method('PUT')
                <input type="hidden" name="tab" value="{{ $tab }}" />

                <div class="space-y-1">
                    <label class="font-semibold text-slate-700">Kelompok Komoditas Induk (Opsional)</label>
                    <select name="parent_id" x-model="activeItem.parent_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500 cursor-pointer">
                        <option value="">-- Kelompok Utama (Level 1) / Tanpa Induk --</option>
                        @foreach($cropGroups ?? collect() as $grp)
                            <option value="{{ $grp->id }}">{{ $grp->name }} ({{ $grp->category }})</option>
                        @endforeach
                    </select>
                </div>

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
                            <option value="Tanaman Perkebunan">
                        </datalist>
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-slate-700">Umur Panen (Hari / HST)</label>
                        <input type="number" name="growing_days" x-model="activeItem.growing_days" min="1" max="365" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500 font-tabular" />
                    </div>
                </div>

                <!-- Foto Komoditas (Edit & Remove) -->
                <div class="space-y-1.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    <label class="font-semibold text-slate-700 flex items-center justify-between">
                        <span>Foto Komoditas / Varietas Tanaman</span>
                        <span class="text-[10px] text-slate-400 font-normal">Opsional (Maks. 2MB)</span>
                    </label>
                    <div class="flex items-center gap-3">
                        <template x-if="editPhotoPreview">
                            <div class="relative w-14 h-14 rounded-xl overflow-hidden border border-emerald-300 shadow-2xs flex-shrink-0">
                                <img :src="editPhotoPreview" class="w-full h-full object-cover" />
                                <button
                                    type="button"
                                    @click="editPhotoPreview = null; if($refs.editPhotoInput) $refs.editPhotoInput.value = ''"
                                    class="absolute top-1 right-1 p-0.5 rounded-full bg-slate-900/75 text-white hover:bg-rose-600 transition-colors"
                                    title="Batal pilih foto baru"
                                >
                                    <i data-lucide="x" class="w-3 h-3"></i>
                                </button>
                            </div>
                        </template>
                        <template x-if="!editPhotoPreview && activeItem.photo_url && !removePhoto">
                            <div class="relative w-14 h-14 rounded-xl overflow-hidden border border-slate-200 shadow-2xs flex-shrink-0">
                                <img :src="activeItem.photo_url" class="w-full h-full object-cover" />
                            </div>
                        </template>
                        <template x-if="!editPhotoPreview && (!activeItem.photo_url || removePhoto)">
                            <div class="w-14 h-14 rounded-xl border border-dashed border-slate-300 bg-white flex items-center justify-center flex-shrink-0 text-slate-400">
                                <i data-lucide="image-plus" class="w-5 h-5"></i>
                            </div>
                        </template>
                        <div class="flex-1 space-y-1.5">
                            <input
                                type="file"
                                name="photo"
                                x-ref="editPhotoInput"
                                accept="image/png,image/jpeg,image/webp,image/jpg"
                                @change="const file = $event.target.files[0]; if(file) { editPhotoPreview = URL.createObjectURL(file); removePhoto = false; }"
                                class="block w-full text-xs text-slate-600 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer"
                            />
                            <template x-if="activeItem.photo_url">
                                <label class="inline-flex items-center gap-1.5 text-[11px] text-rose-600 font-medium cursor-pointer">
                                    <input type="checkbox" name="remove_photo" value="1" x-model="removePhoto" class="rounded text-rose-600 focus:ring-rose-500" />
                                    <span>Hapus foto saat ini</span>
                                </label>
                            </template>
                        </div>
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
                    <button type="button" @click="editModalOpen = false" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Lightbox / Pratinjau Foto Resolusi Penuh -->
    <div x-cloak x-show="previewModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/70 backdrop-blur-xs">
        <div class="w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                <div>
                    <h3 class="text-sm font-bold text-slate-900" x-text="previewItem.name"></h3>
                    <p class="text-[11px] font-mono text-slate-500" x-text="previewItem.scientific_name || previewItem.category"></p>
                </div>
                <button type="button" @click="previewModalOpen = false" class="text-slate-400 hover:text-slate-600 cursor-pointer text-base">✕</button>
            </div>
            <div class="p-4 bg-slate-950 flex items-center justify-center min-h-64 max-h-[70vh]">
                <img :src="previewItem.photo_url" :alt="previewItem.name" class="max-h-[60vh] w-auto max-w-full object-contain rounded-lg shadow" />
            </div>
            <div class="p-4 text-xs text-slate-600 border-t border-slate-100 bg-white">
                <p class="font-medium text-slate-800" x-text="previewItem.description || ('Spesimen varietas komoditas ' + (previewItem.category || 'pertanian'))"></p>
            </div>
        </div>
    </div>
</div>
@endsection
