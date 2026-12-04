@extends('layouts.app')

@section('content')
@php
    $initialAssignTarget = null;
    if (old('assign_mode') !== null && old('device_id') && old('media_slot')) {
        $oldDev = $devices->firstWhere('id', (int) old('device_id'));
        $slotNum = (int) old('media_slot');
        $slotPos = match ($slotNum) {
            1 => 'Laci Kiri',
            2 => 'Laci Tengah',
            3 => 'Laci Kanan',
            default => '',
        };
        if ($oldDev) {
            $initialAssignTarget = [
                'device_id' => (int) $oldDev->id,
                'school_id' => (int) $oldDev->school_id,
                'device_code' => (string) $oldDev->code,
                'device_name' => (string) $oldDev->name,
                'media_slot' => $slotNum,
                'slot_title' => "Media {$slotNum} ({$slotPos})",
                'current_media_id' => null,
                'current_media_name' => null,
            ];
        }
    }
    $hasFormValidationError = $errors->any() && old('assign_mode') === null;
    $hasAssignValidationError = $errors->any() && old('assign_mode') !== null;
@endphp

<div
    class="space-y-6"
    x-data="{
        activeTab: @js($activeTab ?? 'placements'),
        detailModalOpen: false,
        detailPlot: null,
        createModalOpen: @js($hasFormValidationError || request()->boolean('create')),
        formModalMode: @js(old('_form_mode', 'create')),
        assignModalOpen: @js($hasAssignValidationError),
        assignTarget: @js($initialAssignTarget),
        switchTab(tab) {
            this.activeTab = tab;
        },
        openDetail(payload) {
            this.detailPlot = payload;
            this.detailModalOpen = true;
        },
        closeDetail() {
            this.detailModalOpen = false;
        },
        openCreateModal(prefill = null) {
            this.formModalMode = 'create';
            this.$dispatch('media-form-reset', {
                mode: 'create',
                action: '{{ route('media.store') }}',
                name: prefill?.name || '',
                soil_type_id: prefill?.soil_type_id || '',
                planted_at: prefill?.planted_at || '',
                plant: prefill?.plant || 'Cabai Merah Keriting'
            });
            this.createModalOpen = true;
        },
        openEditModal(payload) {
            if (!payload) return;
            this.formModalMode = 'edit';
            this.$dispatch('media-form-reset', {
                mode: 'edit',
                action: payload.update_url,
                name: payload.name || '',
                soil_type_id: payload.soil_type_id || '',
                planted_at: payload.planted_at || '',
                plants: Array.isArray(payload.plants) ? payload.plants : []
            });
            this.createModalOpen = true;
        },
        closeCreateModal() {
            this.createModalOpen = false;
        },
        openAssignModal(payload) {
            if (!payload) return;
            this.assignTarget = payload;
            this.$dispatch('assign-modal-reset', payload);
            this.assignModalOpen = true;
        },
        closeAssignModal() {
            this.assignModalOpen = false;
        }
    }"
    @keydown.escape.window="closeDetail()"
>
    <!-- Page Header (Unboxed, Bitanic Standard) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <x-breadcrumb :items="[
                ['label' => \App\Support\BreadcrumbGroup::for('agronomy')],
                ['label' => 'Media Tanam'],
            ]" />
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight font-sans">
                Media Tanam
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Penempatan media tanam ke 3 laci Trainer Kit serta pengelolaan racikan tanah &amp; komoditas ATPH 4.0
            </p>
        </div>

        @can('manage', \App\Models\Media::class)
            <div class="flex items-center gap-2.5 shrink-0">
                <button
                    type="button"
                    @click="openCreateModal()"
                    class="px-4 py-2 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white text-xs font-semibold shadow-xs transition-colors flex items-center gap-2 cursor-pointer"
                >
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah Media Tanam</span>
                </button>
            </div>
        @endcan
    </div>

    {{-- Segmented Navigation Tabs (matching /modules pattern) --}}
    <div class="flex items-center justify-between border-b border-slate-200/90 gap-4">
        <div class="flex items-center gap-2 overflow-x-auto">
            <button
                type="button"
                @click="switchTab('placements')"
                :class="activeTab === 'placements' ? 'text-emerald-700 border-b-2 border-emerald-600' : 'text-slate-500 hover:text-slate-800'"
                class="pb-3 px-3 text-xs font-bold transition-all relative flex items-center gap-2 whitespace-nowrap cursor-pointer"
            >
                <i data-lucide="layout-grid" class="w-4 h-4"></i>
                <span>Penempatan Trainer Kit (3 Laci)</span>
                <span
                    :class="activeTab === 'placements' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600'"
                    class="px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums"
                >
                    {{ $deviceCards->count() }} Unit
                </span>
            </button>

            <button
                type="button"
                @click="switchTab('catalog')"
                :class="activeTab === 'catalog' ? 'text-emerald-700 border-b-2 border-emerald-600' : 'text-slate-500 hover:text-slate-800'"
                class="pb-3 px-3 text-xs font-bold transition-all relative flex items-center gap-2 whitespace-nowrap cursor-pointer"
            >
                <i data-lucide="sprout" class="w-4 h-4"></i>
                <span>Racikan &amp; Arsip Siklus</span>
                <span
                    :class="activeTab === 'catalog' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600'"
                    class="px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums"
                >
                    {{ $totalMediaCatalogCount ?? $medias->total() }}
                </span>
            </button>
        </div>
    </div>

    <!-- TAB 1: Penempatan Trainer Kit (3 Laci) -->
    <div x-show="activeTab === 'placements'" x-cloak>
        @include('pages.media.partials._placements_tab')
    </div>

    <!-- TAB 2: Racikan & Arsip Siklus -->
    <div x-show="activeTab === 'catalog'" x-cloak>
        <turbo-frame id="media_table" target="_top" class="block space-y-4">
            <div
                class="bg-white border border-slate-200 rounded-xl p-3 flex flex-col xl:flex-row xl:items-center justify-between gap-3"
                x-data="{
                    search: @js($search ?? ''),
                    isSearching: false
                }"
                @turbo:submit-start.window="if ($event.detail?.form?.id === 'media-filter-form') isSearching = true"
                @turbo:submit-end.window="if ($event.detail?.form?.id === 'media-filter-form') isSearching = false"
            >
                <form
                    id="media-filter-form"
                    method="GET"
                    action="{{ route('media.index') }}"
                    data-turbo-frame="media_table"
                    data-turbo-action="replace"
                    class="w-full flex-1 flex flex-col lg:flex-row lg:flex-wrap gap-3"
                >
                    <input type="hidden" name="tab" value="catalog">

                    <div class="relative flex-1 min-w-52">
                        <i data-lucide="search" x-show="!isSearching" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <svg x-show="isSearching" x-cloak class="w-4 h-4 text-emerald-600 animate-spin absolute left-3 top-1/2 -translate-y-1/2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <input
                            type="text"
                            name="q"
                            x-model="search"
                            @input.debounce.450ms="$el.form.requestSubmit()"
                            value="{{ $search }}"
                            placeholder="Cari nama media atau tanaman..."
                            class="w-full pl-9 pr-8 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26]"
                        />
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

                    @if($isSuperuser)
                        <div class="lg:w-44">
                            <select
                                name="school_id"
                                onchange="this.form.requestSubmit()"
                                class="w-full text-xs bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-700 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26] cursor-pointer"
                            >
                                <option value="">Semua Sekolah</option>
                                @foreach($schools as $sch)
                                    <option value="{{ $sch->id }}" {{ (string) $selectedSchoolId === (string) $sch->id ? 'selected' : '' }}>
                                        {{ $sch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="lg:w-40">
                        <select
                            name="status"
                            onchange="this.form.requestSubmit()"
                            class="w-full text-xs bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-700 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26] cursor-pointer"
                        >
                            <option value="active" {{ ($statusFilter ?? 'active') === 'active' ? 'selected' : '' }}>Siklus Aktif</option>
                            <option value="harvested" {{ ($statusFilter ?? 'active') === 'harvested' ? 'selected' : '' }}>Arsip Panen / Selesai</option>
                            <option value="all" {{ ($statusFilter ?? 'active') === 'all' ? 'selected' : '' }}>Semua Siklus</option>
                        </select>
                    </div>

                    <div class="lg:w-48">
                        <select
                            name="placement"
                            onchange="this.form.requestSubmit()"
                            class="w-full text-xs bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-700 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26] cursor-pointer"
                        >
                            <option value="">Semua Status Penempatan</option>
                            <option value="available" {{ ($placementFilter ?? '') === 'available' ? 'selected' : '' }}>Belum Terpasang (Tersedia)</option>
                            <option value="assigned" {{ ($placementFilter ?? '') === 'assigned' ? 'selected' : '' }}>Terpasang di Trainer Kit</option>
                        </select>
                    </div>

                    <div class="lg:w-48">
                        <select
                            name="device_id"
                            onchange="this.form.requestSubmit()"
                            class="w-full text-xs bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-700 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26] cursor-pointer"
                        >
                            <option value="">Semua Stasiun IoT</option>
                            @foreach($devices as $dev)
                                <option value="{{ $dev->id }}" {{ (string) $deviceIdFilter === (string) $dev->id ? 'selected' : '' }}>
                                    {{ $dev->code }} ({{ $dev->name }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>

                <div class="flex items-center justify-between xl:justify-end gap-3 shrink-0">
                    @if(!empty($search) || !empty($deviceIdFilter) || !empty($scheduleIdFilter) || !empty($slotFilter) || !empty($placementFilter) || (($statusFilter ?? 'active') !== 'active') || ($isSuperuser && !empty($selectedSchoolId)))
                        <a
                            href="{{ route('media.index', ['tab' => 'catalog']) }}"
                            data-turbo-frame="media_table"
                            data-turbo-action="replace"
                            class="text-xs text-slate-500 hover:text-slate-800 font-medium px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200/70 transition-colors whitespace-nowrap"
                        >
                            Reset Filter
                        </a>
                    @endif
                    <div class="text-xs text-slate-500 font-tabular">
                        Total: <span class="font-bold text-slate-800">{{ $medias->total() }}</span> Media
                    </div>
                </div>
            </div>

            <!-- Media Table Card -->
            <div class="bg-white border border-slate-200/80 rounded-2xl shadow-2xs overflow-hidden">
                @if($medias->isEmpty())
                    <div class="py-16 px-6 text-center space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-100 flex items-center justify-center mx-auto text-emerald-700">
                            <i data-lucide="sprout" class="w-6 h-6"></i>
                        </div>
                        <div class="space-y-1">
                            <h3 class="text-sm font-bold text-slate-800">Tidak ada media tanam</h3>
                            <p class="text-xs text-slate-500 max-w-md mx-auto">
                                @if(!empty($search) || !empty($deviceIdFilter) || !empty($placementFilter))
                                    Tidak ada media yang cocok dengan kriteria filter Anda. Coba atur ulang filter pencarian.
                                @else
                                    Belum ada racikan media tanam yang didaftarkan. Tambahkan media tanam (tanah + 1 tanaman) untuk siap dipasang ke laci Trainer Kit.
                                @endif
                            </p>
                        </div>
                        @can('manage', \App\Models\Media::class)
                            <div class="pt-2">
                                <button
                                    type="button"
                                    @click="openCreateModal()"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer"
                                >
                                    <i data-lucide="plus" class="w-4 h-4"></i>
                                    <span>Tambah Media Tanam</span>
                                </button>
                            </div>
                        @endcan
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-slate-700">
                            <thead class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold text-[11px] uppercase tracking-wider">
                                <tr>
                                    <th class="px-5 py-3.5">Media Tanam &amp; Substrat (Jenis Tanah)</th>
                                    @if($isSuperuser && empty($selectedSchoolId))
                                        <th class="px-5 py-3.5">Sekolah</th>
                                    @endif
                                    <th class="px-5 py-3.5">Penempatan Laci</th>
                                    <th class="px-5 py-3.5">Komoditas Tanaman &amp; Evaluasi</th>
                                    <th class="px-5 py-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($medias as $media)
                                    @php
                                        $displayedConditions = $media->live_conditions ?? $media->plants_condition ?? [];
                                        $isLiveEvaluation = $media->live_conditions !== null;
                                        $isActiveMonitoring = in_array((int) $media->id, $activeMonitoringMediaIds ?? [], true);
                                        $latestReading = $media->device?->latestReading;

                                        $conditionByPlant = [];
                                        foreach ($displayedConditions as $cond) {
                                            $key = mb_strtolower(trim((string) ($cond['tanaman'] ?? '')), 'UTF-8');
                                            if ($key !== '') {
                                                $conditionByPlant[$key] = $cond;
                                            }
                                        }

                                        $detailPayload = [
                                            'id' => $media->id,
                                            'name' => $media->name,
                                            'school_name' => $media->school?->name,
                                            'soil_name' => $media->soilType?->name,
                                            'soil_is_global' => (bool) ($media->soilType?->is_global ?? false),
                                            'soil_ph' => ($media->soilType && $media->soilType->ideal_ph_min !== null)
                                                ? number_format((float) $media->soilType->ideal_ph_min, 1).'–'.number_format((float) $media->soilType->ideal_ph_max, 1)
                                                : null,
                                            'soil_moisture' => ($media->soilType && $media->soilType->ideal_moisture_min !== null)
                                                ? number_format((float) $media->soilType->ideal_moisture_min, 0).'–'.number_format((float) $media->soilType->ideal_moisture_max, 0).'%'
                                                : null,
                                            'soil_ec' => ($media->soilType && $media->soilType->ideal_ec_min !== null)
                                                ? number_format((float) $media->soilType->ideal_ec_min, 0).'–'.number_format((float) $media->soilType->ideal_ec_max, 0).' µS/cm'
                                                : null,
                                            'schedule_title' => $media->activitySchedule?->title,
                                            'schedule_classroom' => $media->activitySchedule?->classroom?->name,
                                            'device_code' => $media->device?->code,
                                            'device_name' => $media->device?->name,
                                            'is_active_monitoring' => $isActiveMonitoring,
                                            'is_live' => $isLiveEvaluation,
                                            'reading_time' => $latestReading?->recorded_at?->diffForHumans(),
                                            'reading' => $latestReading ? [
                                                'ph' => $latestReading->ph !== null ? number_format((float) $latestReading->ph, 1) : '—',
                                                'humidity' => $latestReading->humidity !== null ? number_format((float) $latestReading->humidity, 1).'%' : '—',
                                                'temperature' => $latestReading->temperature !== null ? number_format((float) $latestReading->temperature, 1).'°C' : '—',
                                                'ec' => $latestReading->ec !== null ? number_format((float) $latestReading->ec, 0).' µS' : '—',
                                                'n' => $latestReading->nitrogen !== null ? number_format((float) $latestReading->nitrogen, 0) : '—',
                                                'p' => $latestReading->phosphorus !== null ? number_format((float) $latestReading->phosphorus, 0) : '—',
                                                'k' => $latestReading->potassium !== null ? number_format((float) $latestReading->potassium, 0) : '—',
                                            ] : null,
                                            'conditions' => $displayedConditions,
                                            'soil_type_id' => $media->soil_type_id ? (string) $media->soil_type_id : '',
                                            'crop_type_id' => $media->crop_type_id ? (string) $media->crop_type_id : '',
                                            'planted_at' => $media->planted_at?->format('Y-m-d') ?? '',
                                            'plants' => $media->primary_plant_name ? [$media->primary_plant_name] : array_values($media->plants ?? []),
                                            'update_url' => route('media.update', $media->id),
                                            'edit_url' => route('media.edit', $media->id),
                                            'monitoring_url' => $media->device_id ? route('iot.index', array_filter(['device_id' => $media->device_id, 'media_slot' => $media->media_slot, 'school_id' => $isSuperuser ? $media->school_id : null])) : null,
                                        ];
                                    @endphp
                                    <tr class="hover:bg-slate-50/70 transition-colors align-top">
                                        <!-- Kolom 1: Media & Substrat -->
                                        <td class="px-5 py-4 space-y-1.5">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <div class="font-bold text-slate-900 text-sm tracking-tight">{{ $media->name }}</div>
                                                @if($media->status === 'harvested')
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                                        <i data-lucide="archive" class="w-3 h-3"></i>
                                                        <span>Panen{{ $media->harvested_at ? ' · '.$media->harvested_at->translatedFormat('d M Y') : '' }}</span>
                                                    </span>
                                                @endif
                                            </div>

                                            <div class="flex flex-wrap items-center gap-1.5">
                                                @if($media->soilType)
                                                    @if($media->soilType->is_global)
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200/80">
                                                            <i data-lucide="shield-check" class="w-3 h-3 text-emerald-600"></i>
                                                            {{ $media->soilType->name }}
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-indigo-50 text-indigo-800 border border-indigo-200/80">
                                                            <i data-lucide="flask-conical" class="w-3 h-3 text-indigo-600"></i>
                                                            {{ $media->soilType->name }}
                                                        </span>
                                                    @endif
                                                @else
                                                    <span class="text-[11px] text-slate-400 italic">Tanpa acuan khusus tanah</span>
                                                @endif
                                            </div>

                                            <div class="text-[10px] text-slate-400 font-tabular">
                                                Dibuat: {{ $media->created_at?->translatedFormat('d M Y, H:i') ?? '—' }}
                                            </div>
                                        </td>

                                        @if($isSuperuser && empty($selectedSchoolId))
                                            <td class="px-5 py-4">
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                                    <i data-lucide="building-2" class="w-3 h-3 text-slate-500"></i>
                                                    {{ $media->school?->name ?? 'Tenant Sekolah' }}
                                                </span>
                                            </td>
                                        @endif

                                        <!-- Kolom 2: Penempatan Saat Ini -->
                                        <td class="px-5 py-4">
                                            @if($media->device)
                                                <div class="space-y-1.5">
                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                        <span class="w-2 h-2 rounded-full shrink-0 {{ $media->device->is_active ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                                                        <span class="font-mono text-slate-900 font-bold text-xs">{{ $media->device->code }}</span>
                                                        @if($media->media_slot)
                                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider bg-sky-50 text-sky-800 border border-sky-200">
                                                                Media {{ $media->media_slot }}
                                                            </span>
                                                        @endif
                                                        @if($isActiveMonitoring)
                                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                                Aktif di Monitoring
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="text-[11px] text-slate-600">
                                                        {{ $media->device->name }}{{ $media->device->bench_location ? ' · '.$media->device->bench_location : '' }}
                                                    </div>
                                                    <div class="flex items-center gap-1.5 pt-0.5 flex-wrap">
                                                        <a
                                                            href="{{ route('iot.index', array_filter(['device_id' => $media->device_id, 'media_slot' => $media->media_slot, 'school_id' => $isSuperuser ? $media->school_id : null])) }}"
                                                            data-turbo-frame="_top"
                                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 hover:bg-emerald-50 text-slate-600 hover:text-emerald-800 border border-slate-200 hover:border-emerald-200 text-[10px] font-semibold transition-colors"
                                                        >
                                                            <i data-lucide="gauge" class="w-2.5 h-2.5"></i>
                                                            <span>Monitoring</span>
                                                        </a>
                                                        <a
                                                            href="{{ route('analytics.index', array_filter(['device_id' => $media->device_id, 'media_slot' => $media->media_slot, 'school_id' => $isSuperuser ? $media->school_id : null])) }}"
                                                            data-turbo-frame="_top"
                                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 hover:bg-emerald-50 text-slate-600 hover:text-emerald-800 border border-slate-200 hover:border-emerald-200 text-[10px] font-semibold transition-colors"
                                                        >
                                                            <i data-lucide="line-chart" class="w-2.5 h-2.5"></i>
                                                            <span>Analitik</span>
                                                        </a>
                                                    </div>
                                                </div>
                                            @else
                                                <div class="space-y-1">
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                                        Belum Dipasang (Tersedia)
                                                    </span>
                                                    <div class="text-[10px] text-slate-400">
                                                        Dapat dipasang lewat tab <strong>Penempatan Trainer Kit</strong>.
                                                    </div>
                                                </div>
                                            @endif
                                        </td>

                                        <!-- Kolom 3: Komoditas Tanaman & Evaluasi -->
                                        <td class="px-5 py-4">
                                            @php
                                                $primaryPlantLabel = $media->primary_plant_name;
                                                $cond = $primaryPlantLabel
                                                    ? ($conditionByPlant[mb_strtolower(trim($primaryPlantLabel), 'UTF-8')] ?? ($displayedConditions[0] ?? null))
                                                    : ($displayedConditions[0] ?? null);
                                                $evalStatus = $cond['status'] ?? 'pending';
                                                $chipClasses = match ($evalStatus) {
                                                    'optimal' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
                                                    'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
                                                    'critical' => 'bg-rose-50 border-rose-200 text-rose-900',
                                                    default => 'bg-slate-50 border-slate-200 text-slate-700',
                                                };
                                                $dotClass = match ($evalStatus) {
                                                    'optimal' => 'bg-emerald-500',
                                                    'warning' => 'bg-amber-500',
                                                    'critical' => 'bg-rose-500',
                                                    default => 'bg-slate-400',
                                                };
                                                $statusLabel = match ($evalStatus) {
                                                    'optimal' => 'Optimal',
                                                    'warning' => 'Perhatian',
                                                    'critical' => 'Kritis',
                                                    default => 'Pending',
                                                };
                                            @endphp
                                            <div class="flex flex-wrap gap-1.5 max-w-md">
                                                @if($primaryPlantLabel)
                                                    <span
                                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-medium {{ $chipClasses }}"
                                                        title="{{ $cond['kondisi'] ?? 'Klik Detail untuk informasi acuan' }}"
                                                    >
                                                        <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $dotClass }}"></span>
                                                        <span>{{ $primaryPlantLabel }}</span>
                                                        <span class="text-[9px] font-semibold uppercase tracking-wider opacity-75">· {{ $statusLabel }}</span>
                                                    </span>
                                                @else
                                                    <span
                                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-medium {{ $chipClasses }}"
                                                        title="{{ $cond['kondisi'] ?? 'Mode Uji Substrat (Tanpa Tanaman)' }}"
                                                    >
                                                        <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $dotClass }}"></span>
                                                        <span>Uji Substrat (Tanpa Tanaman)</span>
                                                        <span class="text-[9px] font-semibold uppercase tracking-wider opacity-75">· {{ $statusLabel }}</span>
                                                    </span>
                                                @endif
                                            </div>
                                            @if(!empty($displayedConditions))
                                                <div class="mt-2 flex items-center gap-2 text-[10px] text-slate-400">
                                                    <span>{{ $isLiveEvaluation ? 'Evaluasi Live Sensor' : 'Estimasi / Acuan Standar' }}</span>
                                                    <span>·</span>
                                                    <button
                                                        type="button"
                                                        @click="openDetail(@js($detailPayload))"
                                                        class="text-emerald-700 hover:text-emerald-900 font-semibold hover:underline cursor-pointer"
                                                    >
                                                        Lihat detail evaluasi
                                                    </button>
                                                </div>
                                            @endif
                                        </td>

                                        <!-- Kolom 4: Aksi -->
                                        <td class="px-5 py-4 text-right">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <button
                                                    type="button"
                                                    @click="openDetail(@js($detailPayload))"
                                                    class="p-2 rounded-xl border border-slate-200 bg-white text-slate-600 hover:text-sky-700 hover:border-sky-300 hover:bg-sky-50/50 transition-colors shadow-2xs cursor-pointer"
                                                    title="Lihat detail evaluasi agronomi"
                                                    aria-label="Detail {{ $media->name }}"
                                                >
                                                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                                </button>

                                                @can('manage', $media)
                                                    @if($media->status === 'harvested')
                                                        <button
                                                            type="button"
                                                            @click="openCreateModal({
                                                                name: @js($media->name . ' (Siklus Baru)'),
                                                                soil_type_id: @js($media->soil_type_id ? (string) $media->soil_type_id : ''),
                                                                planted_at: @js(now()->format('Y-m-d')),
                                                                plant: @js(!empty($media->plants) ? (string) $media->plants[0] : 'Cabai Merah Keriting')
                                                            })"
                                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-[11px] font-semibold transition-colors shadow-2xs cursor-pointer"
                                                            title="Buat siklus tanam baru dengan racikan tanah & tanaman yang sama"
                                                        >
                                                            <i data-lucide="rotate-cw" class="w-3 h-3"></i>
                                                            <span>Tanam Ulang</span>
                                                        </button>
                                                    @else
                                                        <button
                                                            type="button"
                                                            @click="openEditModal(@js($detailPayload))"
                                                            class="p-2 rounded-xl border border-slate-200 bg-white text-slate-600 hover:text-emerald-700 hover:border-emerald-300 hover:bg-emerald-50/50 transition-colors shadow-2xs cursor-pointer"
                                                            title="Edit media tanam"
                                                            aria-label="Edit {{ $media->name }}"
                                                        >
                                                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                                        </button>
                                                    @endif

                                                    <button
                                                        type="button"
                                                        @click="$dispatch('open-confirm-modal', {
                                                            actionUrl: '{{ route('media.destroy', $media->id) }}',
                                                            method: 'DELETE',
                                                            theme: 'danger',
                                                            countdown: 5,
                                                            title: 'Hapus Media Tanam',
                                                            badge: 'Tindakan Permanen',
                                                            itemName: '{{ $media->name }}',
                                                            itemDetails: 'Media tanam ini akan dihapus secara permanen dari daftar sekolah.',
                                                            confirmText: 'Ya, Hapus Permanen Sekarang'
                                                        })"
                                                        class="p-2 rounded-xl border border-slate-200 bg-white text-slate-400 hover:text-rose-600 hover:border-rose-200 hover:bg-rose-50/50 transition-colors shadow-2xs cursor-pointer"
                                                        title="Hapus media"
                                                        aria-label="Hapus {{ $media->name }}"
                                                    >
                                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                    </button>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="p-4 border-t border-slate-100">
                        <x-table-pagination :paginator="$medias" />
                    </div>
                @endif
            </div>
        </turbo-frame>
    </div>

    <!-- Detail Evaluasi Agronomi Modal -->
    <div
        x-show="detailModalOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-5 bg-slate-900/50 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
        @click.self="closeDetail()"
    >
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-3xl max-h-[calc(100vh-2rem)] flex flex-col overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-start justify-between gap-4 bg-slate-50/70 shrink-0">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="text-base font-bold text-slate-900 truncate" x-text="detailPlot?.name || 'Detail Media Tanam'"></h3>
                        <template x-if="detailPlot?.is_active_monitoring">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                Aktif di Monitoring
                            </span>
                        </template>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500 mt-1">
                        <template x-if="detailPlot?.soil_name">
                            <span>Substrat: <strong class="text-slate-700" x-text="detailPlot.soil_name"></strong></span>
                        </template>
                        <template x-if="detailPlot?.device_code">
                            <span>Stasiun: <strong class="font-mono text-slate-700" x-text="detailPlot.device_code + ' (' + (detailPlot.device_name || '') + ')'"></strong></span>
                        </template>
                    </div>
                </div>
                <button
                    type="button"
                    @click="closeDetail()"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-200/70 transition-colors cursor-pointer"
                    aria-label="Tutup modal detail"
                >
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="p-5 overflow-y-auto space-y-5 flex-1">
                <!-- Acuan Substrat Tanah -->
                <template x-if="detailPlot?.soil_ph || detailPlot?.soil_moisture || detailPlot?.soil_ec">
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs">
                        <span class="font-semibold text-slate-700" x-text="(detailPlot.soil_is_global ? 'Standar Nasional: ' : 'Racikan Sekolah: ') + (detailPlot.soil_name || '')"></span>
                        <template x-if="detailPlot.soil_ph">
                            <span class="font-tabular text-slate-600">pH <strong class="text-slate-900" x-text="detailPlot.soil_ph"></strong></span>
                        </template>
                        <template x-if="detailPlot.soil_moisture">
                            <span class="font-tabular text-slate-600">Lengas <strong class="text-slate-900" x-text="detailPlot.soil_moisture"></strong></span>
                        </template>
                        <template x-if="detailPlot.soil_ec">
                            <span class="font-tabular text-slate-600">EC <strong class="text-slate-900" x-text="detailPlot.soil_ec"></strong></span>
                        </template>
                    </div>
                </template>

                <!-- Pembacaan Sensor Terakhir -->
                <template x-if="detailPlot?.reading">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-slate-800">Pembacaan Sensor Terakhir</span>
                            <span class="text-[11px] text-slate-500 font-tabular" x-text="detailPlot.reading_time ? 'Update ' + detailPlot.reading_time : ''"></span>
                        </div>
                        <div class="grid grid-cols-3 sm:grid-cols-7 gap-2">
                            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 text-center">
                                <div class="text-[10px] text-slate-500">pH</div>
                                <div class="text-xs font-bold text-slate-900 font-tabular mt-0.5" x-text="detailPlot.reading.ph"></div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 text-center">
                                <div class="text-[10px] text-slate-500">Lengas</div>
                                <div class="text-xs font-bold text-slate-900 font-tabular mt-0.5" x-text="detailPlot.reading.humidity"></div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 text-center">
                                <div class="text-[10px] text-slate-500">Suhu</div>
                                <div class="text-xs font-bold text-slate-900 font-tabular mt-0.5" x-text="detailPlot.reading.temperature"></div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 text-center">
                                <div class="text-[10px] text-slate-500">EC</div>
                                <div class="text-xs font-bold text-slate-900 font-tabular mt-0.5" x-text="detailPlot.reading.ec"></div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 text-center">
                                <div class="text-[10px] text-slate-500">N</div>
                                <div class="text-xs font-bold text-slate-900 font-tabular mt-0.5" x-text="detailPlot.reading.n"></div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 text-center">
                                <div class="text-[10px] text-slate-500">P</div>
                                <div class="text-xs font-bold text-slate-900 font-tabular mt-0.5" x-text="detailPlot.reading.p"></div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 text-center">
                                <div class="text-[10px] text-slate-500">K</div>
                                <div class="text-xs font-bold text-slate-900 font-tabular mt-0.5" x-text="detailPlot.reading.k"></div>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Evaluasi Kesesuaian Komoditas -->
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-800">Evaluasi Kesesuaian Komoditas</span>
                        <span class="text-[11px] text-slate-500" x-text="detailPlot?.is_live ? 'Sumber: Telemetri Sensor Live' : 'Sumber: Acuan Standar'"></span>
                    </div>

                    <template x-if="!detailPlot?.conditions || detailPlot.conditions.length === 0">
                        <p class="text-xs text-slate-400 italic">Belum ada data evaluasi komoditas untuk media tanam ini.</p>
                    </template>

                    <div class="space-y-2.5">
                        <template x-for="(cond, idx) in (detailPlot?.conditions || [])" :key="idx">
                            <div
                                :class="{
                                    'bg-emerald-50/70 border-emerald-200 text-emerald-950': cond.status === 'optimal',
                                    'bg-amber-50/70 border-amber-200 text-amber-950': cond.status === 'warning',
                                    'bg-rose-50/70 border-rose-200 text-rose-950': cond.status === 'critical',
                                    'bg-slate-50 border-slate-200 text-slate-800': !['optimal', 'warning', 'critical'].includes(cond.status)
                                }"
                                class="p-3.5 rounded-xl border space-y-1.5"
                            >
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <div class="flex items-center gap-2 font-bold text-xs">
                                        <span
                                            :class="{
                                                'bg-emerald-500': cond.status === 'optimal',
                                                'bg-amber-500': cond.status === 'warning',
                                                'bg-rose-500': cond.status === 'critical',
                                                'bg-slate-400': !['optimal', 'warning', 'critical'].includes(cond.status)
                                            }"
                                            class="w-2 h-2 rounded-full shrink-0"
                                        ></span>
                                        <span x-text="cond.tanaman || 'Tanaman'"></span>
                                    </div>
                                    <div class="flex items-center gap-2 text-[10px]">
                                        <template x-if="cond.sumber_acuan">
                                            <span class="px-2 py-0.5 rounded bg-white/80 border border-slate-200/70 text-slate-600 font-medium" x-text="cond.sumber_acuan"></span>
                                        </template>
                                        <span class="font-mono uppercase font-bold opacity-80" x-text="cond.status || 'pending'"></span>
                                    </div>
                                </div>
                                <p class="text-xs leading-relaxed opacity-90" x-text="cond.kondisi || '—'"></p>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/60 flex items-center justify-between gap-2 shrink-0">
                <div class="flex items-center gap-2">
                    <template x-if="detailPlot?.monitoring_url">
                        <a
                            :href="detailPlot.monitoring_url"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-emerald-50 text-xs font-semibold text-slate-700 hover:text-emerald-800 transition-colors"
                        >
                            <span>Buka Monitoring</span>
                        </a>
                    </template>
                    @can('manage', \App\Models\Media::class)
                        <template x-if="detailPlot?.update_url">
                            <button
                                type="button"
                                @click="const p = detailPlot; closeDetail(); openEditModal(p);"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition-colors cursor-pointer"
                            >
                                <span>Edit Media</span>
                            </button>
                        </template>
                    @endcan
                </div>
                <button
                    type="button"
                    @click="closeDetail()"
                    class="px-4 py-1.5 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white text-xs font-semibold transition-colors cursor-pointer"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>

    @can('manage', \App\Models\Media::class)
        <!-- Modal Tambah / Edit Media Tanam (Backdrop Locked) -->
        <div
            x-show="createModalOpen"
            x-cloak
            x-transition.opacity.duration.150ms
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-[1px]"
            role="dialog"
            aria-modal="true"
            aria-labelledby="create-media-modal-title"
        >
            <div class="fixed inset-0"></div>

            <div class="relative w-full max-w-4xl max-h-[90vh] bg-white rounded-2xl border border-slate-200 shadow-2xl flex flex-col overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-start justify-between gap-3 shrink-0 bg-slate-50/70">
                    <div>
                        <h3
                            id="create-media-modal-title"
                            class="text-base font-bold text-slate-900"
                            x-text="formModalMode === 'edit' ? 'Edit Media Tanam' : 'Tambah Media Tanam'"
                        >
                            Tambah Media Tanam
                        </h3>
                        <p
                            class="text-xs text-slate-500 mt-0.5"
                            x-text="formModalMode === 'edit'
                                ? 'Perbarui nama racikan media, jenis tanah/substrat, dan 1 komoditas tanaman utamanya.'
                                : 'Buat kombinasi jenis tanah/substrat dan 1 komoditas tanaman utama agar siap dipasangkan ke laci Trainer Kit.'"
                        >
                            Buat kombinasi jenis tanah/substrat dan 1 komoditas tanaman utama agar siap dipasangkan ke laci Trainer Kit.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="closeCreateModal()"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition-colors cursor-pointer"
                        title="Tutup"
                    >
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <div class="p-5 sm:p-6 overflow-y-auto flex-1">
                    @include('pages.media.partials._form', [
                        'mode' => 'create',
                        'inModal' => true,
                        'action' => route('media.store'),
                        'submitLabel' => 'Simpan Media Tanam',
                        'targetSchoolId' => $createTargetSchoolId,
                    ])
                </div>
            </div>
        </div>

        <!-- Modal Pasang / Ganti Media di Laci Trainer Kit -->
        @include('pages.media.partials._assign_modal')
    @endcan
</div>
@endsection
