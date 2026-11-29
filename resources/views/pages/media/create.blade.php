@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Breadcrumb & Navigation -->
    <div class="flex items-center gap-2 text-xs text-slate-500">
        <a href="{{ route('media.index') }}" class="hover:text-slate-800 font-medium">Media Tanam</a>
        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-400"></i>
        <span class="text-slate-800 font-semibold">Tambah Plot</span>
    </div>

    <!-- Header (Unboxed, Bitanic Standard) -->
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight font-sans">
            Tambah Plot Media Tanam
        </h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">
            Daftarkan plot substrat media tanam dan hubungkan dengan stasiun Trainer Kit untuk evaluasi agronomi ATPH 4.0.
        </p>
    </div>

    <!-- Form Surface -->
    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-2xs p-5 sm:p-6">
        <form action="{{ route('media.store') }}" method="POST" class="space-y-5" x-data="{
            selectedPlants: {{ json_encode(old('plants', ['Cabai Merah Keriting'])) }},
            selectedFromDropdown: '',
            customPlant: '',
            addPlant(name) {
                const trimmed = (name || '').trim();
                if (trimmed && !this.selectedPlants.includes(trimmed)) {
                    this.selectedPlants.push(trimmed);
                }
            },
            addCustomPlant() {
                this.addPlant(this.customPlant);
                this.customPlant = '';
            },
            removePlant(index) {
                this.selectedPlants.splice(index, 1);
            }
        }">
            @csrf

            <!-- Superuser School Selector -->
            @if($isSuperuser)
                <div class="space-y-1.5 p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-100">
                    <label for="school_id" class="block text-xs font-bold text-indigo-900">
                        Sekolah Pemilik Plot <span class="text-rose-500">*</span>
                    </label>
                    <select
                        name="school_id"
                        id="school_id"
                        required
                        onchange="window.location.href = '{{ route('media.create') }}?school_id=' + this.value"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-indigo-200 text-xs text-slate-900 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 transition-colors cursor-pointer"
                    >
                        <option value="">-- Pilih Sekolah --</option>
                        @foreach($schools as $sch)
                            <option value="{{ $sch->id }}" {{ (string) old('school_id', $targetSchoolId) === (string) $sch->id ? 'selected' : '' }}>
                                {{ $sch->name }} (NPSN: {{ $sch->npsn }})
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-indigo-700">
                        Memilih sekolah akan otomatis menyinkronkan daftar Trainer Kit IoT dan racikan tanah milik sekolah yang bersangkutan.
                    </p>
                    @error('school_id')
                        <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <!-- Plot Name -->
            <div class="space-y-1.5">
                <label for="name" class="block text-xs font-semibold text-slate-700">
                    Nama Plot / Media Tanam <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    name="name"
                    id="name"
                    value="{{ old('name') }}"
                    required
                    placeholder="Contoh: Bedengan Hidroponik A1 Substrat Cocopeat"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] transition-colors @error('name') border-rose-300 bg-rose-50/50 @enderror"
                >
                @error('name')
                    <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Associated Trainer Kit Device -->
            <div class="space-y-1.5">
                <label for="device_id" class="block text-xs font-semibold text-slate-700">
                    Stasiun Trainer Kit IoT (Opsional)
                </label>
                <select
                    name="device_id"
                    id="device_id"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] transition-colors @error('device_id') border-rose-300 bg-rose-50/50 @enderror cursor-pointer"
                >
                    <option value="">-- Tanpa Unit Trainer Kit (Gunakan Estimasi Standar) --</option>
                    @foreach($devices as $device)
                        <option value="{{ $device->id }}" {{ (string) old('device_id', $preselectedDeviceId ?? '') === (string) $device->id ? 'selected' : '' }}>
                            {{ $device->code }} — {{ $device->name }}{{ $device->bench_location ? ' (' . $device->bench_location . ')' : '' }}
                        </option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-500">
                    Jika unit dipilih, telemetri sensor Modbus terakhir dari Unit Trainer Kit ini akan digunakan untuk evaluasi kondisi tanah secara live.
                </p>
                @error('device_id')
                    <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Soil Type Selection (Standar Agronomi) -->
            <div class="space-y-1.5">
                <label for="soil_type_id" class="block text-xs font-semibold text-slate-700">
                    Jenis Tanah / Substrat Media (Acuan Agronomi)
                </label>
                <select
                    name="soil_type_id"
                    id="soil_type_id"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] transition-colors @error('soil_type_id') border-rose-300 bg-rose-50/50 @enderror cursor-pointer"
                >
                    <option value="">-- Pilih Jenis Tanah / Substrat (Opsional) --</option>
                    @php
                        $globalSoils = $soilTypes->where('is_global', true);
                        $schoolSoils = $soilTypes->where('is_global', false);
                    @endphp
                    @if($globalSoils->isNotEmpty())
                        <optgroup label="Standar Baku Nasional ATPH 4.0">
                            @foreach($globalSoils as $soil)
                                <option value="{{ $soil->id }}" {{ (string) old('soil_type_id') === (string) $soil->id ? 'selected' : '' }}>
                                    {{ $soil->name }} (pH {{ number_format($soil->ideal_ph_min, 1) }}–{{ number_format($soil->ideal_ph_max, 1) }}, EC {{ number_format($soil->ideal_ec_min, 0) }}–{{ number_format($soil->ideal_ec_max, 0) }})
                                </option>
                            @endforeach
                        </optgroup>
                    @endif
                    @if($schoolSoils->isNotEmpty())
                        <optgroup label="Racikan Khusus Sekolah">
                            @foreach($schoolSoils as $soil)
                                <option value="{{ $soil->id }}" {{ (string) old('soil_type_id') === (string) $soil->id ? 'selected' : '' }}>
                                    {{ $soil->name }} (pH {{ number_format($soil->ideal_ph_min, 1) }}–{{ number_format($soil->ideal_ph_max, 1) }}, EC {{ number_format($soil->ideal_ec_min, 0) }}–{{ number_format($soil->ideal_ec_max, 0) }})
                                </option>
                            @endforeach
                        </optgroup>
                    @endif
                </select>
                <p class="text-[11px] text-slate-500">
                    Menghubungkan plot dengan Master Jenis Tanah membantu evaluasi kecocokan pH, EC, dan kelembapan media secara otomatis.
                </p>
                @error('soil_type_id')
                    <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Activity Schedule Selection (Tautan Jadwal Praktikum) -->
            <div class="space-y-1.5">
                <label for="activity_schedule_id" class="block text-xs font-semibold text-slate-700">
                    Jadwal Praktikum Terkait (Opsional)
                </label>
                <select
                    name="activity_schedule_id"
                    id="activity_schedule_id"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] transition-colors @error('activity_schedule_id') border-rose-300 bg-rose-50/50 @enderror cursor-pointer"
                >
                    <option value="">-- Tidak Ditautkan ke Jadwal Khusus --</option>
                    @foreach($schedules ?? collect() as $sched)
                        <option value="{{ $sched->id }}" {{ (string) old('activity_schedule_id', $preselectedScheduleId ?? '') === (string) $sched->id ? 'selected' : '' }}>
                            {{ $sched->activity_date ? $sched->activity_date->format('d/m/Y') : '—' }} · {{ substr((string) $sched->start_time, 0, 5) }} · {{ $sched->title }}{{ $sched->classroom ? ' ('.$sched->classroom->name.')' : '' }}
                        </option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-500">
                    Menghubungkan plot ke sesi jadwal praktikum memudahkan guru dan praktikan melacak media tanam per pertemuan.
                </p>
                @error('activity_schedule_id')
                    <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Plants Selection -->
            <div class="space-y-3">
                <label class="block text-xs font-semibold text-slate-700">
                    Tanaman yang Dibudidayakan <span class="text-rose-500">*</span>
                </label>

                <!-- Categorized Dropdown Selector -->
                <div class="space-y-1.5">
                    <span class="text-[11px] font-medium text-slate-600">Pilih dari Katalog Komoditas Master:</span>
                    <select
                        x-model="selectedFromDropdown"
                        @change="if(selectedFromDropdown) { addPlant(selectedFromDropdown); selectedFromDropdown = ''; }"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-900 bg-white focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] transition-colors cursor-pointer"
                    >
                        <option value="">-- Pilih Komoditas Tanaman (22 Standar Nasional &amp; Varietas Lokal) --</option>
                        @php
                            $groupedCrops = $cropTypes->groupBy(fn($c) => $c->category ?: 'Komoditas Lainnya');
                        @endphp
                        @foreach($groupedCrops as $catName => $crops)
                            <optgroup label="{{ $catName }}">
                                @foreach($crops as $crop)
                                    <option value="{{ $crop->name }}">
                                        {{ $crop->name }} {{ $crop->scientific_name ? '('.$crop->scientific_name.')' : '' }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>

                <!-- Popular Quick Pills -->
                <div class="space-y-1">
                    <span class="text-[11px] text-slate-500">Pilihan Cepat Komoditas Vokasi Populer:</span>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach(['Cabai Merah Keriting', 'Tomat Cherry', 'Bawang Merah', 'Pakcoy Hidroponik', 'Melon Golden', 'Selada Keriting'] as $popCrop)
                            <button
                                type="button"
                                @click="addPlant('{{ $popCrop }}')"
                                :class="selectedPlants.includes('{{ $popCrop }}') ? 'bg-[#0c3c26] text-white border-[#0c3c26]' : 'bg-slate-50 text-slate-700 border-slate-200/80 hover:bg-slate-100'"
                                class="px-2.5 py-1 rounded-lg border text-[11px] font-medium transition-colors cursor-pointer"
                            >
                                + {{ $popCrop }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Custom plant input -->
                <div class="space-y-1">
                    <span class="text-[11px] text-slate-500">Atau Tambahkan Komoditas Lainnya:</span>
                    <div class="flex gap-2">
                        <input
                            type="text"
                            x-model="customPlant"
                            @keydown.enter.prevent="addCustomPlant()"
                            placeholder="Ketik nama varietas baru lalu tekan Tambah..."
                            class="flex-1 px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] transition-colors"
                        >
                        <button
                            type="button"
                            @click="addCustomPlant()"
                            class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition-colors cursor-pointer"
                        >
                            Tambah
                        </button>
                    </div>
                </div>

                <!-- Selected plants tags -->
                <div class="p-3.5 rounded-xl bg-slate-50/70 border border-slate-200/80 space-y-2">
                    <span class="text-[11px] font-semibold text-slate-700 block">Komoditas Terpilih dalam Plot:</span>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="(plant, index) in selectedPlants" :key="index">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-medium">
                                <span x-text="plant"></span>
                                <input type="hidden" name="plants[]" :value="plant">
                                <button
                                    type="button"
                                    @click="removePlant(index)"
                                    class="text-emerald-700 hover:text-rose-600 font-bold ml-1 text-xs cursor-pointer"
                                    title="Hapus tanaman"
                                >
                                    &times;
                                </button>
                            </span>
                        </template>
                        <template x-if="selectedPlants.length === 0">
                            <span class="text-xs text-slate-400 italic">Belum ada tanaman yang dipilih. Pilih dari katalog komoditas atau ketik nama tanaman di atas.</span>
                        </template>
                    </div>
                </div>

                @error('plants')
                    <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
                @enderror
                @error('plants.*')
                    <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Action Buttons -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <a
                    href="{{ route('media.index') }}"
                    class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-medium text-slate-700 transition-colors cursor-pointer shadow-xs"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    class="px-5 py-2.5 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white text-xs font-semibold shadow-xs transition-colors flex items-center gap-2 cursor-pointer"
                >
                    <i data-lucide="check" class="w-4 h-4"></i>
                    <span>Simpan Media Tanam</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
