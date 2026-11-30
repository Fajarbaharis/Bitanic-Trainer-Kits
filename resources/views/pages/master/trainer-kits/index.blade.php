@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    registerModalOpen: false,
    settingsModalOpen: false,
    registerTab: 'single',
    batchQuantity: 5,
    batchSaleModalOpen: false,
    batchBastModalOpen: false,
    selectionMode: null,
    selectedUnits: [],
    selectedUnitsData: [],
    activeSchoolId: null,
    activeSchoolName: '',
    defaultModelName: '{{ addslashes($trainerKitConfig['model_name']) }}',
    defaultHardwareRevision: '{{ addslashes($trainerKitConfig['hardware_revision']) }}',
    serialPrefix: '{{ addslashes($trainerKitConfig['serial_prefix']) }}',
    serialDigits: {{ $trainerKitConfig['serial_digits'] }},
    serialNumber: '{{ old('serial_number', $suggestedSerialNumber) }}',
    batchNumber: '{{ old('batch_number', $suggestedBatchNumber) }}',
    modelName: '{{ old('model_name', $trainerKitConfig['model_name']) }}',
    hardwareRevision: '{{ old('hardware_revision', $trainerKitConfig['hardware_revision']) }}',
    notes: '',
    toggleUnit(unit) {
        const idx = this.selectedUnits.indexOf(unit.id);
        if (idx > -1) {
            this.selectedUnits.splice(idx, 1);
            this.selectedUnitsData = this.selectedUnitsData.filter(u => u.id !== unit.id);
            if (this.selectedUnits.length === 0) {
                this.selectionMode = null;
                this.activeSchoolId = null;
                this.activeSchoolName = '';
            }
        } else {
            if (unit.status === 'registered') {
                if (this.selectionMode !== null && this.selectionMode !== 'sale') {
                    window.notify('warning', 'Anda sedang dalam mode pemilihan BAST Kolektif. Batalkan pilihan terlebih dahulu untuk memilih unit stok pabrik.');
                    return;
                }
                this.selectionMode = 'sale';
                this.selectedUnits.push(unit.id);
                this.selectedUnitsData.push(unit);
            } else if (unit.status === 'sold') {
                if (this.selectionMode !== null && this.selectionMode !== 'bast') {
                    window.notify('warning', 'Anda sedang dalam mode pemilihan Penjualan Kolektif. Batalkan pilihan terlebih dahulu untuk memilih unit BAST.');
                    return;
                }
                if (this.activeSchoolId !== null && this.activeSchoolId !== unit.school_id) {
                    window.notify('warning', 'BAST Kolektif hanya dapat dilakukan untuk unit dari sekolah yang sama (' + this.activeSchoolName + ').');
                    return;
                }
                this.selectionMode = 'bast';
                this.activeSchoolId = unit.school_id;
                this.activeSchoolName = unit.school_name;
                this.selectedUnits.push(unit.id);
                this.selectedUnitsData.push(unit);
            }
        }
    },
    clearSelection() {
        this.selectedUnits = [];
        this.selectedUnitsData = [];
        this.activeSchoolId = null;
        this.activeSchoolName = '';
        this.selectionMode = null;
    },
    existingSerials: @js($existingSerials ?? []),
    generateSerial() {
        const digits = this.serialDigits || 3;
        const max = Math.pow(10, digits) - 1;
        let candidate = '';
        let found = false;

        for (let i = 0; i < 50; i++) {
            const randNum = Math.floor(1 + Math.random() * max);
            const numStr = String(randNum).padStart(digits, '0');
            candidate = (this.serialPrefix || '') + numStr;

            if (!this.existingSerials.includes(candidate)) {
                found = true;
                break;
            }
        }

        if (found) {
            this.serialNumber = candidate;
        } else {
            // Fallback: jika nomor acak padat, pakai saran urutan sistem
            this.resetSerial();
        }
    },
    resetSerial() {
        this.serialNumber = '{{ $suggestedSerialNumber }}';
    },
    closeModal() {
        this.registerModalOpen = false;
        this.registerTab = 'single';
        this.batchQuantity = 5;
        this.resetSerial();
        this.batchNumber = '{{ $suggestedBatchNumber }}';
        this.modelName = this.defaultModelName;
        this.hardwareRevision = this.defaultHardwareRevision;
        this.notes = '';
    }
}">
    <!-- Breadcrumb & Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 font-medium mb-1">
                <span>Data Master</span>
                <span>/</span>
                <span class="text-slate-800 font-semibold">Master Serial &amp; Inventaris Trainer Kit</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                Inventaris Trainer Kit
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Kelola serial fisik, kepemilikan sekolah, unit operasional, serah terima (BAST), dan garansi hardware.
            </p>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center gap-2 shrink-0">
            <button
                type="button"
                @click="settingsModalOpen = true"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 hover:border-slate-300 shadow-xs transition-colors cursor-pointer"
                title="Atur Format Nomor Seri, Nama Model, dan Revisi Hardware Bawaan"
            >
                <i data-lucide="sliders-horizontal" class="w-4 h-4 text-slate-500"></i>
                <span>Pengaturan Format</span>
            </button>

            <button
                type="button"
                @click="registerModalOpen = true"
                class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold rounded-xl bg-[#0c3c26] text-white hover:bg-[#092d1c] shadow-xs shadow-[#0c3c26]/20 transition-colors cursor-pointer"
            >
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Daftarkan Unit</span>
            </button>
        </div>
    </div>

    <!-- Semantically Accurate KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3.5">
        <!-- 1. Total Unit Fisik -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-xs">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-xs font-medium">Total Unit Fisik</span>
                <i data-lucide="cpu" class="w-4 h-4 text-slate-400"></i>
            </div>
            <div class="text-xl sm:text-2xl font-bold text-slate-900 font-tabular">{{ number_format($totalCount) }}</div>
            <div class="text-[11px] text-slate-400 mt-1">Registri serial fisik pabrik</div>
        </div>

        <!-- 2. Stok Belum Terjual -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-xs">
            <div class="flex items-center justify-between text-slate-600 mb-2">
                <span class="text-xs font-medium">Stok Belum Terjual</span>
                <i data-lucide="package" class="w-4 h-4 text-slate-400"></i>
            </div>
            <div class="text-xl sm:text-2xl font-bold text-slate-700 font-tabular">{{ number_format($registeredStockCount) }}</div>
            <div class="text-[11px] text-slate-400 mt-1">Stok gudang belum terjual</div>
        </div>

        <!-- 3. Unit Milik Sekolah -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-xs">
            <div class="flex items-center justify-between text-blue-600 mb-2">
                <span class="text-xs font-medium">Unit Milik Sekolah</span>
                <i data-lucide="building-2" class="w-4 h-4 text-blue-500"></i>
            </div>
            <div class="text-xl sm:text-2xl font-bold text-blue-700 font-tabular">{{ number_format($schoolOwnedCount) }}</div>
            <div class="text-[11px] text-slate-400 mt-1">Kepemilikan komersial sekolah</div>
        </div>

        <!-- 4. Terhubung Unit Aktif -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-xs">
            <div class="flex items-center justify-between text-indigo-600 mb-2">
                <span class="text-xs font-medium">Terhubung Unit Aktif</span>
                <i data-lucide="layout-grid" class="w-4 h-4 text-indigo-500"></i>
            </div>
            <div class="text-xl sm:text-2xl font-bold text-indigo-700 font-tabular">{{ number_format($workstationLinkedCount) }}</div>
            <div class="text-[11px] text-slate-400 mt-1">Tersinkron ke armada IoT sekolah</div>
        </div>

        <!-- 5. Aktif Operasional -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-xs col-span-2 lg:col-span-1">
            <div class="flex items-center justify-between text-emerald-600 mb-2">
                <span class="text-xs font-medium">Aktif Operasional</span>
                <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500"></i>
            </div>
            <div class="text-xl sm:text-2xl font-bold text-emerald-700 font-tabular">{{ number_format($activatedCount) }}</div>
            <div class="text-[11px] text-slate-400 mt-1">Siap pembelajaran praktikum</div>
        </div>
    </div>


    <!-- Operational Filter Tabs -->
    <div class="flex items-center gap-1.5 border-b border-slate-200 overflow-x-auto pb-1">
        <a
            href="{{ route('master.trainer-kits.index', array_merge(request()->except('tab', 'page'), ['tab' => 'all'])) }}"
            title="Tampilkan seluruh inventaris unit fisik"
            class="px-4 py-2 text-xs font-semibold border-b-2 transition-colors whitespace-nowrap
                {{ ($tab ?? 'all') === 'all' ? 'border-[#0c3c26] text-[#0c3c26]' : 'border-transparent text-slate-500 hover:text-slate-800' }}"
        >
            Semua Unit ({{ $totalCount }})
        </a>
        <a
            href="{{ route('master.trainer-kits.index', array_merge(request()->except('tab', 'page'), ['tab' => 'factory_stock'])) }}"
            title="Unit di gudang pusat yang belum dialokasikan ke sekolah"
            class="px-4 py-2 text-xs font-semibold border-b-2 transition-colors whitespace-nowrap
                {{ ($tab ?? '') === 'factory_stock' ? 'border-[#0c3c26] text-[#0c3c26]' : 'border-transparent text-slate-500 hover:text-slate-800' }}"
        >
            Stok Pabrik ({{ $registeredStockCount }})
        </a>
        <a
            href="{{ route('master.trainer-kits.index', array_merge(request()->except('tab', 'page'), ['tab' => 'school_owned'])) }}"
            title="Unit yang telah terjual atau dialokasikan ke sekolah mitra"
            class="px-4 py-2 text-xs font-semibold border-b-2 transition-colors whitespace-nowrap
                {{ ($tab ?? '') === 'school_owned' ? 'border-[#0c3c26] text-[#0c3c26]' : 'border-transparent text-slate-500 hover:text-slate-800' }}"
        >
            Milik Sekolah ({{ $schoolOwnedCount }})
        </a>
        <a
            href="{{ route('master.trainer-kits.index', array_merge(request()->except('tab', 'page'), ['tab' => 'maintenance'])) }}"
            title="Unit yang sedang ditarik untuk servis atau perbaikan sensor"
            class="px-4 py-2 text-xs font-semibold border-b-2 transition-colors whitespace-nowrap
                {{ ($tab ?? '') === 'maintenance' ? 'border-[#0c3c26] text-[#0c3c26]' : 'border-transparent text-slate-500 hover:text-slate-800' }}"
        >
            Dalam Perawatan ({{ $lifecycleDistribution['maintenance'] ?? 0 }})
        </a>
        <a
            href="{{ route('master.trainer-kits.index', array_merge(request()->except('tab', 'page'), ['tab' => 'decommissioned'])) }}"
            title="Unit purna-tugas atau rusak permanen yang telah diarsipkan"
            class="px-4 py-2 text-xs font-semibold border-b-2 transition-colors whitespace-nowrap
                {{ ($tab ?? '') === 'decommissioned' ? 'border-[#0c3c26] text-[#0c3c26]' : 'border-transparent text-slate-500 hover:text-slate-800' }}"
        >
            Dipensiunkan ({{ $lifecycleDistribution['decommissioned'] ?? 0 }})
        </a>
    </div>

    <!-- Filter and Search Toolbar (Clean 3-Column Layout) -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-3.5 shadow-xs">
        <form
            method="GET"
            action="{{ route('master.trainer-kits.index') }}"
            data-turbo-frame="trainer_kits_table"
            data-turbo-action="advance"
            x-data="{
                search: '{{ addslashes($search ?? '') }}',
                isSearching: false
            }"
            @turbo:submit-start.window="isSearching = true"
            @turbo:submit-end.window="isSearching = false"
            class="grid grid-cols-1 sm:grid-cols-12 gap-3"
        >
            <input type="hidden" name="tab" value="{{ $tab }}">

            {{-- Kolom Pencarian Utama (Lebar & Leluasa) --}}
            <div class="relative sm:col-span-6">
                <i data-lucide="search" x-show="!isSearching" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                <svg x-show="isSearching" x-cloak class="w-4 h-4 text-emerald-600 animate-spin absolute left-3 top-1/2 -translate-y-1/2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <input
                    type="text"
                    name="search"
                    x-model="search"
                    @input.debounce.250ms="$el.form.requestSubmit()"
                    value="{{ $search }}"
                    placeholder="Cari nomor serial, model, nama sekolah, nomor BAST..."
                    class="w-full pl-9 pr-8 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26]"
                >
                <button
                    type="button"
                    x-show="search && search.length > 0"
                    x-cloak
                    @click="search = ''; $nextTick(() => { $el.form.requestSubmit(); })"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 p-0.5 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-200 transition-colors cursor-pointer"
                    title="Bersihkan pencarian"
                >
                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                </button>
            </div>

            {{-- Filter Sekolah Pemilik --}}
            <div class="sm:col-span-3">
                <select
                    name="school_id"
                    class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-700 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26] cursor-pointer"
                    onchange="this.form.requestSubmit()"
                >
                    <option value="">Semua Sekolah Pemilik</option>
                    @foreach($schools as $school)
                        <option value="{{ $school->id }}" {{ (string)$schoolId === (string)$school->id ? 'selected' : '' }}>
                            {{ $school->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Status Garansi --}}
            <div class="sm:col-span-3">
                <select
                    name="warranty_status"
                    class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-700 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26] cursor-pointer"
                    onchange="this.form.requestSubmit()"
                >
                    <option value="">Semua Status Garansi</option>
                    <option value="active" {{ $warrantyStatus === 'active' ? 'selected' : '' }}>Garansi Aktif</option>
                    <option value="expired" {{ $warrantyStatus === 'expired' ? 'selected' : '' }}>Garansi Kedaluwarsa</option>
                    <option value="not_recorded" {{ $warrantyStatus === 'not_recorded' ? 'selected' : '' }}>Garansi Belum Dicatat</option>
                </select>
            </div>
        </form>
    </div>

    <!-- Batch Action Floating Bar: Penjualan Kolektif ATAU BAST Kolektif -->
    <div
        x-show="selectedUnits.length > 0"
        x-cloak
        x-transition
        :class="selectionMode === 'sale' ? 'bg-blue-50 border-blue-200 text-blue-900' : 'bg-amber-50 border-amber-200 text-amber-900'"
        class="p-3.5 rounded-2xl border flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs"
    >
        <div class="flex items-center gap-2.5">
            <div
                :class="selectionMode === 'sale' ? 'bg-blue-500/20 text-blue-800' : 'bg-amber-500/20 text-amber-800'"
                class="w-8 h-8 rounded-xl flex items-center justify-center font-bold text-xs font-mono shrink-0"
            >
                <span x-text="selectedUnits.length"></span>
            </div>
            <div>
                <template x-if="selectionMode === 'sale'">
                    <div>
                        <div class="font-bold text-xs text-slate-900">
                            <span x-text="selectedUnits.length"></span> Unit Stok Pabrik Terpilih untuk Penjualan Kolektif
                        </div>
                        <div class="text-[11px] text-blue-800">
                            Siap dialokasikan ke sekolah pembeli dalam 1 nomor PO bersama
                        </div>
                    </div>
                </template>
                <template x-if="selectionMode === 'bast'">
                    <div>
                        <div class="font-bold text-xs text-slate-900">
                            <span x-text="selectedUnits.length"></span> Unit Terpilih untuk BAST Kolektif
                        </div>
                        <div class="text-[11px] text-amber-800">
                            Sekolah: <strong x-text="activeSchoolName"></strong>
                        </div>
                    </div>
                </template>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button
                type="button"
                @click="clearSelection()"
                :class="selectionMode === 'sale' ? 'border-blue-300 hover:bg-blue-100/50' : 'border-amber-300 hover:bg-amber-100/50'"
                class="px-3 py-1.5 text-xs font-semibold rounded-xl border bg-white text-slate-700 transition-colors cursor-pointer"
            >
                Batalkan Pilihan
            </button>
            <template x-if="selectionMode === 'sale'">
                <button
                    type="button"
                    @click="batchSaleModalOpen = true"
                    class="inline-flex items-center gap-1.5 px-4 py-1.5 text-xs font-semibold rounded-xl bg-blue-600 text-white hover:bg-blue-700 shadow-xs transition-colors cursor-pointer"
                >
                    <i data-lucide="shopping-bag" class="w-4 h-4"></i>
                    <span>Catat Penjualan Kolektif (<span x-text="selectedUnits.length"></span> Unit)</span>
                </button>
            </template>
            <template x-if="selectionMode === 'bast'">
                <button
                    type="button"
                    @click="batchBastModalOpen = true"
                    class="inline-flex items-center gap-1.5 px-4 py-1.5 text-xs font-semibold rounded-xl bg-amber-600 text-white hover:bg-amber-700 shadow-xs transition-colors cursor-pointer"
                >
                    <i data-lucide="layers" class="w-4 h-4"></i>
                    <span>Catat BAST Kolektif (<span x-text="selectedUnits.length"></span> Unit)</span>
                </button>
            </template>
        </div>
    </div>

    <!-- Inventory Table -->
    <turbo-frame id="trainer_kits_table" target="_top">
    <div class="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[10px]">
                    <tr>
                        <th class="py-3 px-3 w-10 text-center"></th>
                        <th class="py-3 px-4">Serial / Model</th>
                        <th class="py-3 px-4">Sekolah Pemilik</th>
                        <th class="py-3 px-4 text-center">Status Operasional</th>
                        <th class="py-3 px-4">Serah Terima / BAST</th>
                        <th class="py-3 px-4 text-center">Status Garansi</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($inventories as $item)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <!-- Checkbox for Batch Sale OR Batch BAST selection -->
                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                @if($item->status === 'registered')
                                    <input
                                        type="checkbox"
                                        :checked="selectedUnits.includes({{ $item->id }})"
                                        @click.stop="toggleUnit({
                                            id: {{ $item->id }},
                                            serial: '{{ $item->serial_number }}',
                                            model: '{{ $item->model_name }}',
                                            status: 'registered'
                                        })"
                                        :disabled="selectionMode !== null && selectionMode !== 'sale'"
                                        class="rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer disabled:opacity-30 disabled:cursor-not-allowed"
                                        title="Pilih unit stok pabrik untuk Penjualan Kolektif"
                                    >
                                @elseif($item->status === 'sold' && !$item->handover_date && $item->school_id)
                                    <input
                                        type="checkbox"
                                        :checked="selectedUnits.includes({{ $item->id }})"
                                        @click.stop="toggleUnit({
                                            id: {{ $item->id }},
                                            serial: '{{ $item->serial_number }}',
                                            model: '{{ $item->model_name }}',
                                            status: 'sold',
                                            school_id: {{ $item->school_id }},
                                            school_name: '{{ addslashes($item->school->name ?? '') }}'
                                        })"
                                        :disabled="(selectionMode !== null && selectionMode !== 'bast') || (activeSchoolId !== null && activeSchoolId !== {{ $item->school_id }})"
                                        class="rounded border-slate-300 text-amber-600 focus:ring-amber-500 cursor-pointer disabled:opacity-30 disabled:cursor-not-allowed"
                                        title="{{ $item->school ? 'Pilih unit untuk BAST Kolektif ' . $item->school->name : '' }}"
                                    >
                                @else
                                    <span class="text-slate-300 text-[10px]">—</span>
                                @endif
                            </td>

                            <!-- Serial / Model -->
                            <td class="py-3 px-4 whitespace-nowrap">
                                <a href="{{ route('master.trainer-kits.show', $item) }}" class="font-mono font-bold text-slate-900 hover:text-[#0c3c26] text-xs">
                                    {{ $item->serial_number }}
                                </a>
                                <div class="text-[11px] text-slate-500 font-medium mt-0.5">
                                    {{ $item->model_name }}
                                    @if($item->batch_number)
                                        &bull; <span class="font-mono text-slate-400">Batch {{ $item->batch_number }}</span>
                                    @endif
                                </div>
                            </td>

                            <!-- Sekolah Pemilik -->
                            <td class="py-3 px-4 {{ ! $item->school ? 'text-center' : '' }}">
                                @if($item->school)
                                    <div class="font-semibold text-slate-900 text-left">{{ $item->school->name }}</div>
                                    <div class="text-[11px] text-slate-400 text-left">
                                        NPSN: {{ $item->school->npsn ?? '—' }}
                                        @if($item->latestSaleRecord)
                                            &bull; PO: {{ $item->latestSaleRecord->sale_reference }}
                                        @endif
                                    </div>
                                @else
                                    <span class="text-slate-400 font-mono text-xs inline-block text-center">—</span>
                                @endif
                            </td>

                            <!-- Status Operasional (Lifecycle) -->
                            <td class="py-3 px-4 whitespace-nowrap text-center">
                                @php
                                    $statusClasses = [
                                        'registered' => 'bg-slate-100 text-slate-700 border-slate-200',
                                        'sold' => 'bg-blue-50 text-blue-700 border-blue-200',
                                        'assigned' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                        'activated' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                        'maintenance' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        'decommissioned' => 'bg-rose-50 text-rose-700 border-rose-200',
                                    ];
                                    $statusLabels = [
                                        'registered' => 'Stok Pabrik',
                                        'sold' => 'Terjual',
                                        'assigned' => 'Terhubung Unit Aktif',
                                        'activated' => 'Aktif Operasional',
                                        'maintenance' => 'Perawatan',
                                        'decommissioned' => 'Dipensiunkan',
                                    ];
                                @endphp
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $statusClasses[$item->status] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                    @if($item->status === 'activated')
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    @endif
                                    {{ $statusLabels[$item->status] ?? ucfirst($item->status) }}
                                </span>
                            </td>

                            <!-- Serah Terima / BAST -->
                            <td class="py-3 px-4 whitespace-nowrap">
                                @if($item->handover_date && $item->handover)
                                    <div class="font-mono font-medium text-slate-800 text-[11px]">
                                        {{ $item->handover->bast_number }}
                                    </div>
                                    <div class="text-[10px] text-slate-400 font-tabular">
                                        {{ $item->handover_date->translatedFormat('d M Y') }}
                                    </div>
                                @elseif($item->handover_date)
                                    <div class="text-[11px] text-slate-700 font-tabular">
                                        {{ $item->handover_date->translatedFormat('d M Y') }}
                                    </div>
                                @elseif($item->status === 'registered')
                                    <span class="text-slate-300 text-[11px]" title="Unit stok gudang, belum dilakukan transaksi penjualan">—</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        Menunggu BAST
                                    </span>
                                @endif
                            </td>

                            <!-- Status Garansi Hardware -->
                            <td class="py-3 px-4 whitespace-nowrap text-center">
                                @if($item->status === 'registered')
                                    <span class="text-slate-300 text-[11px]" title="Menunggu penjualan & serah terima fisik (BAST)">—</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $item->warranty_status_badge_class }}">
                                        {{ $item->warranty_status_label }}
                                    </span>
                                    @if($item->warranty_expiration_date)
                                        <div class="text-[10px] text-slate-400 font-tabular mt-0.5">
                                            Hingga {{ $item->warranty_expiration_date->translatedFormat('d M Y') }}
                                        </div>
                                    @endif
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <a
                                    href="{{ route('master.trainer-kits.show', $item) }}"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white font-semibold text-xs transition-colors"
                                >
                                    <span>Kelola Unit</span>
                                    <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center">
                                    <i data-lucide="cpu" class="w-8 h-8 text-slate-300 mb-2"></i>
                                    <p class="text-sm font-medium text-slate-700">Tidak ada unit trainer kit yang cocok</p>
                                    <p class="text-xs text-slate-400 mt-0.5">Coba ubah filter atau daftarkan nomor seri fisik baru.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-table-pagination :paginator="$inventories" />
    </div>
    </turbo-frame>

    <!-- Modal Registrasi Unit Fisik Baru -->
    <div
        x-show="registerModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
    >
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity" @click="closeModal()"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <i data-lucide="cpu" class="w-5 h-5 text-[#0c3c26]"></i>
                        <h3 class="text-sm font-bold text-slate-900">Daftarkan Nomor Seri Unit Baru</h3>
                    </div>
                    <button type="button" @click="closeModal()" class="text-slate-400 hover:text-slate-600">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <!-- Tab Selector: Satu Unit vs Batch -->
                <div class="flex items-center p-1 bg-slate-100 rounded-xl text-xs font-semibold">
                    <button
                        type="button"
                        @click="registerTab = 'single'"
                        :class="registerTab === 'single' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-700'"
                        class="flex-1 py-1.5 px-3 rounded-lg text-center transition-all cursor-pointer"
                    >
                        Satu Unit
                    </button>
                    <button
                        type="button"
                        @click="registerTab = 'batch'"
                        :class="registerTab === 'batch' ? 'bg-white text-[#0c3c26] shadow-xs' : 'text-slate-500 hover:text-slate-700'"
                        class="flex-1 py-1.5 px-3 rounded-lg text-center transition-all cursor-pointer flex items-center justify-center gap-1.5"
                    >
                        <i data-lucide="layers" class="w-3.5 h-3.5"></i>
                        <span>Banyak Unit (Batch)</span>
                    </button>
                </div>

                <!-- Form 1: Registrasi Satu Unit Fisik -->
                <form
                    x-show="registerTab === 'single'"
                    method="POST"
                    action="{{ route('master.trainer-kits.store') }}"
                    class="space-y-3.5"
                >
                    @csrf

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-semibold text-slate-700">
                                Nomor Seri (Serial Number) <span class="text-rose-500">*</span>
                            </label>
                            <div class="flex items-center gap-2">
                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-medium border border-emerald-200">
                                    Otomatis
                                </span>
                                <button
                                    type="button"
                                    @click="generateSerial()"
                                    class="text-[11px] text-[#0c3c26] hover:text-[#092d1c] font-medium flex items-center gap-1 hover:underline cursor-pointer"
                                    title="Generate nomor acak baru"
                                >
                                    <i data-lucide="refresh-cw" class="w-3 h-3"></i>
                                    <span>Acak Nomor</span>
                                </button>
                                <button
                                    type="button"
                                    @click="resetSerial()"
                                    class="text-[11px] text-slate-500 hover:text-slate-700 font-medium flex items-center gap-1 hover:underline cursor-pointer"
                                    title="Kembalikan ke nomor urut sistem"
                                >
                                    <span>Reset Urutan</span>
                                </button>
                            </div>
                        </div>
                        <input
                            type="text"
                            name="serial_number"
                            x-model="serialNumber"
                            required
                            placeholder="Contoh: {{ $suggestedSerialNumber }}"
                            class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 font-mono focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26]"
                        >
                        <p class="text-[11px] text-slate-400 mt-1">Nomor seri unik per 1 unit fisik trainer kit. Terisi otomatis sesuai urutan sistem atau dapat diubah manual.</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Model</label>
                            <input
                                type="text"
                                name="model_name"
                                x-model="modelName"
                                class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26]"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Revisi Hardware</label>
                            <input
                                type="text"
                                name="hardware_revision"
                                x-model="hardwareRevision"
                                placeholder="rev1.0 / rev2.0"
                                class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 font-mono focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26]"
                            >
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-semibold text-slate-700">Nomor Batch Produksi</label>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-medium">
                                Opsional / Otomatis Kuartal
                            </span>
                        </div>
                        <input
                            type="text"
                            name="batch_number"
                            x-model="batchNumber"
                            placeholder="Contoh: {{ $suggestedBatchNumber }}"
                            class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 font-mono focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26]"
                        >
                        <p class="text-[11px] text-slate-400 mt-1">Grup gelombang perakitan/QC (otomatis kuartal berjalan, opsional).</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Tambahan (Opsional)</label>
                        <textarea
                            name="notes"
                            x-model="notes"
                            rows="2"
                            placeholder="Catatan inspeksi QC pabrik atau perakitan..."
                            class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl p-3 text-slate-800 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26]"
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            @click="closeModal()"
                            class="px-3.5 py-2 text-xs font-medium text-slate-600 hover:text-slate-800 rounded-xl border border-slate-200 hover:bg-slate-50 transition-colors"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="px-4 py-2 text-xs font-semibold text-white bg-[#0c3c26] hover:bg-[#092d1c] rounded-xl shadow-xs transition-colors cursor-pointer"
                        >
                            Simpan ke Inventaris
                        </button>
                    </div>
                </form>

                <!-- Form 2: Registrasi Massal (Batch) -->
                <form
                    x-show="registerTab === 'batch'"
                    method="POST"
                    action="{{ route('master.trainer-kits.batch-register') }}"
                    class="space-y-3.5"
                >
                    @csrf

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-semibold text-slate-700">
                                Jumlah Unit Yang Didaftarkan <span class="text-rose-500">*</span>
                            </label>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-medium border border-emerald-200">
                                1 s/d 50 Unit
                            </span>
                        </div>
                        <input
                            type="number"
                            name="quantity"
                            x-model.number="batchQuantity"
                            min="1"
                            max="50"
                            required
                            class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 font-mono font-bold focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26]"
                        >
                        <div class="mt-2 p-2.5 rounded-xl bg-emerald-50/80 border border-emerald-200 text-[11px] text-emerald-900 space-y-1">
                            <div class="flex items-center gap-1.5 font-bold text-emerald-950">
                                <i data-lucide="sparkles" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
                                <span>Penomoran Seri Berurutan Otomatis</span>
                            </div>
                            <p class="leading-relaxed">
                                Sistem akan otomatis meng-generate <strong x-text="batchQuantity || 1"></strong> nomor seri urut berurutan dimulai dari <span class="font-mono font-bold">{{ $suggestedSerialNumber }}</span>.
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Model</label>
                            <input
                                type="text"
                                name="model_name"
                                x-model="modelName"
                                class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26]"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Revisi Hardware</label>
                            <input
                                type="text"
                                name="hardware_revision"
                                x-model="hardwareRevision"
                                class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 font-mono focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26]"
                            >
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-semibold text-slate-700">Nomor Batch Produksi</label>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-medium">
                                Otomatis Kuartal
                            </span>
                        </div>
                        <input
                            type="text"
                            name="batch_number"
                            x-model="batchNumber"
                            class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 font-mono focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26]"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Batch (Opsional)</label>
                        <textarea
                            name="notes"
                            x-model="notes"
                            rows="2"
                            placeholder="Catatan inspeksi QC perakitan massal..."
                            class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl p-3 text-slate-800 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26]"
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            @click="closeModal()"
                            class="px-3.5 py-2 text-xs font-medium text-slate-600 hover:text-slate-800 rounded-xl border border-slate-200 hover:bg-slate-50 transition-colors"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="px-4 py-2 text-xs font-semibold text-white bg-[#0c3c26] hover:bg-[#092d1c] rounded-xl shadow-xs transition-colors cursor-pointer flex items-center gap-1.5"
                        >
                            <i data-lucide="layers" class="w-3.5 h-3.5"></i>
                            <span>Daftarkan <span x-text="batchQuantity || 1"></span> Unit ke Stok Pabrik</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Pengaturan Format & Model Bawaan Trainer Kit -->
    <div
        x-show="settingsModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        x-data="{
            cfgModel: '{{ addslashes($trainerKitConfig['model_name']) }}',
            cfgRevision: '{{ addslashes($trainerKitConfig['hardware_revision']) }}',
            cfgPrefix: '{{ addslashes($trainerKitConfig['serial_prefix']) }}',
            cfgDigits: {{ $trainerKitConfig['serial_digits'] }},
            get sampleSerial() {
                const num = '1'.padStart(this.cfgDigits, '0');
                return (this.cfgPrefix || '') + num;
            }
        }"
    >
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity" @click="settingsModalOpen = false"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <i data-lucide="sliders-horizontal" class="w-5 h-5 text-[#0c3c26]"></i>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Pengaturan Format &amp; Model Unit</h3>
                            <p class="text-[11px] text-slate-500">Konfigurasi nilai bawaan pendaftaran nomor seri dan tipe perangkat.</p>
                        </div>
                    </div>
                    <button type="button" @click="settingsModalOpen = false" class="text-slate-400 hover:text-slate-600">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('master.trainer-kits.settings.update') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Nama Model Bawaan <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            name="model_name"
                            x-model="cfgModel"
                            required
                            placeholder="Contoh: Bitanic Trainer Kit V2"
                            class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26]"
                        >
                        <p class="text-[11px] text-slate-400 mt-1">Otomatis mengisi kolom 'Nama Model' saat mendaftarkan unit baru.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Revisi Hardware Bawaan <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            name="hardware_revision"
                            x-model="cfgRevision"
                            required
                            placeholder="Contoh: rev2.0"
                            class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 font-mono focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26]"
                        >
                        <p class="text-[11px] text-slate-400 mt-1">Otomatis mengisi kolom 'Revisi Hardware' saat pendaftaran.</p>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div class="col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                Awalan (Prefix) Nomor Seri <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                name="serial_prefix"
                                x-model="cfgPrefix"
                                required
                                placeholder="Contoh: Bitanic Trainer Kit V2 - "
                                class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 font-mono focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26]"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                Digit Angka
                            </label>
                            <select
                                name="serial_digits"
                                x-model.number="cfgDigits"
                                class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 font-mono focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-[#0c3c26]"
                            >
                                <option value="2">2 (01)</option>
                                <option value="3">3 (001)</option>
                                <option value="4">4 (0001)</option>
                                <option value="5">5 (00001)</option>
                                <option value="6">6 (000001)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Live Preview Box -->
                    <div class="p-3 bg-emerald-50/70 border border-emerald-200/80 rounded-xl text-xs space-y-1">
                        <div class="flex items-center gap-1.5 font-bold text-emerald-950">
                            <i data-lucide="eye" class="w-3.5 h-3.5 text-emerald-600"></i>
                            <span>Pratinjau Format Penomoran Baru:</span>
                        </div>
                        <div class="font-mono font-bold text-emerald-800 bg-white/80 px-2.5 py-1.5 rounded-lg border border-emerald-200 inline-block text-xs" x-text="sampleSerial"></div>
                        <p class="text-[11px] text-emerald-700 mt-1">
                            Sistem akan otomatis menghitung nomor urut selanjutnya setelah nomor seri tertinggi yang cocok dengan prefiks ini.
                        </p>
                    </div>

                    <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            @click="
                                cfgModel = '{{ addslashes(\App\Services\Hardware\TrainerKitConfigService::DEFAULT_MODEL_NAME) }}';
                                cfgRevision = '{{ addslashes(\App\Services\Hardware\TrainerKitConfigService::DEFAULT_HARDWARE_REVISION) }}';
                                cfgPrefix = '{{ addslashes(\App\Services\Hardware\TrainerKitConfigService::DEFAULT_SERIAL_PREFIX) }}';
                                cfgDigits = {{ \App\Services\Hardware\TrainerKitConfigService::DEFAULT_SERIAL_DIGITS }};
                            "
                            class="text-xs text-slate-500 hover:text-slate-800 hover:underline cursor-pointer"
                        >
                            Reset ke Nilai Bawaan
                        </button>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="settingsModalOpen = false"
                                class="px-3.5 py-2 text-xs font-medium text-slate-600 hover:text-slate-800 rounded-xl border border-slate-200 hover:bg-slate-50 transition-colors"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                class="px-4 py-2 text-xs font-semibold text-white bg-[#0c3c26] hover:bg-[#092d1c] rounded-xl shadow-xs transition-colors cursor-pointer"
                            >
                                Simpan Pengaturan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Batch Sale Modal -->
    <div x-show="batchSaleModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity" @click="batchSaleModalOpen = false"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative bg-white rounded-2xl max-w-3xl w-full p-6 shadow-xl border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <i data-lucide="shopping-bag" class="w-5 h-5 text-blue-600"></i>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Catat Penjualan / Alokasi Kolektif</h3>
                            <p class="text-[11px] text-slate-500">Alokasikan <strong class="text-slate-800" x-text="selectedUnits.length"></strong> unit stok pabrik ke sekolah dalam 1 nomor pesanan (PO)</p>
                        </div>
                    </div>
                    <button type="button" @click="batchSaleModalOpen = false" class="text-slate-400 hover:text-slate-600">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('master.trainer-kits.batch-sale') }}" class="space-y-4">
                    @csrf
                    <template x-for="u in selectedUnitsData" :key="u.id">
                        <input type="hidden" name="inventory_ids[]" :value="u.id">
                    </template>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-start">
                        <!-- Left Column: Data Institusi & Kontrak Penjualan -->
                        <div class="space-y-3">
                            <div class="flex items-center gap-1.5 pb-1 border-b border-slate-100">
                                <i data-lucide="building-2" class="w-3.5 h-3.5 text-slate-500"></i>
                                <span class="text-[11px] font-bold text-slate-700 uppercase tracking-wide">Data Institusi &amp; Penjualan</span>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">
                                    Sekolah Penerima Alokasi <span class="text-rose-500">*</span>
                                </label>
                                <select
                                    name="school_id"
                                    required
                                    class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:bg-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                >
                                    <option value="">— Pilih Sekolah Pembeli —</option>
                                    @foreach($schools as $sch)
                                        <option value="{{ $sch->id }}">
                                            {{ $sch->name }} (NPSN: {{ $sch->npsn ?? '—' }})
                                        </option>
                                    @endforeach
                                </select>
                                <span class="text-[10px] text-slate-400 mt-0.5 block">Seluruh unit terpilih akan resmi ditetapkan kepemilikannya ke sekolah ini.</span>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">
                                    Nomor Referensi Penjualan / PO <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="text"
                                    name="sale_reference"
                                    required
                                    value="{{ old('sale_reference', $suggestedSaleReference) }}"
                                    placeholder="Contoh: PO-2026-0042 / KONTRAK-SMK"
                                    class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 font-mono focus:bg-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                >
                                <span class="text-[10px] text-slate-400 mt-0.5 block">Satu nomor pesanan atau kontrak pengadaan untuk seluruh unit terpilih.</span>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">
                                    Tanggal Transaksi Penjualan <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="date"
                                    name="sold_at"
                                    max="{{ date('Y-m-d') }}"
                                    value="{{ date('Y-m-d') }}"
                                    required
                                    class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 font-mono"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Penjualan (Opsional)</label>
                                <textarea
                                    name="notes"
                                    rows="2"
                                    placeholder="Keterangan pengadaan, paket DAK/BOS, nomor kontrak..."
                                    class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl p-3 text-slate-800"
                                ></textarea>
                            </div>
                        </div>

                        <!-- Right Column: Daftar Unit Terpilih -->
                        <div class="space-y-3">
                            <div class="flex items-center justify-between pb-1 border-b border-slate-100">
                                <div class="flex items-center gap-1.5">
                                    <i data-lucide="cpu" class="w-3.5 h-3.5 text-slate-500"></i>
                                    <span class="text-[11px] font-bold text-slate-700 uppercase tracking-wide">Daftar Unit Terpilih</span>
                                </div>
                                <span class="text-[10px] text-blue-700 font-mono font-bold"><span x-text="selectedUnits.length"></span> Unit</span>
                            </div>

                            <div class="space-y-1.5 max-h-56 overflow-y-auto pr-1">
                                <template x-for="u in selectedUnitsData" :key="u.id">
                                    <div class="flex items-center justify-between p-2.5 rounded-xl border border-slate-200 bg-slate-50/60">
                                        <div class="flex items-center gap-2">
                                            <i data-lucide="cpu" class="w-4 h-4 text-slate-400 shrink-0"></i>
                                            <div>
                                                <span class="font-mono font-bold text-xs text-slate-900 block" x-text="u.serial"></span>
                                                <span class="text-[10px] text-slate-500" x-text="u.model"></span>
                                            </div>
                                        </div>
                                        <span class="text-[10px] px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-semibold border border-blue-200">
                                            Stok Pabrik
                                        </span>
                                    </div>
                                </template>
                            </div>

                            <div class="p-3.5 rounded-xl border border-blue-200 bg-blue-50/60 space-y-1.5 text-xs text-blue-900">
                                <div class="flex items-center gap-1.5 font-bold text-blue-950">
                                    <i data-lucide="info" class="w-4 h-4 text-blue-700 shrink-0"></i>
                                    <span>Alur Selanjutnya</span>
                                </div>
                                <p class="text-[11px] text-blue-800 leading-relaxed">
                                    Setelah transaksi penjualan dicatat, status unit akan berubah menjadi <strong>Terjual (sold)</strong>. Saat fisik perangkat dikirim dan tiba di sekolah, Anda dapat mencatat Berita Acara Serah Terima (BAST) untuk mengaktifkan garansi hardware 1 tahun.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            @click="batchSaleModalOpen = false"
                            class="px-3.5 py-2 text-xs font-medium text-slate-600 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="px-4 py-2 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl transition-colors shadow-xs cursor-pointer flex items-center gap-1.5"
                        >
                            <i data-lucide="check" class="w-4 h-4"></i>
                            <span>Simpan Penjualan Kolektif (<span x-text="selectedUnits.length"></span> Unit)</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Batch Handover & BAST Modal -->
    <div x-show="batchBastModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity" @click="batchBastModalOpen = false"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative bg-white rounded-2xl max-w-3xl w-full p-6 shadow-xl border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <i data-lucide="layers" class="w-5 h-5 text-amber-600"></i>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Catat Serah Terima (BAST) Kolektif</h3>
                            <p class="text-[11px] text-slate-500">Sekolah: <strong class="text-slate-800" x-text="activeSchoolName"></strong></p>
                        </div>
                    </div>
                    <button type="button" @click="batchBastModalOpen = false" class="text-slate-400 hover:text-slate-600">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form
                    method="POST"
                    action="{{ route('master.trainer-kits.batch-handover') }}"
                    class="space-y-4"
                >
                    @csrf

                    <!-- Hidden Inputs for selected inventory IDs -->
                    <template x-for="u in selectedUnitsData" :key="u.id">
                        <input type="hidden" name="inventory_ids[]" :value="u.id">
                    </template>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-start">
                        <!-- Left Column: Data Dokumen BAST & Penerima -->
                        <div class="space-y-3">
                            <div class="flex items-center gap-1.5 pb-1 border-b border-slate-100">
                                <i data-lucide="file-text" class="w-3.5 h-3.5 text-slate-500"></i>
                                <span class="text-[11px] font-bold text-slate-700 uppercase tracking-wide">Data Dokumen &amp; Penerima</span>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">
                                    Nomor Berita Acara Serah Terima (BAST) <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="text"
                                    name="bast_number"
                                    required
                                    value="{{ old('bast_number', $suggestedBastNumber) }}"
                                    placeholder="Contoh: BAST/2026/0001"
                                    class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 font-mono focus:bg-white focus:border-amber-500 focus:ring-1 focus:ring-amber-500"
                                >
                                <span class="text-[10px] text-slate-400 mt-0.5 block">Satu nomor BAST menaungi seluruh unit terpilih.</span>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                                        Tanggal BAST <span class="text-rose-500">*</span>
                                    </label>
                                    <input
                                        type="date"
                                        name="handover_date"
                                        max="{{ date('Y-m-d') }}"
                                        value="{{ date('Y-m-d') }}"
                                        required
                                        class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 font-mono"
                                    >
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                                        Nama Penerima Fisik <span class="text-rose-500">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        name="recipient_name"
                                        required
                                        placeholder="Nama Kepala Sekolah/Guru"
                                        class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800"
                                    >
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jabatan Penerima</label>
                                    <input
                                        type="text"
                                        name="recipient_title"
                                        placeholder="Misal: Kepala Lab / Kaprog"
                                        class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800"
                                    >
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. Kontak Penerima</label>
                                    <input
                                        type="text"
                                        name="recipient_phone"
                                        placeholder="0812xxxxxxx"
                                        class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800"
                                    >
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Serah Terima Kolektif</label>
                                <textarea
                                    name="notes"
                                    rows="2"
                                    placeholder="Catatan kondisi serah terima fisik, kelengkapan aksesoris, dll..."
                                    class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl p-3 text-slate-800"
                                ></textarea>
                            </div>
                        </div>

                        <!-- Right Column: Daftar Unit Terpilih & Lisensi -->
                        <div class="space-y-3">
                            <div class="flex items-center justify-between pb-1 border-b border-slate-100">
                                <div class="flex items-center gap-1.5">
                                    <i data-lucide="cpu" class="w-3.5 h-3.5 text-slate-500"></i>
                                    <span class="text-[11px] font-bold text-slate-700 uppercase tracking-wide">Daftar Unit Terpilih</span>
                                </div>
                                <span class="text-[10px] text-slate-500 font-mono font-bold" x-text="selectedUnits.length + ' Unit'"></span>
                            </div>

                            <div class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
                                <template x-for="u in selectedUnitsData" :key="u.id">
                                    <div class="flex items-center justify-between p-2.5 rounded-xl border border-slate-200 bg-slate-50/60">
                                        <div>
                                            <span class="font-mono font-bold text-xs text-slate-900 block" x-text="u.serial"></span>
                                            <span class="text-[10px] text-slate-500" x-text="u.model"></span>
                                        </div>
                                        <span class="text-[10px] px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 font-medium">
                                            Siap BAST
                                        </span>
                                    </div>
                                </template>
                            </div>

                            <!-- License & Warranty Notice -->
                            <div class="p-3.5 rounded-xl border border-emerald-200 bg-emerald-50/60 space-y-2">
                                <div class="flex items-center gap-2">
                                    <i data-lucide="shield-check" class="w-4 h-4 text-emerald-700 shrink-0"></i>
                                    <span class="text-xs font-bold text-emerald-950">Garansi &amp; Lisensi LMS Sekolah</span>
                                </div>
                                <p class="text-[11px] text-emerald-900 leading-relaxed">
                                    Pencatatan BAST kolektif ini secara resmi mengaktifkan <strong>Garansi Hardware 1 Tahun</strong> untuk setiap unit yang dipilih.
                                </p>
                                <label class="flex items-start gap-2 pt-1 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        name="auto_activate_license"
                                        value="1"
                                        checked
                                        class="mt-0.5 rounded border-emerald-300 text-emerald-600 focus:ring-emerald-500"
                                    >
                                    <span class="text-xs font-semibold text-emerald-900">
                                        Aktifkan / Perbarui Lisensi LMS Sekolah (1 Tahun dari Tanggal BAST)
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            @click="batchBastModalOpen = false"
                            class="px-3.5 py-2 text-xs font-medium text-slate-600 rounded-xl border border-slate-200 hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="px-4 py-2 text-xs font-semibold text-white bg-amber-600 hover:bg-amber-700 rounded-xl transition-colors shadow-xs"
                        >
                            Catat BAST Kolektif &amp; Mulai Garansi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
