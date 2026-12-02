@php
    $isEdit = ($mode ?? 'create') === 'edit';
    $initialPlants = old('plants', $isEdit ? ($media->plants ?? []) : ['Cabai Merah Keriting']);
    $initialDeviceId = (string) old('device_id', $isEdit ? ($media->device_id ?? '') : ($preselectedDeviceId ?? ''));
    $initialScheduleId = (string) old('activity_schedule_id', $isEdit ? ($media->activity_schedule_id ?? '') : ($preselectedScheduleId ?? ''));
    $initialSoilId = (string) old('soil_type_id', $isEdit ? ($media->soil_type_id ?? '') : '');

    $scheduleDeviceMap = ($schedules ?? collect())->mapWithKeys(function ($s) {
        return [(string) $s->id => $s->device_id ? (string) $s->device_id : ''];
    })->all();

    $soilBoundsMap = ($soilTypes ?? collect())->mapWithKeys(function ($soil) {
        return [(string) $soil->id => [
            'name' => $soil->name,
            'is_global' => (bool) $soil->is_global,
            'ph' => ($soil->ideal_ph_min !== null && $soil->ideal_ph_max !== null)
                ? number_format((float) $soil->ideal_ph_min, 1).'–'.number_format((float) $soil->ideal_ph_max, 1)
                : null,
            'moisture' => ($soil->ideal_moisture_min !== null && $soil->ideal_moisture_max !== null)
                ? number_format((float) $soil->ideal_moisture_min, 0).'–'.number_format((float) $soil->ideal_moisture_max, 0).'%'
                : null,
            'ec' => ($soil->ideal_ec_min !== null && $soil->ideal_ec_max !== null)
                ? number_format((float) $soil->ideal_ec_min, 0).'–'.number_format((float) $soil->ideal_ec_max, 0).' µS/cm'
                : null,
        ]];
    })->all();

    $catalogCropNames = ($cropTypes ?? collect())
        ->map(fn ($c) => mb_strtolower(trim((string) $c->name), 'UTF-8'))
        ->values()
        ->all();

    $globalSoils = ($soilTypes ?? collect())->where('is_global', true);
    $schoolSoils = ($soilTypes ?? collect())->where('is_global', false);
    $groupedCrops = ($cropTypes ?? collect())->groupBy(fn ($c) => $c->category ?: 'Komoditas Lainnya');
@endphp

<form
    action="{{ $action }}"
    method="POST"
    class="space-y-6"
    x-data="{
        selectedPlants: @js(array_values($initialPlants)),
        selectedFromDropdown: '',
        customPlant: '',
        selectedScheduleId: @js($initialScheduleId),
        selectedDeviceId: @js($initialDeviceId),
        selectedSoilId: @js($initialSoilId),
        autoSyncedDevice: false,
        scheduleDeviceMap: @js($scheduleDeviceMap),
        soilBoundsMap: @js($soilBoundsMap),
        catalogNames: @js($catalogCropNames),

        onScheduleChange() {
            const devId = this.scheduleDeviceMap[String(this.selectedScheduleId)] || '';
            if (devId && !this.selectedDeviceId) {
                this.selectedDeviceId = devId;
                this.autoSyncedDevice = true;
            } else if (!this.selectedScheduleId) {
                this.autoSyncedDevice = false;
            }
        },
        get activeSoilPreview() {
            if (!this.selectedSoilId) return null;
            return this.soilBoundsMap[String(this.selectedSoilId)] || null;
        },
        isCatalogPlant(name) {
            return this.catalogNames.includes((name || '').trim().toLowerCase());
        },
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
    }"
>
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    @if(! $isEdit && !empty($isSuperuser))
        <div class="p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="space-y-0.5">
                <label for="school_id" class="block text-xs font-bold text-indigo-900">
                    Sekolah Pemilik Plot <span class="text-rose-500">*</span>
                </label>
                <p class="text-[11px] text-indigo-700">
                    Mengganti sekolah akan menyinkronkan daftar Trainer Kit, jadwal, dan racikan tanah sekolah terkait.
                </p>
            </div>
            <div class="w-full sm:w-80 shrink-0">
                <select
                    name="school_id"
                    id="school_id"
                    required
                    onchange="window.location.href = '{{ route('media.create') }}?school_id=' + this.value"
                    class="w-full px-3.5 py-2 rounded-xl border border-indigo-200 text-xs text-slate-900 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 transition-colors cursor-pointer"
                >
                    <option value="">-- Pilih Sekolah --</option>
                    @foreach($schools as $sch)
                        <option value="{{ $sch->id }}" {{ (string) old('school_id', $targetSchoolId) === (string) $sch->id ? 'selected' : '' }}>
                            {{ $sch->name }} (NPSN: {{ $sch->npsn }})
                        </option>
                    @endforeach
                </select>
                @error('school_id')
                    <p class="text-[11px] text-rose-600 font-medium mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- PANEL KIRI: Identitas Plot, Relasi Jadwal, Trainer Kit & Substrat -->
        <div class="lg:col-span-6 space-y-4 lg:pr-6 lg:border-r lg:border-slate-100">
            <div class="flex items-center gap-2 pb-2 border-b border-slate-100">
                <span class="w-6 h-6 rounded-lg bg-emerald-50 border border-emerald-200/80 text-emerald-700 flex items-center justify-center text-xs font-bold">1</span>
                <div>
                    <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Identitas &amp; Relasi Perangkat</h2>
                    <p class="text-[11px] text-slate-500">Hubungkan plot dengan jadwal, stasiun IoT, dan substrat tanah.</p>
                </div>
            </div>

            <!-- Plot Name -->
            <div class="space-y-1.5">
                <label for="name" class="block text-xs font-semibold text-slate-700">
                    Nama Plot / Media Tanam <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    name="name"
                    id="name"
                    value="{{ old('name', $isEdit ? $media->name : '') }}"
                    required
                    placeholder="Contoh: Bedengan Hidroponik A1 Substrat Cocopeat"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] transition-colors @error('name') border-rose-300 bg-rose-50/50 @enderror"
                >
                @error('name')
                    <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Activity Schedule Selection -->
            <div class="space-y-1.5">
                <label for="activity_schedule_id" class="block text-xs font-semibold text-slate-700">
                    Jadwal Praktikum Terkait (Opsional)
                </label>
                <select
                    name="activity_schedule_id"
                    id="activity_schedule_id"
                    x-model="selectedScheduleId"
                    @change="onScheduleChange()"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-900 bg-white focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] transition-colors @error('activity_schedule_id') border-rose-300 bg-rose-50/50 @enderror cursor-pointer"
                >
                    <option value="">-- Tidak Ditautkan ke Jadwal Khusus --</option>
                    @foreach($schedules ?? collect() as $sched)
                        <option value="{{ $sched->id }}" {{ $initialScheduleId === (string) $sched->id ? 'selected' : '' }}>
                            {{ $sched->activity_date ? $sched->activity_date->format('d/m/Y') : '—' }} · {{ substr((string) $sched->start_time, 0, 5) }} · {{ $sched->title }}{{ $sched->classroom ? ' ('.$sched->classroom->name.')' : '' }}
                        </option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-500">
                    Memilih jadwal yang memiliki unit Trainer Kit akan otomatis menyarankan stasiun IoT di bawah.
                </p>
                @error('activity_schedule_id')
                    <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Associated Trainer Kit Device -->
            <div class="space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <label for="device_id" class="block text-xs font-semibold text-slate-700">
                        Stasiun Trainer Kit IoT (Opsional)
                    </label>
                    <span
                        x-show="autoSyncedDevice"
                        x-cloak
                        class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-md"
                    >
                        Sinkron dari jadwal
                    </span>
                </div>
                <select
                    name="device_id"
                    id="device_id"
                    x-model="selectedDeviceId"
                    @change="autoSyncedDevice = false"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-900 bg-white focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] transition-colors @error('device_id') border-rose-300 bg-rose-50/50 @enderror cursor-pointer"
                >
                    <option value="">-- Tanpa Unit Trainer Kit (Gunakan Estimasi Standar) --</option>
                    @foreach($devices as $device)
                        <option value="{{ $device->id }}" {{ $initialDeviceId === (string) $device->id ? 'selected' : '' }}>
                            {{ $device->code }} — {{ $device->name }}{{ $device->bench_location ? ' (' . $device->bench_location . ')' : '' }}
                        </option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-500">
                    Plot terbaru pada stasiun IoT ini otomatis menjadi acuan aktif di halaman Monitoring &amp; Analitik.
                </p>
                @error('device_id')
                    <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Soil Type Selection -->
            <div class="space-y-1.5">
                <label for="soil_type_id" class="block text-xs font-semibold text-slate-700">
                    Jenis Tanah / Substrat Media (Acuan Agronomi)
                </label>
                <select
                    name="soil_type_id"
                    id="soil_type_id"
                    x-model="selectedSoilId"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-900 bg-white focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] transition-colors @error('soil_type_id') border-rose-300 bg-rose-50/50 @enderror cursor-pointer"
                >
                    <option value="">-- Pilih Jenis Tanah / Substrat (Opsional) --</option>
                    @if($globalSoils->isNotEmpty())
                        <optgroup label="Standar Baku Nasional ATPH 4.0">
                            @foreach($globalSoils as $soil)
                                <option value="{{ $soil->id }}" {{ $initialSoilId === (string) $soil->id ? 'selected' : '' }}>
                                    {{ $soil->name }} (pH {{ number_format((float) $soil->ideal_ph_min, 1) }}–{{ number_format((float) $soil->ideal_ph_max, 1) }})
                                </option>
                            @endforeach
                        </optgroup>
                    @endif
                    @if($schoolSoils->isNotEmpty())
                        <optgroup label="Racikan Khusus Sekolah">
                            @foreach($schoolSoils as $soil)
                                <option value="{{ $soil->id }}" {{ $initialSoilId === (string) $soil->id ? 'selected' : '' }}>
                                    {{ $soil->name }} (pH {{ number_format((float) $soil->ideal_ph_min, 1) }}–{{ number_format((float) $soil->ideal_ph_max, 1) }})
                                </option>
                            @endforeach
                        </optgroup>
                    @endif
                </select>

                <!-- Dynamic Soil Target Preview -->
                <template x-if="activeSoilPreview">
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 text-[11px] text-slate-600 flex flex-wrap items-center gap-x-3 gap-y-1 font-tabular">
                        <span class="font-semibold text-slate-800" x-text="activeSoilPreview.name + ':'"></span>
                        <template x-if="activeSoilPreview.ph">
                            <span>pH <strong class="text-slate-800" x-text="activeSoilPreview.ph"></strong></span>
                        </template>
                        <template x-if="activeSoilPreview.moisture">
                            <span>Lengas <strong class="text-slate-800" x-text="activeSoilPreview.moisture"></strong></span>
                        </template>
                        <template x-if="activeSoilPreview.ec">
                            <span>EC <strong class="text-slate-800" x-text="activeSoilPreview.ec"></strong></span>
                        </template>
                    </div>
                </template>

                @error('soil_type_id')
                    <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- PANEL KANAN: Pemilihan Komoditas Tanaman -->
        <div class="lg:col-span-6 space-y-4">
            <div class="flex items-center gap-2 pb-2 border-b border-slate-100">
                <span class="w-6 h-6 rounded-lg bg-emerald-50 border border-emerald-200/80 text-emerald-700 flex items-center justify-center text-xs font-bold">2</span>
                <div>
                    <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Komoditas Tanaman <span class="text-rose-500">*</span></h2>
                    <p class="text-[11px] text-slate-500">Pilih dari katalog baku untuk evaluasi ambang batas spesifik, atau tambah custom.</p>
                </div>
            </div>

            <!-- Categorized Dropdown Selector -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-slate-700">Katalog Komoditas Master</label>
                <select
                    x-model="selectedFromDropdown"
                    @change="if(selectedFromDropdown) { addPlant(selectedFromDropdown); selectedFromDropdown = ''; }"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-900 bg-white focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] transition-colors cursor-pointer"
                >
                    <option value="">-- Pilih Komoditas Tanaman (Standar Nasional &amp; Varietas Lokal) --</option>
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
            <div class="space-y-1.5">
                <span class="text-[11px] font-medium text-slate-600 block">Pilihan Cepat Komoditas Vokasi:</span>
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
            <div class="space-y-1.5">
                <span class="text-[11px] font-medium text-slate-600 block">Atau Tambahkan Varietas Lainnya:</span>
                <div class="flex gap-2">
                    <input
                        type="text"
                        x-model="customPlant"
                        @keydown.enter.prevent="addCustomPlant()"
                        placeholder="Ketik nama varietas lalu tekan Tambah..."
                        class="flex-1 px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] transition-colors"
                    >
                    <button
                        type="button"
                        @click="addCustomPlant()"
                        class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition-colors cursor-pointer shrink-0"
                    >
                        Tambah
                    </button>
                </div>
            </div>

            <!-- Selected plants tags -->
            <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/80 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-semibold text-slate-700">Komoditas Terpilih (<span class="font-tabular" x-text="selectedPlants.length"></span>/20)</span>
                    <span class="text-[10px] text-slate-500">Hijau = Terkalibrasi Katalog</span>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <template x-for="(plant, index) in selectedPlants" :key="index">
                        <span
                            :class="isCatalogPlant(plant)
                                ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
                                : 'bg-white border-slate-200 text-slate-700'"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-xs font-medium"
                        >
                            <span
                                :class="isCatalogPlant(plant) ? 'bg-emerald-500' : 'bg-slate-400'"
                                class="w-1.5 h-1.5 rounded-full shrink-0"
                                :title="isCatalogPlant(plant) ? 'Memiliki acuan baku di Katalog Tanaman' : 'Varietas custom (menggunakan acuan tanah/standar)'"
                            ></span>
                            <span x-text="plant"></span>
                            <input type="hidden" name="plants[]" :value="plant">
                            <button
                                type="button"
                                @click="removePlant(index)"
                                class="text-slate-400 hover:text-rose-600 font-bold ml-0.5 text-xs cursor-pointer"
                                title="Hapus tanaman"
                            >
                                &times;
                            </button>
                        </span>
                    </template>
                    <template x-if="selectedPlants.length === 0">
                        <span class="text-xs text-slate-400 italic">Belum ada tanaman yang dipilih. Pilih dari katalog atau ketik nama tanaman di atas.</span>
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
            <span>{{ $submitLabel ?? 'Simpan Media Tanam' }}</span>
        </button>
    </div>
</form>
