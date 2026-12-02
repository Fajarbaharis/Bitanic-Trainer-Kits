@php
    $assignCropCatalogItems = ($cropTypes ?? collect())
        ->map(fn ($c) => [
            'name' => (string) $c->name,
            'scientific_name' => (string) ($c->scientific_name ?? ''),
            'category' => (string) ($c->parent?->name ?? ($c->category ?: 'Komoditas Lainnya')),
        ])
        ->values()
        ->all();

    $assignGlobalSoils = ($soilTypes ?? collect())->where('is_global', true);
    $assignSchoolSoils = ($soilTypes ?? collect())->where('is_global', false);
@endphp

<div
    x-show="assignModalOpen"
    x-cloak
    x-transition.opacity.duration.150ms
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-[1px]"
    role="dialog"
    aria-modal="true"
    aria-labelledby="assign-media-modal-title"
>
    <!-- Backdrop locked: klik di luar kotak tidak menutup popup -->
    <div class="fixed inset-0"></div>

    <div
        class="relative w-full max-w-2xl max-h-[90vh] bg-white rounded-2xl border border-slate-200 shadow-2xl flex flex-col overflow-hidden"
        @assign-modal-reset.window="resetAssignForm($event.detail)"
        x-data="{
            assignMode: @js(old('assign_mode', 'existing')),
            selectedMediaId: @js((string) old('media_id', '')),
            mediaSearch: '',
            quickName: @js((string) old('name', '')),
            quickSoilId: @js((string) old('soil_type_id', '')),
            quickPlant: @js((string) old('plant', 'Cabai Merah Keriting')),
            quickCustomPlant: '',
            quickCropSearch: '',
            quickCropOpen: false,
            allAssignableMedias: @js($assignableMedias ?? []),
            quickCatalog: @js($assignCropCatalogItems),

            resetAssignForm(target) {
                this.assignMode = this.scopedMediasForTarget(target).length > 0 ? 'existing' : 'quick_create';
                this.selectedMediaId = target?.current_media_id ? String(target.current_media_id) : '';
                this.mediaSearch = '';
                this.quickName = '';
                this.quickSoilId = '';
                this.quickPlant = 'Cabai Merah Keriting';
                this.quickCustomPlant = '';
                this.quickCropSearch = '';
                this.quickCropOpen = false;
            },
            scopedMediasForTarget(target) {
                const sid = target?.school_id ? Number(target.school_id) : null;
                return this.allAssignableMedias.filter((item) => !sid || Number(item.school_id) === sid);
            },
            get filteredAssignableMedias() {
                const q = (this.mediaSearch || '').trim().toLowerCase();
                return this.scopedMediasForTarget(this.assignTarget).filter((item) => {
                    if (!q) return true;
                    const haystack = (item.name + ' ' + item.primary_plant + ' ' + item.soil_name + ' ' + (item.device_code || '')).toLowerCase();
                    return haystack.includes(q);
                });
            },
            get filteredQuickCropGroups() {
                const q = (this.quickCropSearch || '').trim().toLowerCase();
                const groups = {};
                for (const item of this.quickCatalog) {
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
            selectQuickPlant(name) {
                const trimmed = (name || '').trim();
                if (trimmed) {
                    this.quickPlant = trimmed;
                    this.quickCropOpen = false;
                }
            },
            applyQuickCustomPlant() {
                const trimmed = (this.quickCustomPlant || '').trim();
                if (trimmed) {
                    this.quickPlant = trimmed;
                    this.quickCustomPlant = '';
                }
            },
            canSubmitAssign() {
                if (this.assignMode === 'quick_create') {
                    return (this.quickName || '').trim() !== '' && (this.quickPlant || '').trim() !== '';
                }
                return String(this.selectedMediaId || '') !== '';
            }
        }"
    >
        <!-- Modal Header -->
        <div class="px-5 py-4 border-b border-slate-100 flex items-start justify-between gap-3 shrink-0 bg-slate-50/70">
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <h3 id="assign-media-modal-title" class="text-base font-bold text-slate-900">
                        <span x-text="assignTarget?.current_media_id ? 'Ganti Media Tanam di Laci' : 'Pasang Media Tanam ke Laci'">Pasang Media Tanam ke Laci</span>
                    </h3>
                    <template x-if="assignTarget">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-sky-50 text-sky-800 border border-sky-200 font-mono">
                            <span x-text="assignTarget.device_code"></span> · <span x-text="assignTarget.slot_title"></span>
                        </span>
                    </template>
                </div>
                <p class="text-xs text-slate-500 mt-0.5" x-text="assignTarget?.device_name || 'Pilih media tanam untuk ditempatkan ke laci fisik Trainer Kit.'"></p>
            </div>
            <button
                type="button"
                @click="closeAssignModal()"
                class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition-colors cursor-pointer"
                title="Tutup"
            >
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('media.slots.assign') }}" class="flex flex-col flex-1 overflow-hidden">
            @csrf
            <input type="hidden" name="device_id" :value="assignTarget?.device_id || ''">
            <input type="hidden" name="media_slot" :value="assignTarget?.media_slot || ''">
            <input type="hidden" name="assign_mode" :value="assignMode">
            @if($isSuperuser)
                <input type="hidden" name="school_id" :value="assignTarget?.school_id || ''">
            @endif

            <div class="p-5 sm:p-6 overflow-y-auto space-y-4 flex-1">
                <!-- Current Occupant Notice -->
                <template x-if="assignTarget?.current_media_name">
                    <div class="p-3 rounded-xl bg-amber-50 border border-amber-200/80 text-xs text-amber-900 flex items-start gap-2">
                        <i data-lucide="info" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
                        <span>
                            Laci ini sedang ditempati oleh <strong x-text="assignTarget.current_media_name"></strong>. Memasang media baru akan melepas media lama kembali ke <strong>Daftar Media Tanam</strong> tanpa menghapusnya.
                        </span>
                    </div>
                </template>

                <!-- Mode Switcher -->
                <div class="grid grid-cols-2 gap-2 p-1 rounded-xl bg-slate-100 border border-slate-200/70">
                    <button
                        type="button"
                        @click="assignMode = 'existing'"
                        :class="assignMode === 'existing' ? 'bg-white text-slate-900 shadow-2xs border-slate-200' : 'text-slate-600 hover:text-slate-900 border-transparent'"
                        class="px-3 py-2 rounded-lg border text-xs font-semibold transition-all cursor-pointer"
                    >
                        Pilih dari Daftar Media
                    </button>
                    <button
                        type="button"
                        @click="assignMode = 'quick_create'"
                        :class="assignMode === 'quick_create' ? 'bg-white text-slate-900 shadow-2xs border-slate-200' : 'text-slate-600 hover:text-slate-900 border-transparent'"
                        class="px-3 py-2 rounded-lg border text-xs font-semibold transition-all cursor-pointer"
                    >
                        + Buat &amp; Pasang Baru
                    </button>
                </div>

                <!-- MODE 1: Select Existing Media -->
                <div x-show="assignMode === 'existing'" class="space-y-3">
                    <div class="relative">
                        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input
                            type="text"
                            x-model="mediaSearch"
                            placeholder="Cari nama media, jenis tanah, atau tanaman..."
                            class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26]"
                        >
                    </div>

                    <div class="max-h-64 overflow-y-auto space-y-2 pr-1">
                        <template x-if="filteredAssignableMedias.length === 0">
                            <div class="p-6 rounded-xl border border-dashed border-slate-200 text-center space-y-2">
                                <p class="text-xs text-slate-500">
                                    Belum ada media tanam yang cocok di daftar media sekolah ini.
                                </p>
                                <button
                                    type="button"
                                    @click="assignMode = 'quick_create'"
                                    class="px-3 py-1.5 rounded-lg bg-[#0c3c26] text-white text-xs font-semibold cursor-pointer"
                                >
                                    + Buat Media Baru Sekarang
                                </button>
                            </div>
                        </template>

                        <template x-for="item in filteredAssignableMedias" :key="item.id">
                            <label
                                class="flex items-start justify-between gap-3 p-3 rounded-xl border transition-colors cursor-pointer"
                                :class="String(selectedMediaId) === String(item.id)
                                    ? 'border-[#0c3c26] bg-emerald-50/60 ring-1 ring-[#0c3c26]/20'
                                    : 'border-slate-200 bg-white hover:bg-slate-50/70'"
                            >
                                <div class="flex items-start gap-2.5 min-w-0">
                                    <input
                                        type="radio"
                                        name="media_id"
                                        :value="item.id"
                                        x-model="selectedMediaId"
                                        :disabled="assignMode !== 'existing'"
                                        class="mt-0.5 text-[#0c3c26] focus:ring-[#0c3c26]"
                                    >
                                    <div class="min-w-0 space-y-1">
                                        <div class="text-xs font-bold text-slate-900 truncate" x-text="item.name"></div>
                                        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                            <span class="px-2 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-900 font-semibold" x-text="item.primary_plant"></span>
                                            <span class="text-slate-500" x-text="'· ' + item.soil_name"></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="shrink-0 text-right">
                                    <template x-if="!item.device_id">
                                        <span class="inline-flex px-2 py-0.5 rounded-md text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Tersedia
                                        </span>
                                    </template>
                                    <template x-if="item.device_id && Number(item.device_id) === Number(assignTarget?.device_id) && Number(item.media_slot) === Number(assignTarget?.media_slot)">
                                        <span class="inline-flex px-2 py-0.5 rounded-md text-[10px] font-semibold bg-sky-50 text-sky-800 border border-sky-200">
                                            Di Laci Ini
                                        </span>
                                    </template>
                                    <template x-if="item.device_id && !(Number(item.device_id) === Number(assignTarget?.device_id) && Number(item.media_slot) === Number(assignTarget?.media_slot))">
                                        <span class="inline-flex px-2 py-0.5 rounded-md text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200" x-text="'Di ' + item.device_code + (item.slot_label ? ' · ' + item.slot_label : '') + ' (pindah)'"></span>
                                    </template>
                                </div>
                            </label>
                        </template>
                    </div>
                    @error('media_id')
                        <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <!-- MODE 2: Quick Create & Mount -->
                <div x-show="assignMode === 'quick_create'" x-cloak class="space-y-4">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-700">
                            Nama Media Tanam <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            name="name"
                            x-model="quickName"
                            :disabled="assignMode !== 'quick_create'"
                            placeholder="Contoh: Cocopeat Cabai Laci 1"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26]"
                        >
                        @error('name')
                            <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-700">
                            Jenis Tanah / Substrat
                        </label>
                        <select
                            name="soil_type_id"
                            x-model="quickSoilId"
                            :disabled="assignMode !== 'quick_create'"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-900 bg-white focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] cursor-pointer"
                        >
                            <option value="">-- Pilih Jenis Tanah / Substrat (Opsional) --</option>
                            @if($assignGlobalSoils->isNotEmpty())
                                <optgroup label="Standar Baku Nasional ATPH 4.0">
                                    @foreach($assignGlobalSoils as $soil)
                                        <option value="{{ $soil->id }}">{{ $soil->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if($assignSchoolSoils->isNotEmpty())
                                <optgroup label="Racikan Khusus Sekolah">
                                    @foreach($assignSchoolSoils as $soil)
                                        <option value="{{ $soil->id }}">{{ $soil->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        </select>
                    </div>

                    <!-- Single Crop Selector for Quick Create -->
                    <div
                        class="space-y-2 relative"
                        @click.outside="quickCropOpen = false"
                    >
                        <label class="block text-xs font-semibold text-slate-700">
                            1 Komoditas Tanaman Utama <span class="text-rose-500">*</span>
                        </label>

                        <div class="relative">
                            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                            <input
                                type="text"
                                x-model="quickCropSearch"
                                @focus="quickCropOpen = true"
                                @input="quickCropOpen = true"
                                placeholder="Cari dari Katalog Komoditas Master..."
                                class="w-full pl-9 pr-9 py-2 rounded-xl border border-slate-200 text-xs text-slate-900 bg-white focus:outline-none focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26]"
                            >
                            <button
                                type="button"
                                @click="quickCropOpen = !quickCropOpen"
                                class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-slate-700 cursor-pointer"
                            >
                                <i data-lucide="chevron-down" class="w-4 h-4"></i>
                            </button>
                        </div>

                        <div
                            x-show="quickCropOpen"
                            x-cloak
                            class="absolute z-30 left-0 right-0 rounded-xl border border-slate-200 bg-white shadow-lg max-h-48 overflow-y-auto divide-y divide-slate-100"
                        >
                            <template x-for="group in filteredQuickCropGroups" :key="group.category">
                                <div class="py-1">
                                    <div class="px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-500 bg-slate-50 sticky top-0" x-text="group.category"></div>
                                    <template x-for="crop in group.items" :key="crop.name">
                                        <button
                                            type="button"
                                            @click="selectQuickPlant(crop.name)"
                                            class="w-full px-3 py-1.5 text-left text-xs hover:bg-emerald-50 flex items-center justify-between gap-2 cursor-pointer"
                                        >
                                            <span class="font-medium text-slate-800" x-text="crop.name"></span>
                                            <span class="text-[10px] text-emerald-700 font-semibold" x-text="quickPlant === crop.name ? 'Aktif ✓' : 'Pilih'"></span>
                                        </button>
                                    </template>
                                </div>
                            </template>
                        </div>

                        <div class="flex flex-wrap gap-1.5">
                            @foreach(['Cabai Merah Keriting', 'Tomat Cherry', 'Bawang Merah', 'Pakcoy Hidroponik', 'Melon Golden', 'Selada Keriting'] as $popCrop)
                                <button
                                    type="button"
                                    @click="selectQuickPlant('{{ $popCrop }}')"
                                    :class="quickPlant === '{{ $popCrop }}' ? 'bg-[#0c3c26] text-white border-[#0c3c26]' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                                    class="px-2.5 py-1 rounded-lg border text-[11px] font-medium transition-colors cursor-pointer"
                                >
                                    {{ $popCrop }}
                                </button>
                            @endforeach
                        </div>

                        <div class="flex gap-2">
                            <input
                                type="text"
                                x-model="quickCustomPlant"
                                @keydown.enter.prevent="applyQuickCustomPlant()"
                                placeholder="Atau ketik varietas lain..."
                                class="flex-1 px-3 py-1.5 rounded-xl border border-slate-200 text-xs text-slate-900"
                            >
                            <button
                                type="button"
                                @click="applyQuickCustomPlant()"
                                class="px-3 py-1.5 rounded-xl bg-slate-800 text-white text-xs font-semibold cursor-pointer"
                            >
                                Gunakan
                            </button>
                        </div>

                        <div class="p-2.5 rounded-xl bg-emerald-50/70 border border-emerald-200 flex items-center justify-between text-xs">
                            <span class="text-slate-600">Tanaman terpilih:</span>
                            <strong class="text-emerald-900" x-text="quickPlant || '—'"></strong>
                        </div>
                        <input type="hidden" name="plant" :value="quickPlant" :disabled="assignMode !== 'quick_create'">
                        @error('plant')
                            <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Tanggal Mulai Tanam (Berlaku untuk kedua mode) -->
                <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <label for="assign_planted_at" class="block text-xs font-semibold text-slate-700">
                            Tanggal Mulai Tanam (Opsional)
                        </label>
                        <p class="text-[10px] text-slate-500">Isi untuk mulai menghitung umur tanam (HST) di laci ini.</p>
                    </div>
                    <input
                        type="date"
                        id="assign_planted_at"
                        name="planted_at"
                        value="{{ old('planted_at', now()->format('Y-m-d')) }}"
                        class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs text-slate-800 bg-white font-tabular"
                    >
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/70 flex items-center justify-end gap-2.5 shrink-0">
                <button
                    type="button"
                    @click="closeAssignModal()"
                    class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-medium text-slate-700 transition-colors cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    :disabled="!canSubmitAssign()"
                    class="px-5 py-2 rounded-xl bg-[#0c3c26] hover:bg-[#082819] disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-semibold shadow-xs transition-colors flex items-center gap-1.5 cursor-pointer"
                >
                    <i data-lucide="check" class="w-4 h-4"></i>
                    <span>Pasang ke Laci</span>
                </button>
            </div>
        </form>
    </div>
</div>
