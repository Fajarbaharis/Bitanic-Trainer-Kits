@php
    $isEdit = ($mode ?? 'create') === 'edit';
    $inModal = (bool) ($inModal ?? false);
    $initialMode = old('_form_mode', $isEdit ? 'edit' : 'create');
    $initialAction = old('_form_action', $action);
    $initialName = (string) old('name', $isEdit ? $media->name : '');

    $oldPlants = old('plants');
    if (is_array($oldPlants) && ! empty($oldPlants)) {
        $initialPlant = (string) reset($oldPlants);
    } elseif ($isEdit && ! empty($media->plants)) {
        $initialPlant = (string) $media->plants[0];
    } else {
        $initialPlant = 'Cabai Merah Keriting';
    }

    $initialSoilId = (string) old('soil_type_id', $isEdit ? ($media->soil_type_id ?? '') : '');
    $initialPlantedAt = (string) old('planted_at', $isEdit ? ($media->planted_at?->format('Y-m-d') ?? '') : '');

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

    $cropCatalogItems = ($cropTypes ?? collect())
        ->map(fn ($c) => [
            'name' => (string) $c->name,
            'scientific_name' => (string) ($c->scientific_name ?? ''),
            'category' => (string) ($c->parent?->name ?? ($c->category ?: 'Komoditas Lainnya')),
        ])
        ->values()
        ->all();

    $globalSoils = ($soilTypes ?? collect())->where('is_global', true);
    $schoolSoils = ($soilTypes ?? collect())->where('is_global', false);
@endphp

<form
    action="{{ $initialAction }}"
    :action="formAction"
    method="POST"
    class="space-y-6"
    @media-form-reset.window="applyFormPayload($event.detail)"
    x-data="{
        formMode: @js($initialMode),
        formAction: @js($initialAction),
        plotName: @js($initialName),
        selectedPlant: @js($initialPlant),
        customPlant: '',
        cropSearch: '',
        cropDropdownOpen: false,
        cropCatalog: @js($cropCatalogItems),
        selectedSoilId: @js($initialSoilId),
        plantedAt: @js($initialPlantedAt),
        soilBoundsMap: @js($soilBoundsMap),
        catalogNames: @js($catalogCropNames),

        applyFormPayload(payload) {
            if (!payload) return;
            this.formMode = payload.mode || 'create';
            this.formAction = payload.action || @js($action);
            this.plotName = payload.name || '';
            this.selectedSoilId = payload.soil_type_id ? String(payload.soil_type_id) : '';
            this.plantedAt = payload.planted_at ? String(payload.planted_at) : '';
            if (payload.plant) {
                this.selectedPlant = String(payload.plant);
            } else if (Array.isArray(payload.plants) && payload.plants.length > 0) {
                this.selectedPlant = String(payload.plants[0]);
            } else {
                this.selectedPlant = this.formMode === 'create' ? 'Cabai Merah Keriting' : '';
            }
            this.customPlant = '';
            this.cropSearch = '';
            this.cropDropdownOpen = false;
        },
        get activeSoilPreview() {
            if (!this.selectedSoilId) return null;
            return this.soilBoundsMap[String(this.selectedSoilId)] || null;
        },
        get filteredCropGroups() {
            const q = (this.cropSearch || '').trim().toLowerCase();
            const groups = {};
            for (const item of this.cropCatalog) {
                if (q) {
                    const haystack = (item.name + ' ' + item.scientific_name + ' ' + item.category).toLowerCase();
                    if (!haystack.includes(q)) continue;
                }
                if (!groups[item.category]) {
                    groups[item.category] = [];
                }
                groups[item.category].push(item);
            }
            return Object.entries(groups).map(([category, items]) => ({ category, items }));
        },
        isCatalogPlant(name) {
            return this.catalogNames.includes((name || '').trim().toLowerCase());
        },
        selectPlant(name) {
            const trimmed = (name || '').trim();
            if (trimmed) {
                this.selectedPlant = trimmed;
                this.cropDropdownOpen = false;
            }
        },
        applyCustomPlant() {
            const trimmed = (this.customPlant || '').trim();
            if (trimmed) {
                this.selectedPlant = trimmed;
                this.customPlant = '';
            }
        }
    }"
>
    @csrf
    <input type="hidden" name="_form_mode" :value="formMode">
    <input type="hidden" name="_form_action" :value="formAction">
    <input type="hidden" name="_redirect_tab" value="catalog">
    <input type="hidden" name="preserve_placement" value="1">
    <template x-if="formMode === 'edit'">
        <input type="hidden" name="_method" value="PUT">
    </template>

    @if(! $isEdit && !empty($isSuperuser))
        <div x-show="formMode === 'create'" class="p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="space-y-0.5">
                <label for="school_id" class="block text-xs font-bold text-indigo-900">
                    Sekolah Pemilik Media Tanam <span class="text-rose-500">*</span>
                </label>
                <p class="text-[11px] text-indigo-700">
                    Mengganti sekolah akan menyinkronkan katalog tanaman dan racikan tanah sekolah terkait.
                </p>
            </div>
            <div class="w-full sm:w-80 shrink-0">
                <select
                    name="school_id"
                    id="school_id"
                    :required="formMode === 'create'"
                    onchange="window.location.href = '{{ $inModal ? route('media.index', ['tab' => 'catalog', 'create' => 1]) . '&school_id=' : route('media.create') . '?school_id=' }}' + this.value"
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
        <!-- PANEL KIRI: Identitas Media & Substrat Tanah -->
        <div class="lg:col-span-6 space-y-4 lg:pr-6 lg:border-r lg:border-slate-100">
            <div class="flex items-center gap-2 pb-2 border-b border-slate-100">
                <span class="w-6 h-6 rounded-lg bg-emerald-50 border border-emerald-200/80 text-emerald-700 flex items-center justify-center text-xs font-bold">1</span>
                <div>
                    <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Identitas &amp; Substrat Media</h2>
                    <p class="text-[11px] text-slate-500">Tentukan nama racikan media dan jenis tanah/substratnya.</p>
                </div>
            </div>

            <!-- Media Name -->
            <div class="space-y-1.5">
                <label for="name" class="block text-xs font-semibold text-slate-700">
                    Nama Media Tanam <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    name="name"
                    id="name"
                    x-model="plotName"
                    required
                    placeholder="Contoh: Racikan Cocopeat + Sekam Cabai A1"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] transition-colors @error('name') border-rose-300 bg-rose-50/50 @enderror"
                >
                @error('name')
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

            <!-- Planting Start Date (for HST tracking) -->
            <div class="space-y-1.5">
                <label for="planted_at" class="block text-xs font-semibold text-slate-700">
                    Tanggal Mulai Tanam (Opsional — untuk hitung HST)
                </label>
                <input
                    type="date"
                    name="planted_at"
                    id="planted_at"
                    x-model="plantedAt"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-900 bg-white focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] transition-colors font-tabular"
                >
                <p class="text-[11px] text-slate-500">
                    Jika diisi, sistem otomatis menghitung <strong>HST (Hari Setelah Tanam)</strong> dan progres menuju panen sesuai standar umur komoditas.
                </p>
            </div>

            <div class="p-3 rounded-xl bg-emerald-50/60 border border-emerald-200/70 text-[11px] text-emerald-900 leading-relaxed">
                Media tanam yang dibuat di sini bisa langsung dipasangkan ke laci <strong>Media 1, 2, atau 3</strong> pada tab <strong>Penempatan Trainer Kit</strong>.
            </div>
        </div>

        <!-- PANEL KANAN: Pemilihan 1 Komoditas Tanaman Utama -->
        <div class="lg:col-span-6 space-y-4">
            <div class="flex items-center gap-2 pb-2 border-b border-slate-100">
                <span class="w-6 h-6 rounded-lg bg-emerald-50 border border-emerald-200/80 text-emerald-700 flex items-center justify-center text-xs font-bold">2</span>
                <div>
                    <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider">1 Komoditas Tanaman Utama <span class="text-rose-500">*</span></h2>
                    <p class="text-[11px] text-slate-500">Pilih 1 tanaman per media agar ambang batas evaluasi sensor per laci tetap fokus dan akurat.</p>
                </div>
            </div>

            <!-- Searchable Commodity Combobox -->
            <div
                class="space-y-1.5 relative"
                @click.outside="cropDropdownOpen = false"
                @keydown.escape.stop="cropDropdownOpen = false"
            >
                <label class="block text-xs font-semibold text-slate-700">Katalog Komoditas Master</label>
                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input
                        type="text"
                        x-model="cropSearch"
                        @focus="cropDropdownOpen = true"
                        @input="cropDropdownOpen = true"
                        placeholder="Cari komoditas (mis. Cabai, Tomat, Melon, Selada)..."
                        class="w-full pl-9 pr-16 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-900 bg-white focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] transition-colors"
                    >
                    <div class="absolute right-2 top-1/2 -translate-y-1/2 flex items-center gap-1">
                        <button
                            type="button"
                            x-show="cropSearch !== ''"
                            @click="cropSearch = ''; cropDropdownOpen = true"
                            class="px-1.5 py-0.5 rounded text-[10px] font-medium text-slate-500 hover:text-slate-800 hover:bg-slate-100 cursor-pointer"
                            title="Bersihkan pencarian"
                        >
                            Reset
                        </button>
                        <button
                            type="button"
                            @click="cropDropdownOpen = !cropDropdownOpen"
                            class="p-1 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer"
                            title="Buka/Tutup Katalog"
                        >
                            <i data-lucide="chevron-down" class="w-4 h-4 transition-transform" :class="cropDropdownOpen ? 'rotate-180' : ''"></i>
                        </button>
                    </div>
                </div>

                <!-- Dropdown Panel -->
                <div
                    x-show="cropDropdownOpen"
                    x-cloak
                    x-transition.opacity.duration.150ms
                    class="absolute z-30 left-0 right-0 mt-1 rounded-xl border border-slate-200 bg-white shadow-lg overflow-hidden"
                >
                    <div class="max-h-56 overflow-y-auto divide-y divide-slate-100">
                        <template x-if="filteredCropGroups.length === 0">
                            <div class="px-3.5 py-4 text-center text-xs text-slate-500">
                                Tidak ada komoditas yang cocok dengan "<span class="font-semibold text-slate-700" x-text="cropSearch"></span>". Anda bisa mengetiknya di kolom varietas custom di bawah.
                            </div>
                        </template>

                        <template x-for="group in filteredCropGroups" :key="group.category">
                            <div class="py-1">
                                <div class="px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-500 bg-slate-50/90 sticky top-0" x-text="group.category"></div>
                                <template x-for="crop in group.items" :key="crop.name">
                                    <button
                                        type="button"
                                        @click="selectPlant(crop.name)"
                                        class="w-full px-3.5 py-2 text-left flex items-center justify-between gap-2 hover:bg-emerald-50/60 transition-colors cursor-pointer"
                                        :class="selectedPlant === crop.name ? 'bg-emerald-50/80' : ''"
                                    >
                                        <div class="min-w-0">
                                            <div class="text-xs font-semibold text-slate-800 truncate" x-text="crop.name"></div>
                                            <template x-if="crop.scientific_name">
                                                <div class="text-[10px] text-slate-500 italic truncate" x-text="crop.scientific_name"></div>
                                            </template>
                                        </div>
                                        <span
                                            class="shrink-0 text-[10px] font-semibold px-2 py-0.5 rounded-md border"
                                            :class="selectedPlant === crop.name
                                                ? 'bg-[#0c3c26] text-white border-[#0c3c26]'
                                                : 'bg-white text-slate-600 border-slate-200'"
                                            x-text="selectedPlant === crop.name ? 'Aktif ✓' : 'Pilih'"
                                        ></span>
                                    </button>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Popular Quick Pills (Single-Select) -->
            <div class="space-y-1.5">
                <span class="text-[11px] font-medium text-slate-600 block">Pilihan Cepat Komoditas Vokasi:</span>
                <div class="flex flex-wrap gap-1.5">
                    @foreach(['Cabai Merah Keriting', 'Tomat Cherry', 'Bawang Merah', 'Pakcoy Hidroponik', 'Melon Golden', 'Selada Keriting'] as $popCrop)
                        <button
                            type="button"
                            @click="selectPlant('{{ $popCrop }}')"
                            :class="selectedPlant === '{{ $popCrop }}' ? 'bg-[#0c3c26] text-white border-[#0c3c26]' : 'bg-slate-50 text-slate-700 border-slate-200/80 hover:bg-slate-100'"
                            class="px-2.5 py-1 rounded-lg border text-[11px] font-medium transition-colors cursor-pointer"
                        >
                            {{ $popCrop }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Custom plant input -->
            <div class="space-y-1.5">
                <span class="text-[11px] font-medium text-slate-600 block">Atau Ketik Varietas Custom:</span>
                <div class="flex gap-2">
                    <input
                        type="text"
                        x-model="customPlant"
                        @keydown.enter.prevent="applyCustomPlant()"
                        placeholder="Ketik nama varietas lalu tekan Gunakan..."
                        class="flex-1 px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] transition-colors"
                    >
                    <button
                        type="button"
                        @click="applyCustomPlant()"
                        class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition-colors cursor-pointer shrink-0"
                    >
                        Gunakan
                    </button>
                </div>
            </div>

            <!-- Selected Single Plant Summary -->
            <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/80 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-semibold text-slate-700">Tanaman Utama Terpilih</span>
                    <span class="text-[10px] text-slate-500">Hijau = Terkalibrasi Katalog</span>
                </div>

                <template x-if="selectedPlant">
                    <div
                        :class="isCatalogPlant(selectedPlant)
                            ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
                            : 'bg-white border-slate-200 text-slate-800'"
                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border text-xs font-semibold"
                    >
                        <span
                            :class="isCatalogPlant(selectedPlant) ? 'bg-emerald-500' : 'bg-slate-400'"
                            class="w-2 h-2 rounded-full shrink-0"
                        ></span>
                        <span x-text="selectedPlant"></span>
                        <input type="hidden" name="plants[]" :value="selectedPlant">
                        <button
                            type="button"
                            @click="selectedPlant = ''"
                            class="text-slate-400 hover:text-rose-600 font-bold ml-1 text-xs cursor-pointer"
                            title="Ganti pilihan tanaman"
                        >
                            &times;
                        </button>
                    </div>
                </template>
                <template x-if="!selectedPlant">
                    <p class="text-xs text-rose-600 italic">Belum ada tanaman dipilih. Pilih 1 tanaman dari katalog atau pilihan cepat di atas.</p>
                </template>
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
        @if($inModal)
            <button
                type="button"
                @click="closeCreateModal()"
                class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-medium text-slate-700 transition-colors cursor-pointer shadow-xs"
            >
                Batal
            </button>
        @else
            <a
                href="{{ route('media.index') }}"
                class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-medium text-slate-700 transition-colors cursor-pointer shadow-xs"
            >
                Batal
            </a>
        @endif
        <button
            type="submit"
            :disabled="!selectedPlant"
            class="px-5 py-2.5 rounded-xl bg-[#0c3c26] hover:bg-[#082819] disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-semibold shadow-xs transition-colors flex items-center gap-2 cursor-pointer"
        >
            <i data-lucide="check" class="w-4 h-4"></i>
            @if($inModal)
                <span x-text="formMode === 'edit' ? 'Simpan Perubahan' : 'Simpan Media Tanam'">Simpan Media Tanam</span>
            @else
                <span>{{ $submitLabel ?? 'Simpan Media Tanam' }}</span>
            @endif
        </button>
    </div>
</form>
