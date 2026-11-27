@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ createWorkstationOpen: false, showInventoryDrawer: false }">
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight font-sans">
                Trainer Kit
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Pengelolaan Unit Trainer Kit portabel, lokasi penempatan saat ini, dan diagnostik perangkat IoT
            </p>
            <span class="sr-only">Manajemen Armada Trainer Kit IoT</span>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap">
            @if(!empty($isSuperuser) && $schools->isNotEmpty())
                <form method="GET" action="{{ route('kits.index') }}" class="flex items-center gap-2">
                    <label for="school_id" class="text-xs font-medium text-slate-600">Sekolah:</label>
                    <select
                        id="school_id"
                        name="school_id"
                        onchange="this.form.requestSubmit()"
                        class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] shadow-2xs cursor-pointer"
                    >
                        <option value="">Semua Sekolah</option>
                        @foreach($schools as $school)
                            <option value="{{ $school->id }}" {{ (string) $selectedSchoolId === (string) $school->id ? 'selected' : '' }}>
                                {{ $school->name }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif


            @if(!empty($isSuperuser))
                <button
                    type="button"
                    @click="createWorkstationOpen = true"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-[#0c3c26] hover:bg-[#082819] text-white text-xs font-semibold shadow-2xs transition-colors cursor-pointer"
                >
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Daftarkan Unit Manual</span>
                </button>
            @endif
        </div>
    </div>

    {{-- One-time API Key Reveal (kept inline so user can copy it) --}}
    @if(session('new_api_key'))
        <div class="p-4 rounded-xl bg-slate-50 border border-slate-300 text-slate-800 space-y-2">
            <div class="flex items-center gap-2 text-xs font-semibold text-slate-900">
                <i data-lucide="key" class="w-4 h-4 text-slate-700 shrink-0"></i>
                <span>Kunci API Perangkat Baru Diterbitkan</span>
            </div>
            <p class="text-xs text-slate-600 leading-relaxed">
                Segera catat dan perbarui kunci API berikut pada firmware ESP32 perangkat. Nilai token rahasia ini hanya ditampilkan sekali dan tidak dapat dilihat kembali.
            </p>
            <div class="p-2.5 rounded-lg bg-white border border-slate-300 font-mono text-xs font-semibold text-slate-900 select-all break-all">
                {{ session('new_api_key') }}
            </div>
        </div>
    @endif

    {{-- Summary KPI Strip --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-2xs">
            <span class="text-xs font-medium text-slate-500">Total Perangkat</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold font-tabular text-slate-900">{{ number_format($stats['total']) }}</span>
                <span class="text-xs text-slate-400">unit armada</span>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-2xs">
            <span class="text-xs font-medium text-slate-500">Online Saat Ini</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold font-tabular text-slate-900">{{ number_format($stats['online']) }}</span>
                <span class="inline-flex items-center gap-1.5 text-xs text-slate-500">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#0c3c26]"></span>
                    heartbeat aktif
                </span>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-2xs">
            <span class="text-xs font-medium text-slate-500">Memerlukan Perhatian</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold font-tabular text-slate-900">{{ number_format($stats['attention']) }}</span>
                <span class="inline-flex items-center gap-1.5 text-xs text-slate-500">
                    @if($stats['attention'] > 0)
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        offline / anomali
                    @else
                        semua normal
                    @endif
                </span>
            </div>
        </div>
    </div>

    {{-- School Inventory Distribution Banner + Expandable BAST/Warranty Table --}}
    @if(!empty($canViewSensitiveMetadata) && !empty($inventoryStats['total']))
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-lg bg-emerald-50 text-[#0c3c26] shrink-0">
                        <i data-lucide="boxes" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h4 class="text-xs font-bold text-slate-900">Aset Fisik Trainer Kit Sekolah</h4>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Total Aset Fisik: <span class="font-semibold text-slate-800 font-tabular">{{ $inventoryStats['total'] }} unit</span>
                            &bull; Aktif Terhubung: <span class="font-semibold text-emerald-700 font-tabular">{{ $inventoryStats['mounted'] }} unit</span>
                            &bull; Belum Terhubung: <span class="font-semibold text-amber-700 font-tabular">{{ $inventoryStats['unmounted'] }} unit</span>
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2 flex-wrap shrink-0">
                    @if(!empty($inventoryStats['unmounted']) && !empty($canManageKits))
                        <div class="text-[11px] text-amber-800 bg-amber-50/90 border border-amber-200/80 px-2.5 py-1 rounded-lg flex items-center gap-1.5 font-medium">
                            <i data-lucide="info" class="w-3.5 h-3.5 text-amber-600"></i>
                            <span>{{ $inventoryStats['unmounted'] }} unit siap dipasang</span>
                        </div>
                    @endif
                    <button
                        type="button"
                        @click="showInventoryDrawer = !showInventoryDrawer"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-medium transition-colors cursor-pointer"
                    >
                        <span x-text="showInventoryDrawer ? 'Tutup Rincian Boks' : 'Lihat Rincian Boks & BAST'">Lihat Rincian Boks &amp; BAST</span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform duration-150" :class="{ 'rotate-180': showInventoryDrawer }"></i>
                    </button>
                </div>
            </div>

            <div x-show="showInventoryDrawer" x-cloak class="border-t border-slate-200/80 bg-slate-50/50 overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 text-[11px] font-semibold text-slate-500 uppercase tracking-wider bg-slate-50">
                            <th class="py-2.5 px-4">Serial &amp; Model</th>
                            <th class="py-2.5 px-4">Status Unit</th>
                            <th class="py-2.5 px-4">No. BAST &amp; Serah Terima</th>
                            <th class="py-2.5 px-4">Garansi Hardware</th>
                            <th class="py-2.5 px-4">Unit Operasional Sekolah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/60 bg-white">
                        @foreach($availableInventories as $inv)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-2.5 px-4 whitespace-nowrap">
                                    <div class="font-mono font-bold text-slate-900">{{ $inv->serial_number }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $inv->model_name }}</div>
                                </td>
                                <td class="py-2.5 px-4 whitespace-nowrap">
                                    @php
                                        $invLabel = match($inv->status) {
                                            'sold' => 'Milik Sekolah (Belum Terhubung)',
                                            'assigned' => 'Terhubung ke Unit Sekolah',
                                            'activated' => 'Aktif Operasional',
                                            'maintenance' => 'Dalam Perawatan',
                                            default => ucfirst($inv->status),
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium border bg-slate-50 text-slate-700 border-slate-200">
                                        {{ $invLabel }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-4 whitespace-nowrap">
                                    @if($inv->handover)
                                        <div class="font-mono text-slate-800">{{ $inv->handover->bast_number }}</div>
                                        <div class="text-[10px] text-slate-400 font-tabular">{{ $inv->handover->handover_date?->translatedFormat('d M Y') }}</div>
                                    @else
                                        <span class="text-slate-400 italic text-[11px]">Menunggu BAST</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $inv->warranty_status_badge_class }}">
                                        {{ $inv->warranty_status_label }}
                                    </span>
                                    @if($inv->warranty_expiration_date)
                                        <div class="text-[10px] text-slate-400 font-tabular mt-0.5">
                                            s.d. {{ $inv->warranty_expiration_date->translatedFormat('d M Y') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="py-2.5 px-4 whitespace-nowrap">
                                    @if($inv->device)
                                        <span class="font-mono font-semibold text-[#0c3c26]">{{ $inv->device->code }}</span>
                                        <span class="text-slate-500">— {{ $inv->device->name }}</span>
                                    @else
                                        <span class="text-amber-700 bg-amber-50 px-2 py-0.5 rounded border border-amber-200/70 text-[11px] font-medium">
                                            Cadangan di Gudang Sekolah
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Search & Status Filter Toolbar --}}
    <div class="bg-white rounded-xl border border-slate-200/80 p-3.5 shadow-2xs">
        <form
            method="GET"
            action="{{ route('kits.index') }}"
            data-turbo-frame="kits_cards_grid"
            data-turbo-action="advance"
            class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center"
        >
            @if(!empty($isSuperuser) && !empty($selectedSchoolId))
                <input type="hidden" name="school_id" value="{{ $selectedSchoolId }}">
            @endif

            <div class="sm:col-span-6 relative">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="text"
                    name="search"
                    value="{{ $search ?? '' }}"
                    placeholder="{{ !empty($canViewSensitiveMetadata) ? 'Cari kode unit, nama Trainer Kit, lokasi, atau Serial Number...' : 'Cari kode atau nama Unit Trainer Kit...' }}"
                    class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-[#0c3c26] focus:ring-1 focus:ring-[#0c3c26]/20 focus:outline-none"
                >
            </div>

            <div class="sm:col-span-4">
                <select
                    name="status_filter"
                    onchange="this.form.requestSubmit()"
                    class="w-full py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-700 focus:bg-white focus:border-[#0c3c26] focus:outline-none cursor-pointer"
                >
                    <option value="all" {{ ($statusFilter ?? 'all') === 'all' ? 'selected' : '' }}>Semua Status Unit</option>
                    <option value="online" {{ ($statusFilter ?? '') === 'online' ? 'selected' : '' }}>Online (Heartbeat Aktif)</option>
                    <option value="offline" {{ ($statusFilter ?? '') === 'offline' ? 'selected' : '' }}>Offline</option>
                    @if(!empty($canViewSensitiveMetadata))
                        <option value="unbound" {{ ($statusFilter ?? '') === 'unbound' ? 'selected' : '' }}>Belum Terpasang Boks</option>
                    @endif
                </select>
            </div>

            <div class="sm:col-span-2 flex items-center gap-2">
                <button
                    type="submit"
                    class="flex-1 py-2 px-3 text-xs font-semibold rounded-lg bg-[#0c3c26] text-white hover:bg-[#082819] transition-colors cursor-pointer"
                >
                    Filter
                </button>
                @if(!empty($search) || (($statusFilter ?? 'all') !== 'all'))
                    <a
                        href="{{ route('kits.index', !empty($isSuperuser) && !empty($selectedSchoolId) ? ['school_id' => $selectedSchoolId] : []) }}"
                        class="py-2 px-2.5 text-xs font-medium rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 transition-colors"
                        title="Reset Filter"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Fleet Device Grid --}}
    <turbo-frame id="kits_cards_grid" target="_top" class="block">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($kits as $kit)
            @php
                $isOnline = $kit->status === 'online';
                $isMaintenance = $kit->status === 'maintenance';
                $offsets = $kit->calibration_offsets ?? [];
                $relays = $kit->relays_state ?? [];
            @endphp
            <div
                x-data="{ showConfig: false, showCalib: false, showBindKit: false, showEditWorkstation: false }"
                class="bg-white rounded-xl border border-slate-200/80 hover:border-slate-300 shadow-2xs transition-colors flex flex-col justify-between p-5 space-y-4"
            >
                {{-- Card Header: Identification & Availability --}}
                <div class="space-y-1.5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-mono text-sm font-bold text-slate-900">{{ $kit->code }}</span>
                                @if(! $kit->is_active)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        Nonaktif
                                    </span>
                                @elseif($isOnline)
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-medium bg-leaf-50 text-leaf-900 border border-leaf-200/80">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#0c3c26]"></span>
                                        Online
                                    </span>
                                @elseif($isMaintenance)
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Maintenance
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-600 border border-slate-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        Offline
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs font-medium text-slate-700 mt-1 line-clamp-1">
                                {{ $kit->name }}@if($kit->bench_location) <span class="text-slate-400 font-normal">&bull; {{ $kit->bench_location }}</span>@endif
                            </p>
                            @if(!empty($canViewSensitiveMetadata) && $kit->trainerKitInventory)
                                <div class="text-[11px] text-slate-500 font-mono mt-0.5 space-y-0.5">
                                    <p class="flex items-center gap-1">
                                        <span class="text-slate-400">SN:</span>
                                        <span>{{ $kit->trainerKitInventory->serial_number }}</span>
                                        <span class="text-[10px] px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 font-sans">
                                            {{ ucfirst($kit->trainerKitInventory->status) }}
                                        </span>
                                    </p>
                                    <div class="flex items-center gap-1.5 font-sans text-[10px]">
                                        <span class="text-slate-400">Garansi:</span>
                                        <span class="inline-flex items-center px-1.5 py-0.2 rounded font-medium border {{ $kit->trainerKitInventory->warranty_status_badge_class }}">
                                            {{ $kit->trainerKitInventory->warranty_status_label }}
                                        </span>
                                        @if($kit->trainerKitInventory->warranty_expiration_date)
                                            <span class="text-slate-400 font-tabular">
                                                (s.d. {{ $kit->trainerKitInventory->warranty_expiration_date->translatedFormat('d M Y') }})
                                            </span>
                                        @endif
                                    </div>
                                    @if($kit->trainerKitInventory->handover)
                                        <p class="text-[10px] text-slate-400 font-sans">
                                            BAST: <span class="font-mono text-slate-600">{{ $kit->trainerKitInventory->handover->bast_number }}</span>
                                        </p>
                                    @endif
                                </div>
                            @else
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center gap-1 text-[11px] text-slate-400 italic">
                                        <i data-lucide="package-open" class="w-3.5 h-3.5 text-slate-300"></i>
                                        <span>Belum ada boks hardware</span>
                                    </span>
                                    @if(!empty($canManageKits))
                                        <button
                                            type="button"
                                            @click="showBindKit = true"
                                            class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#0c3c26] hover:text-[#082819] hover:underline cursor-pointer"
                                            title="Pilih boks fisik untuk unit ini"
                                        >
                                            <i data-lucide="plus-circle" class="w-3 h-3"></i>
                                            <span>Pasang Boks</span>
                                        </button>
                                    @endif
                                </div>
                            @endif
                            @if(!empty($isSuperuser) && $kit->school)
                                <p class="text-[11px] text-slate-400 truncate mt-0.5">
                                    {{ $kit->school->name }}
                                </p>
                            @endif
                        </div>

                        {{-- Battery & RSSI (Restrained Neutral Measurements) --}}
                        <div class="text-right text-[11px] text-slate-500 shrink-0 space-y-0.5">
                            <div class="flex items-center justify-end gap-1 font-tabular">
                                <i data-lucide="battery-charging" class="w-3.5 h-3.5 text-slate-400"></i>
                                <span class="font-medium text-slate-700">{{ $kit->battery_percent !== null ? $kit->battery_percent . '%' : '—' }}</span>
                            </div>
                            <div class="flex items-center justify-end gap-1 text-[10px] text-slate-400 font-tabular">
                                <i data-lucide="wifi" class="w-3 h-3 text-slate-400"></i>
                                <span class="text-slate-500">{{ $kit->rssi_signal !== null ? $kit->rssi_signal . ' dBm' : '—' }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Heartbeat timestamp --}}
                    <div class="text-[11px] text-slate-400 flex items-center gap-1 pt-1">
                        <i data-lucide="radio" class="w-3 h-3 text-slate-400"></i>
                        <span>Komunikasi terakhir:</span>
                        <span class="font-medium text-slate-600 font-tabular">
                            @if($kit->last_seen_at)
                                {{ $kit->last_seen_at->timezone('Asia/Jakarta')->translatedFormat('d M, H:i') }} WIB
                            @else
                                —
                            @endif
                        </span>
                    </div>
                </div>

                {{-- Actuator Relays: Strict Physical State Honesty (4 Channels) --}}
                @if($isOnline)
                    <div class="space-y-1.5 pt-2 border-t border-slate-100">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="font-medium text-slate-700">Relai Aktuator</span>
                            <span class="text-[10px] text-slate-400">Terkonfirmasi Live</span>
                        </div>
                        <div class="grid grid-cols-4 gap-1.5 text-center text-[10px]">
                            <div class="py-1 px-1 rounded-md border {{ !empty($relays['waterPump']) ? 'bg-leaf-50 text-leaf-900 border-leaf-200/80 font-medium' : 'bg-slate-50 text-slate-500 border-slate-200/40' }}" title="Pompa Utama">
                                P. Utama
                            </div>
                            <div class="py-1 px-1 rounded-md border {{ !empty($relays['fertigationValve']) ? 'bg-leaf-50 text-leaf-900 border-leaf-200/80 font-medium' : 'bg-slate-50 text-slate-500 border-slate-200/40' }}" title="Katup Fertigasi">
                                Fertigasi
                            </div>
                            <div class="py-1 px-1 rounded-md border {{ !empty($relays['irrigationPump']) ? 'bg-leaf-50 text-leaf-900 border-leaf-200/80 font-medium' : 'bg-slate-50 text-slate-500 border-slate-200/40' }}" title="Pompa Irigasi">
                                Irigasi
                            </div>
                            <div class="py-1 px-1 rounded-md border {{ !empty($relays['mistingFan']) ? 'bg-leaf-50 text-leaf-900 border-leaf-200/80 font-medium' : 'bg-slate-50 text-slate-500 border-slate-200/40' }}" title="Kipas Misting">
                                Misting
                            </div>
                        </div>
                    </div>
                @else
                    <div class="space-y-1.5 pt-2 border-t border-slate-100">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="font-medium text-slate-500">Relai Aktuator</span>
                            <span class="text-[10px] text-slate-400 italic">Offline — Tidak Terkonfirmasi</span>
                        </div>
                        <div class="grid grid-cols-4 gap-1.5 text-center text-[10px]">
                            <div class="py-1 px-1 rounded-md border bg-slate-50 text-slate-400 border-slate-200/40" title="Relai tidak terkonfirmasi aktif karena perangkat offline">
                                P. Utama
                            </div>
                            <div class="py-1 px-1 rounded-md border bg-slate-50 text-slate-400 border-slate-200/40" title="Relai tidak terkonfirmasi aktif karena perangkat offline">
                                Fertigasi
                            </div>
                            <div class="py-1 px-1 rounded-md border bg-slate-50 text-slate-400 border-slate-200/40" title="Relai tidak terkonfirmasi aktif karena perangkat offline">
                                Irigasi
                            </div>
                            <div class="py-1 px-1 rounded-md border bg-slate-50 text-slate-400 border-slate-200/40" title="Relai tidak terkonfirmasi aktif karena perangkat offline">
                                Misting
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Progressive Disclosure: Technical Specifications --}}
                <div class="border-t border-slate-100 pt-2 space-y-2">
                    <button
                        type="button"
                        @click="showConfig = !showConfig"
                        class="w-full flex items-center justify-between text-xs font-medium text-slate-600 hover:text-slate-900 transition-colors py-0.5"
                    >
                        <span>Parameter Teknis & Jaringan</span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-150" :class="{ 'rotate-180': showConfig }"></i>
                    </button>

                    <div x-show="showConfig" x-cloak class="p-3 bg-slate-50/80 rounded-lg border border-slate-200/70 space-y-1.5 text-[11px]">
                        @if(!empty($canViewSensitiveMetadata))
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500">IP Gateway:</span>
                                <span class="font-mono font-medium text-slate-800">{{ $kit->ip_address ?? '—' }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500">MAC Address:</span>
                                <span class="font-mono text-slate-600">{{ $kit->mac_address ?? '—' }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500">Firmware:</span>
                                <span class="font-mono font-medium text-slate-800">{{ $kit->firmware_version ?? '—' }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500">Protokol Sensor:</span>
                                <span class="font-mono text-slate-700">{{ $kit->protocol ?? 'Modbus RS485 RTU' }}</span>
                            </div>
                            <div class="flex justify-between items-center pt-1.5 border-t border-slate-200/60">
                                <span class="text-slate-500">Prefix Kunci API:</span>
                                <span class="font-mono font-medium text-slate-800">{{ $kit->activeApiKey?->key_prefix ? $kit->activeApiKey->key_prefix . '...' : 'Tidak aktif' }}</span>
                            </div>
                            @if($kit->activeApiKey?->last_used_at)
                                <div class="flex justify-between items-center text-[10px] text-slate-400">
                                    <span>Autentikasi Terakhir:</span>
                                    <span>{{ $kit->activeApiKey->last_used_at->diffForHumans() }}</span>
                                </div>
                            @endif
                        @else
                            <div class="flex justify-between items-center text-xs text-slate-500">
                                <span>Konfigurasi Jaringan:</span>
                                <span class="italic text-slate-600">Dikelola Guru / Teknisi Lab</span>
                            </div>
                        @endif

                        <div class="flex justify-between items-center pt-1.5 border-t border-slate-200/60">
                            <span class="text-slate-500">Offset Kalibrasi:</span>
                            <span class="font-mono text-[10px] text-slate-700">
                                @if(!empty($offsets))
                                    pH: {{ $offsets['ph'] ?? ($offsets['phOffset'] ?? '0.0') }} | M: {{ $offsets['humidity'] ?? ($offsets['moistureOffset'] ?? '0.0') }}% | EC: {{ $offsets['ec'] ?? ($offsets['ecOffset'] ?? '0') }}
                                @else
                                    —
                                @endif
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Action Toolbar --}}
                <div class="pt-3 border-t border-slate-100 flex items-center gap-2">
                    <a
                        href="{{ url('/iot-monitoring?device_id=' . $kit->id) }}"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#0c3c26] hover:bg-[#082819] text-white text-xs font-semibold shadow-2xs transition-colors"
                    >
                        <span>Buka Stasiun</span>
                        <i data-lucide="external-link" class="w-3 h-3"></i>
                    </a>

                    @if(!empty($canManageKits))
                        <button
                            type="button"
                            @click="showBindKit = true"
                            class="p-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 hover:text-slate-900 transition-colors shadow-2xs cursor-pointer"
                            title="{{ $kit->trainerKitInventory ? 'Ganti / Lepas Boks Hardware' : 'Kaitkan Boks Hardware ke Unit Ini' }}"
                        >
                            <i data-lucide="package-plus" class="w-3.5 h-3.5"></i>
                            <span class="sr-only">Kaitkan Boks Hardware</span>
                        </button>
                        <button
                            type="button"
                            @click="showEditWorkstation = true"
                            class="p-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 hover:text-slate-900 transition-colors shadow-2xs cursor-pointer"
                            title="Ubah Nama / Lokasi Penempatan Unit"
                        >
                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                            <span class="sr-only">Ubah Detail Unit</span>
                        </button>
                    @endif

                    @if(!empty($canViewSensitiveMetadata))
                        <button
                            type="button"
                            @click="showCalib = true"
                            class="p-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 hover:text-slate-900 transition-colors shadow-2xs"
                            title="Kalibrasi Offset Sensor"
                        >
                            <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
                            <span class="sr-only">Kalibrasi Sensor</span>
                        </button>
                    @endif

                    @if(!empty($canRotateApiKey))
                        <button
                            type="button"
                            @click="$dispatch('open-confirm-modal', {
                                actionUrl: '{{ route('kits.api-key.rotate', $kit->id) }}',
                                method: 'POST',
                                theme: 'warning',
                                countdown: 0,
                                title: 'Rotasi Kunci API Trainer Kit',
                                badge: 'Keamanan Perangkat',
                                itemName: '{{ $kit->code }} ({{ $kit->name }})',
                                itemDetails: 'Kunci API perangkat lama akan langsung direvokasi secara permanen. Anda perlu memasukkan kunci API baru ke firmware perangkat agar telemetri dapat terhubung kembali.',
                                confirmText: 'Ya, Rotasi Kunci Sekarang'
                            })"
                            class="p-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 hover:text-slate-900 transition-colors shadow-2xs cursor-pointer"
                            title="Rotasi Kunci API Hardware"
                        >
                            <i data-lucide="key" class="w-3.5 h-3.5"></i>
                            <span class="sr-only sm:not-sr-only text-[11px]">Rotasi Key</span>
                        </button>
                    @endif

                    @if(!empty($canReboot))
                        <button
                            type="button"
                            @click="$dispatch('open-confirm-modal', {
                                actionUrl: '{{ route('kits.reboot', $kit->id) }}',
                                method: 'POST',
                                theme: 'info',
                                countdown: 0,
                                title: 'Catat Simulasi Soft-Reboot',
                                badge: 'Simulasi Telemetri',
                                itemName: '{{ $kit->code }} ({{ $kit->name }})',
                                itemDetails: 'Perintah ini akan mencatat log simulasi soft-reboot pada sistem. Karena transport fisik firmware belum terpasang, tidak ada sinyal fisik yang dikirimkan ke trainer kit.',
                                confirmText: 'Ya, Catat Simulasi'
                            })"
                            class="p-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 hover:text-slate-900 transition-colors shadow-2xs cursor-pointer"
                            title="Catat Simulasi Soft-Reboot (Transport Hardware Belum Tersedia)"
                        >
                            <i data-lucide="rotate-cw" class="w-3.5 h-3.5"></i>
                            <span class="sr-only">Catat Simulasi Soft-Reboot</span>
                        </button>
                    @endif
                </div>

                {{-- Calibration Modal (Teacher / Superuser) --}}
                @if(!empty($canViewSensitiveMetadata))
                    <div
                        x-show="showCalib"
                        x-cloak
                        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs"
                    >
                        <div
                            @click.away="showCalib = false"
                            class="bg-white rounded-xl border border-slate-200 shadow-xl max-w-md w-full p-6 space-y-4 text-left"
                        >
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900 font-sans">
                                        Kalibrasi Sensor — {{ $kit->code }}
                                    </h3>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        Penyetelan offset probe 7-in-1 Modbus Serial
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    @click="showCalib = false"
                                    class="text-slate-400 hover:text-slate-600"
                                >
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                </button>
                            </div>

                            <form method="POST" action="{{ route('kits.calibration', $kit->id) }}" class="space-y-4">
                                @csrf
                                <div class="space-y-3">
                                    <div>
                                        <label for="phOffset_{{ $kit->id }}" class="block text-xs font-medium text-slate-700">
                                            Offset Derajat Keasaman (pH)
                                        </label>
                                        <div class="mt-1 flex items-center gap-2">
                                            <input
                                                type="number"
                                                id="phOffset_{{ $kit->id }}"
                                                name="phOffset"
                                                step="0.01"
                                                min="-5"
                                                max="5"
                                                value="{{ $offsets['ph'] ?? ($offsets['phOffset'] ?? '0.0') }}"
                                                required
                                                class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-mono text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26]"
                                            >
                                            <span class="text-xs text-slate-400 font-mono">pH</span>
                                        </div>
                                    </div>

                                    <div>
                                        <label for="moistureOffset_{{ $kit->id }}" class="block text-xs font-medium text-slate-700">
                                            Offset Kelembapan Tanah (Moisture)
                                        </label>
                                        <div class="mt-1 flex items-center gap-2">
                                            <input
                                                type="number"
                                                id="moistureOffset_{{ $kit->id }}"
                                                name="moistureOffset"
                                                step="0.1"
                                                min="-20"
                                                max="20"
                                                value="{{ $offsets['humidity'] ?? ($offsets['moistureOffset'] ?? '0.0') }}"
                                                required
                                                class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-mono text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26]"
                                            >
                                            <span class="text-xs text-slate-400 font-mono">%</span>
                                        </div>
                                    </div>

                                    <div>
                                        <label for="ecOffset_{{ $kit->id }}" class="block text-xs font-medium text-slate-700">
                                            Offset Konduktivitas Listrik (EC)
                                        </label>
                                        <div class="mt-1 flex items-center gap-2">
                                            <input
                                                type="number"
                                                id="ecOffset_{{ $kit->id }}"
                                                name="ecOffset"
                                                step="1"
                                                min="-500"
                                                max="500"
                                                value="{{ $offsets['ec'] ?? ($offsets['ecOffset'] ?? '0') }}"
                                                required
                                                class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-mono text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26]"
                                            >
                                            <span class="text-xs text-slate-400 font-mono">µS/cm</span>
                                        </div>
                                    </div>

                                    <div>
                                        <label for="reason_{{ $kit->id }}" class="block text-xs font-medium text-slate-700">
                                            Catatan / Alasan Kalibrasi
                                        </label>
                                        <input
                                            type="text"
                                            id="reason_{{ $kit->id }}"
                                            name="reason"
                                            placeholder="Misal: Kalibrasi berkala buffer pH 7.00 semester genap"
                                            class="mt-1 w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26]"
                                        >
                                    </div>
                                </div>

                                <div class="p-3 bg-slate-50 rounded-lg text-[11px] text-slate-500 leading-relaxed border border-slate-200/60">
                                    Penyetelan offset dieksekusi secara atomik dan dicatat dalam audit log sekolah. Nilai offset diterapkan pada pembacaan sensor mendatang.
                                </div>

                                <div class="flex items-center justify-end gap-2 pt-2">
                                    <button
                                        type="button"
                                        @click="showCalib = false"
                                        class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-600 hover:bg-slate-50"
                                    >
                                        Batal
                                    </button>
                                    <button
                                        type="submit"
                                        class="px-3.5 py-1.5 rounded-lg bg-[#0c3c26] hover:bg-[#082819] text-white text-xs font-semibold shadow-2xs transition-colors"
                                    >
                                        Simpan Kalibrasi
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif

                @if(!empty($canManageKits))
                    {{-- Modal Pasang / Hubungkan Boks Hardware --}}
                    <div
                        x-show="showBindKit"
                        x-cloak
                        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs"
                    >
                        <div
                            @click.away="showBindKit = false"
                            class="bg-white rounded-2xl shadow-xl border border-slate-200/80 w-full max-w-md p-6 space-y-4"
                        >
                            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                <div>
                                    <h3 class="font-bold text-slate-900 text-sm">Kaitkan / Lepas Boks Hardware</h3>
                                    <p class="text-xs text-slate-500">Unit Operasional: <span class="font-semibold text-slate-700">{{ $kit->name }} ({{ $kit->code }})</span></p>
                                </div>
                                <button
                                    type="button"
                                    @click="showBindKit = false"
                                    class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors"
                                >
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                </button>
                            </div>

                            <form method="POST" action="{{ route('kits.bind-inventory', $kit->id) }}" class="space-y-4">
                                @csrf

                                <div class="bg-slate-50 border border-slate-200/80 rounded-lg p-3 text-xs text-slate-600 leading-relaxed">
                                    Pilih boks fisik Trainer Kit (dari inventaris aset sekolah Anda) yang terhubung ke unit operasional ini.
                                </div>

                                <div class="space-y-1.5">
                                    <label for="inventory_id_{{ $kit->id }}" class="block text-xs font-semibold text-slate-700">
                                        Pilih Unit Boks Fisik (Serial Number)
                                    </label>
                                    <select
                                        name="inventory_id"
                                        id="inventory_id_{{ $kit->id }}"
                                        class="w-full text-xs rounded-lg border-slate-300 focus:border-[#0c3c26] focus:ring-[#0c3c26]"
                                    >
                                        <option value="">-- Kosongkan (Lepas Boks dari Unit Ini) --</option>
                                        @foreach($availableInventories as $inv)
                                            <option
                                                value="{{ $inv->id }}"
                                                @selected($kit->trainerKitInventory?->id === $inv->id)
                                            >
                                                {{ $inv->serial_number }} ({{ $inv->model_name }})
                                                @if($inv->device_id && $inv->device_id !== $kit->id)
                                                    [Terhubung ke {{ $inv->device?->name ?? 'Unit Lain' }}]
                                                @elseif($inv->device_id === $kit->id)
                                                    [Terhubung ke Unit Ini]
                                                @else
                                                    [Tersedia / Belum Terhubung]
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    <p class="text-[11px] text-slate-500">
                                        Memilih boks yang sedang terhubung ke unit lain akan otomatis memindahkannya ke unit ini.
                                    </p>
                                </div>

                                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                                    <button
                                        type="button"
                                        @click="showBindKit = false"
                                        class="px-3.5 py-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-medium transition-colors"
                                    >
                                        Batal
                                    </button>
                                    <button
                                        type="submit"
                                        class="px-3.5 py-1.5 rounded-lg bg-[#0c3c26] hover:bg-[#082819] text-white text-xs font-semibold shadow-2xs transition-colors"
                                    >
                                        Simpan Penempatan
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    {{-- Modal Edit Detail Unit Trainer Kit --}}
                    <div
                        x-show="showEditWorkstation"
                        x-cloak
                        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs"
                    >
                        <div
                            @click.away="showEditWorkstation = false"
                            class="bg-white rounded-2xl shadow-xl border border-slate-200/80 w-full max-w-md p-6 space-y-4 text-left"
                        >
                            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                <div>
                                    <h3 class="font-bold text-slate-900 text-sm">Ubah Detail Unit Trainer Kit</h3>
                                    <p class="text-xs text-slate-500 font-mono">{{ $kit->code }}</p>
                                </div>
                                <button
                                    type="button"
                                    @click="showEditWorkstation = false"
                                    class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors"
                                >
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                </button>
                            </div>

                            <form method="POST" action="{{ route('kits.workstations.update', $kit->id) }}" class="space-y-3.5">
                                @csrf
                                @method('PUT')

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama / Alias Unit Trainer Kit <span class="text-rose-500">*</span></label>
                                    <input
                                        type="text"
                                        name="name"
                                        required
                                        value="{{ $kit->name }}"
                                        class="w-full text-xs bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-800 focus:bg-white focus:border-[#0c3c26]"
                                    >
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Lokasi Penempatan (Opsional)</label>
                                        <input
                                            type="text"
                                            name="bench_location"
                                            value="{{ $kit->bench_location }}"
                                            placeholder="Misal: Greenhouse A, Lab Agronomi"
                                            class="w-full text-xs bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-800 focus:bg-white focus:border-[#0c3c26]"
                                        >
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe Koneksi</label>
                                        <select
                                            name="connection_type"
                                            class="w-full text-xs bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-800"
                                        >
                                            <option value="wifi" @selected(($kit->connection_type ?? 'wifi') === 'wifi')>Wi-Fi</option>
                                            <option value="gsm" @selected($kit->connection_type === 'gsm')>GSM / Seluler</option>
                                            <option value="lora" @selected($kit->connection_type === 'lora')>LoRaWAN</option>
                                        </select>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan</label>
                                    <textarea
                                        name="note"
                                        rows="2"
                                        class="w-full text-xs bg-slate-50 border border-slate-200 rounded-lg p-2.5 text-slate-800"
                                    >{{ $kit->note }}</textarea>
                                </div>

                                <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer pt-1">
                                    <input type="hidden" name="is_active" value="0">
                                    <input
                                        type="checkbox"
                                        name="is_active"
                                        value="1"
                                        @checked($kit->is_active)
                                        class="rounded border-slate-300 text-[#0c3c26] focus:ring-[#0c3c26]"
                                    >
                                    <span>Aktif untuk Jadwal Praktikum &amp; Kelompok Siswa</span>
                                </label>

                                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                                    <button
                                        type="button"
                                        @click="showEditWorkstation = false"
                                        class="px-3.5 py-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-medium transition-colors"
                                    >
                                        Batal
                                    </button>
                                    <button
                                        type="submit"
                                        class="px-3.5 py-1.5 rounded-lg bg-[#0c3c26] hover:bg-[#082819] text-white text-xs font-semibold shadow-2xs transition-colors"
                                    >
                                        Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif
            </div>
        @empty
            <div class="col-span-full py-12 text-center text-slate-400 bg-white rounded-xl border border-dashed border-slate-200 p-8 space-y-3">
                <i data-lucide="cpu" class="w-8 h-8 mx-auto text-slate-300"></i>
                <div>
                    <p class="text-sm font-semibold text-slate-700">Belum Ada Unit Trainer Kit Terdaftar</p>
                    <p class="text-xs text-slate-500 max-w-md mx-auto mt-1">
                        Unit Trainer Kit yang telah diserahkan resmi melalui BAST Makerindo akan otomatis muncul di sini dan siap digunakan.
                    </p>
                </div>
                @if(!empty($isSuperuser))
                    <div>
                        <button
                            type="button"
                            @click="createWorkstationOpen = true"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#0c3c26] hover:bg-[#082819] text-white text-xs font-semibold shadow-2xs transition-colors cursor-pointer"
                        >
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            <span>Daftarkan Unit Manual</span>
                        </button>
                    </div>
                @endif
            </div>
        @endforelse
    </div>

    <x-table-pagination :paginator="$kits" class="rounded-xl border border-slate-200 mt-3" />
    </turbo-frame>

    {{-- SOP Kalibrasi Card --}}
    <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-2xs space-y-2">
        <div class="flex items-center gap-2 text-slate-800 font-semibold text-sm">
            <i data-lucide="wrench" class="w-4 h-4 text-slate-500"></i>
            <span>SOP Kalibrasi Sensor 7-in-1 Modbus Serial</span>
        </div>
        <p class="text-xs text-slate-600 leading-relaxed max-w-4xl">
            Kalibrasi probe sensor tanah dilakukan secara berkala menggunakan larutan standar buffer pH 4.01, 7.00, dan 9.21 serta larutan kalibrasi konduktivitas listrik (EC) 1413 µS/cm sebelum modul praktikum semester baru dimulai untuk menjaga akurasi pembacaan agronomi.
        </p>
    </div>

    @if(!empty($isSuperuser))
        {{-- Modal Tambah Unit Trainer Kit Manual --}}
        <div
            x-show="createWorkstationOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
        >
            <div
                @click.away="createWorkstationOpen = false"
                class="bg-white rounded-2xl shadow-xl border border-slate-200/80 w-full max-w-lg p-6 space-y-4 text-left"
            >
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="font-bold text-slate-900 text-sm">Daftarkan Unit Trainer Kit Manual</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Tambahkan unit operasional Trainer Kit ke sekolah target (untuk unit legacy atau non-BAST).</p>
                    </div>
                    <button
                        type="button"
                        @click="createWorkstationOpen = false"
                        class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors"
                    >
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('kits.workstations.store') }}" class="space-y-3.5">
                    @csrf

                    @if(!empty($isSuperuser) && $schools->isNotEmpty())
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                Sekolah Pemilik <span class="text-rose-500">*</span>
                            </label>
                            <select
                                name="school_id"
                                required
                                class="w-full text-xs bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-800 focus:bg-white focus:border-[#0c3c26]"
                            >
                                <option value="">-- Pilih Sekolah --</option>
                                @foreach($schools as $school)
                                    <option value="{{ $school->id }}" @selected((string) $selectedSchoolId === (string) $school->id)>
                                        {{ $school->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                Nama / Alias Unit <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                name="name"
                                required
                                placeholder="Misal: Bitanic Trainer Kit V2 - 001"
                                class="w-full text-xs bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-800 focus:bg-white focus:border-[#0c3c26]"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                Kode Unit (Opsional)
                            </label>
                            <input
                                type="text"
                                name="code"
                                placeholder="Otomatis jika dikosongkan"
                                class="w-full text-xs bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-800 font-mono focus:bg-white focus:border-[#0c3c26]"
                            >
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Lokasi Penempatan (Opsional)</label>
                            <input
                                type="text"
                                name="bench_location"
                                placeholder="Misal: Lab Agronomi, Greenhouse A"
                                class="w-full text-xs bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-800 focus:bg-white focus:border-[#0c3c26]"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe Koneksi</label>
                            <select
                                name="connection_type"
                                class="w-full text-xs bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-800"
                            >
                                <option value="wifi">Wi-Fi</option>
                                <option value="gsm">GSM / Seluler</option>
                                <option value="lora">LoRaWAN</option>
                            </select>
                        </div>
                    </div>

                    @if($availableInventories->whereNull('device_id')->isNotEmpty())
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                Kaitkan Boks Fisik (Opsional)
                            </label>
                            <select
                                name="inventory_id"
                                class="w-full text-xs bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-800"
                            >
                                <option value="">-- Belum Dikaitkan Boks Fisik --</option>
                                @foreach($availableInventories->whereNull('device_id') as $inv)
                                    <option value="{{ $inv->id }}">
                                        {{ $inv->serial_number }} ({{ $inv->model_name }}) [Tersedia]
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan</label>
                        <textarea
                            name="note"
                            rows="2"
                            placeholder="Catatan teknis penggunaan atau sensor..."
                            class="w-full text-xs bg-slate-50 border border-slate-200 rounded-lg p-2.5 text-slate-800"
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button
                            type="button"
                            @click="createWorkstationOpen = false"
                            class="px-3.5 py-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-medium transition-colors"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="px-4 py-1.5 rounded-lg bg-[#0c3c26] hover:bg-[#082819] text-white text-xs font-semibold shadow-2xs transition-colors"
                        >
                            Simpan Unit Trainer Kit
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
