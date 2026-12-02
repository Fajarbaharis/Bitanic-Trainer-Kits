@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Breadcrumb & Header -->
    <div class="flex items-center justify-between">
        <div>
            <x-breadcrumb :items="[
                ['label' => \App\Support\BreadcrumbGroup::for('modules')],
                ['label' => 'Modul Praktikum', 'url' => route('modules.index')],
                ['label' => 'Modul #' . $module->meeting_number, 'url' => route('modules.show', $module->id)],
                ['label' => 'Edit Modul'],
            ]" />
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                Edit Modul Praktikum #{{ $module->meeting_number }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Perbarui silabus, skema alat, rubrik penilaian, atau pertanyaan laporan praktikum.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a
                href="{{ route('modules.show', $module->id) }}"
                class="px-3.5 py-2 text-xs font-semibold rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 transition-colors"
            >
                Batal
            </a>

            @can('delete', $module)
                <button
                    type="button"
                    @click="$dispatch('open-confirm-modal', {
                        actionUrl: '{{ route('modules.destroy', $module->id) }}',
                        method: 'DELETE',
                        theme: 'danger',
                        countdown: 5,
                        title: 'Hapus Modul Praktikum',
                        badge: 'Tindakan Kritis & Permanen',
                        itemName: '{{ $module->title }} ({{ $module->code }})',
                        itemDetails: 'Modul praktikum kurikulum ini akan dihapus secara permanen beserta panduan langkah praktikum di dalamnya. Tindakan ini tidak dapat dibatalkan.',
                        confirmText: 'Ya, Hapus Permanen Sekarang'
                    })"
                    class="px-3.5 py-2 text-xs font-semibold rounded-xl bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 transition-colors flex items-center gap-1.5 cursor-pointer"
                >
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    <span>Hapus Modul</span>
                </button>
            @endcan
        </div>
    </div>

    <x-validation-errors />

    <form
        method="POST"
        action="{{ route('modules.update', $module->id) }}"
        x-data="moduleForm()"
        enctype="multipart/form-data"
        class="space-y-6"
    >
        @csrf
        @method('PUT')

        <!-- Section 1: Informasi Utama Modul -->
        <div class="p-5 sm:p-6 bg-white rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2 border-b border-slate-100 pb-3">
                <i data-lucide="info" class="w-4 h-4 text-emerald-600"></i>
                <span>1. Identitas & Metadata Modul</span>
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                <div class="space-y-1 md:col-span-1">
                    <label for="meeting_number" class="text-xs font-semibold text-slate-700">
                        Nomor Pertemuan <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="number"
                        id="meeting_number"
                        name="meeting_number"
                        value="{{ old('meeting_number', $module->meeting_number) }}"
                        required
                        min="1"
                        class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500"
                    />
                </div>

                <div class="space-y-1 sm:col-span-2 md:col-span-2">
                    <label for="title" class="text-xs font-semibold text-slate-700">
                        Judul Modul <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="title"
                        name="title"
                        value="{{ old('title', $module->title) }}"
                        required
                        placeholder="Contoh: Kalibrasi & Karakterisasi Sensor Kelembaban Tanah"
                        class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500"
                    />
                </div>

                <div class="space-y-1 md:col-span-1">
                    <label for="badge" class="text-xs font-semibold text-slate-700">
                        Kategori / Badge <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="badge"
                        name="badge"
                        value="{{ old('badge', $module->badge) }}"
                        required
                        placeholder="Contoh: Hardware & K3"
                        class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500"
                    />
                </div>

                <div class="space-y-1 sm:col-span-2 md:col-span-3">
                    <label for="subtitle" class="text-xs font-semibold text-slate-700">Subjudul / Deskripsi Ringkas</label>
                    <input
                        type="text"
                        id="subtitle"
                        name="subtitle"
                        value="{{ old('subtitle', $module->subtitle) }}"
                        placeholder="Contoh: Pengujian Kurva Karakteristik Lengas Tanah dan Otomasi Irigasi Tetes"
                        class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500"
                    />
                </div>

                <div class="space-y-1 md:col-span-1">
                    <label for="duration_minutes" class="text-xs font-semibold text-slate-700">
                        Durasi (Menit) <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="number"
                        id="duration_minutes"
                        name="duration_minutes"
                        value="{{ old('duration_minutes', $module->duration_minutes) }}"
                        required
                        min="15"
                        max="600"
                        step="15"
                        class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500"
                    />
                </div>

                <div
                    x-data="{ pdfError: '' }"
                    class="space-y-1 sm:col-span-2 md:col-span-4 p-3 rounded-xl bg-slate-50/80 border border-slate-200"
                >
                    <label for="pdf_file" class="text-xs font-semibold text-slate-800 flex items-center gap-1.5">
                        <i data-lucide="file-text" class="w-3.5 h-3.5 text-emerald-600"></i>
                        <span>Berkas Panduan Praktikum (PDF Viewer)</span>
                    </label>
                    <input
                        type="file"
                        id="pdf_file"
                        name="pdf_file"
                        accept=".pdf,application/pdf"
                        @change="
                            pdfError = '';
                            const f = $event.target.files[0];
                            if (f && f.size > 20 * 1024 * 1024) {
                                const mb = (f.size / (1024 * 1024)).toFixed(1);
                                pdfError = `Ukuran berkas (${mb} MB) melebihi batas maksimal 20 MB. Silakan kompres PDF terlebih dahulu.`;
                                $event.target.value = '';
                            }
                        "
                        class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer"
                    />
                    <p x-show="pdfError" x-text="pdfError" x-cloak class="text-[11px] font-medium text-rose-600 mt-1"></p>
                    @if($module->pdf_path)
                        <p class="text-[11px] text-emerald-700 mt-1 flex items-center gap-1">
                            <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                            <span>Berkas PDF aktif terpasang: {{ basename($module->pdf_path) }}</span>
                        </p>
                    @else
                        <p class="text-[11px] text-slate-400 mt-0.5">Unggah modul format PDF agar dapat dibaca langsung oleh siswa melalui PDF Viewer saat praktikum (maks. 20MB).</p>
                    @endif
                </div>

                @if(Auth::user()->isSuperuser())
                    <div class="space-y-1 sm:col-span-2">
                        <label for="school_id" class="text-xs font-semibold text-slate-700">Sekolah Pemilik (Tenancy)</label>
                        <select
                            name="school_id"
                            id="school_id"
                            x-model="schoolId"
                            class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500"
                        >
                            <option value="">-- Standar Nasional / Core Bitanic (Global) --</option>
                            @foreach($schools as $sch)
                                <option value="{{ $sch->id }}" {{ old('school_id', $module->school_id) == $sch->id ? 'selected' : '' }}>
                                    {{ $sch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1 sm:col-span-2 flex items-center pt-6">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input
                                type="checkbox"
                                name="is_global"
                                value="1"
                                x-model="isGlobal"
                                class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                            />
                            <span class="text-xs font-medium text-slate-700">Jadikan Modul Standar Nasional (Tersedia untuk Seluruh Sekolah)</span>
                        </label>
                    </div>
                @endif
            </div>
        </div>

        <!-- Section 2: Capaian & Tujuan Pembelajaran -->
        <div class="p-5 sm:p-6 bg-white rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2 border-b border-slate-100 pb-3">
                <i data-lucide="target" class="w-4 h-4 text-emerald-600"></i>
                <span>2. Capaian & Tujuan Pembelajaran (Kurikulum Merdeka)</span>
            </h2>

            <div class="space-y-4">
                <div class="space-y-1">
                    <label for="capaian_pembelajaran" class="text-xs font-semibold text-slate-700">
                        Capaian Pembelajaran (CP)
                    </label>
                    <textarea
                        id="capaian_pembelajaran"
                        name="capaian_pembelajaran"
                        rows="2"
                        class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500"
                    >{{ old('capaian_pembelajaran', $module->capaian_pembelajaran) }}</textarea>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold text-slate-700">Tujuan Pembelajaran Spesifik (Indikator)</label>
                        <button
                            type="button"
                            @click="addTujuan()"
                            class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 hover:text-emerald-800"
                        >
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            <span>Tambah Indikator</span>
                        </button>
                    </div>

                    <div class="space-y-2">
                        <template x-for="(item, index) in tujuanList" :key="index">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-slate-400 w-5 text-right" x-text="(index + 1) + '.'"></span>
                                <input
                                    type="text"
                                    name="tujuan_pembelajaran[]"
                                    x-model="tujuanList[index]"
                                    placeholder="Indikator pencapaian..."
                                    class="flex-1 px-3 py-1.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500"
                                />
                                <button
                                    type="button"
                                    @click="removeTujuan(index)"
                                    class="p-1 text-slate-400 hover:text-rose-600 transition-colors"
                                    x-show="tujuanList.length > 1"
                                >
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 3: Alat, Bahan & Teori Ringkas -->
        <div class="p-5 sm:p-6 bg-white rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2 border-b border-slate-100 pb-3">
                <i data-lucide="layers" class="w-4 h-4 text-emerald-600"></i>
                <span>3. Alat, Bahan & Landasan Teori</span>
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold text-slate-700">Daftar Alat & Bahan Praktikum</label>
                        <button
                            type="button"
                            @click="addAlat()"
                            class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 hover:text-emerald-800"
                        >
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            <span>Tambah Alat/Bahan</span>
                        </button>
                    </div>

                    <div class="space-y-2">
                        <template x-for="(item, index) in alatList" :key="index">
                            <div class="flex items-center gap-2">
                                <input
                                    type="text"
                                    name="alat_bahan[]"
                                    x-model="alatList[index]"
                                    class="flex-1 px-3 py-1.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500"
                                />
                                <button
                                    type="button"
                                    @click="removeAlat(index)"
                                    class="p-1 text-slate-400 hover:text-rose-600 transition-colors"
                                    x-show="alatList.length > 1"
                                >
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="space-y-1">
                    <label for="theory_summary" class="text-xs font-semibold text-slate-700">Rangkuman Landasan Teori</label>
                    <textarea
                        id="theory_summary"
                        name="theory_summary"
                        rows="5"
                        class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500"
                    >{{ old('theory_summary', $module->theory_summary) }}</textarea>
                </div>
            </div>
        </div>

        <!-- Section 4: Skema Wiring & Terminal Pinout -->
        <div class="p-5 sm:p-6 bg-white rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i data-lucide="cpu" class="w-4 h-4 text-emerald-600"></i>
                    <span>4. Skema Wiring & Port Hardware Trainer Kit</span>
                </h2>
                <button
                    type="button"
                    @click="addWiring()"
                    class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 hover:text-emerald-800"
                >
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Tambah Baris Wiring</span>
                </button>
            </div>

            <div class="space-y-2">
                <template x-for="(w, index) in wiringList" :key="index">
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 items-center">
                        <input
                            type="text"
                            :name="'wiring_pinout[' + index + '][pin]'"
                            x-model="w.pin"
                            placeholder="Pin/Terminal"
                            class="px-2.5 py-1.5 text-xs rounded-lg bg-white border border-slate-200 font-mono"
                        />
                        <input
                            type="text"
                            :name="'wiring_pinout[' + index + '][port]'"
                            x-model="w.port"
                            placeholder="Port Fisik"
                            class="px-2.5 py-1.5 text-xs rounded-lg bg-white border border-slate-200"
                        />
                        <input
                            type="text"
                            :name="'wiring_pinout[' + index + '][component]'"
                            x-model="w.component"
                            placeholder="Komponen"
                            class="px-2.5 py-1.5 text-xs rounded-lg bg-white border border-slate-200"
                        />
                        <div class="flex items-center gap-1.5">
                            <input
                                type="text"
                                :name="'wiring_pinout[' + index + '][functionDesc]'"
                                x-model="w.functionDesc"
                                placeholder="Fungsi Sinyal/Arus"
                                class="flex-1 px-2.5 py-1.5 text-xs rounded-lg bg-white border border-slate-200"
                            />
                            <button
                                type="button"
                                @click="removeWiring(index)"
                                class="p-1 text-slate-400 hover:text-rose-600 transition-colors"
                                x-show="wiringList.length > 1"
                            >
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Section 5: Langkah Kerja Praktikum -->
        <div class="p-5 sm:p-6 bg-white rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i data-lucide="list-ordered" class="w-4 h-4 text-emerald-600"></i>
                    <span>5. Langkah Kerja Praktikum (SOP Lab)</span>
                </h2>
                <button
                    type="button"
                    @click="addStep()"
                    class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 hover:text-emerald-800"
                >
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Tambah Langkah</span>
                </button>
            </div>

            <div class="space-y-3">
                <template x-for="(s, index) in stepsList" :key="index">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 flex-1">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-200 text-slate-700" x-text="'Langkah #' + (index + 1)"></span>
                                <input
                                    type="hidden"
                                    :name="'steps[' + index + '][stepNumber]'"
                                    :value="index + 1"
                                />
                                <input
                                    type="text"
                                    :name="'steps[' + index + '][title]'"
                                    x-model="s.title"
                                    placeholder="Judul Langkah"
                                    class="flex-1 px-2.5 py-1.5 text-xs font-semibold rounded-lg bg-white border border-slate-200"
                                />
                            </div>
                            <button
                                type="button"
                                @click="removeStep(index)"
                                class="p-1 text-slate-400 hover:text-rose-600 transition-colors"
                                x-show="stepsList.length > 1"
                            >
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                        <textarea
                            :name="'steps[' + index + '][instruction]'"
                            x-model="s.instruction"
                            rows="2"
                            placeholder="Instruksi detail langkah..."
                            class="w-full px-2.5 py-1.5 text-xs rounded-lg bg-white border border-slate-200 text-slate-800"
                        ></textarea>
                    </div>
                </template>
            </div>
        </div>

        <!-- Section 6: Rubrik Penilaian 4-Skala -->
        <div class="p-5 sm:p-6 bg-white rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i data-lucide="award" class="w-4 h-4 text-emerald-600"></i>
                    <span>6. Rubrik Penilaian Autentik 4-Skala</span>
                </h2>
                <button
                    type="button"
                    @click="addRubric()"
                    class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 hover:text-emerald-800"
                >
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Tambah Kriteria Rubrik</span>
                </button>
            </div>

            <div class="space-y-4">
                <template x-for="(r, index) in rubricList" :key="index">
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70 space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2 flex-1">
                                <input
                                    type="hidden"
                                    :name="'rubric[' + index + '][id]'"
                                    :value="'r' + (index + 1)"
                                />
                                <input
                                    type="text"
                                    :name="'rubric[' + index + '][name]'"
                                    x-model="r.name"
                                    placeholder="Nama Kriteria"
                                    class="flex-1 px-3 py-1.5 text-xs font-semibold rounded-lg bg-white border border-slate-200"
                                />
                                <div class="flex items-center gap-1">
                                    <input
                                        type="number"
                                        :name="'rubric[' + index + '][weight]'"
                                        x-model="r.weight"
                                        min="1"
                                        max="100"
                                        class="w-16 px-2 py-1.5 text-xs text-center rounded-lg bg-white border border-slate-200 font-bold"
                                    />
                                    <span class="text-xs font-semibold text-slate-500">%</span>
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="removeRubric(index)"
                                class="p-1 text-slate-400 hover:text-rose-600 transition-colors"
                                x-show="rubricList.length > 1"
                            >
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>

                        <!-- 4 Kriteria Level Skor -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-2 text-xs">
                            <div class="space-y-1">
                                <span class="font-bold text-emerald-800 text-[11px]">Skor 4 (Sangat Baik)</span>
                                <textarea
                                    :name="'rubric[' + index + '][criteria][score4]'"
                                    x-model="r.criteria.score4"
                                    rows="2"
                                    class="w-full px-2 py-1 text-[11px] rounded-lg bg-white border border-slate-200"
                                ></textarea>
                            </div>
                            <div class="space-y-1">
                                <span class="font-bold text-blue-800 text-[11px]">Skor 3 (Baik)</span>
                                <textarea
                                    :name="'rubric[' + index + '][criteria][score3]'"
                                    x-model="r.criteria.score3"
                                    rows="2"
                                    class="w-full px-2 py-1 text-[11px] rounded-lg bg-white border border-slate-200"
                                ></textarea>
                            </div>
                            <div class="space-y-1">
                                <span class="font-bold text-amber-800 text-[11px]">Skor 2 (Cukup)</span>
                                <textarea
                                    :name="'rubric[' + index + '][criteria][score2]'"
                                    x-model="r.criteria.score2"
                                    rows="2"
                                    class="w-full px-2 py-1 text-[11px] rounded-lg bg-white border border-slate-200"
                                ></textarea>
                            </div>
                            <div class="space-y-1">
                                <span class="font-bold text-rose-800 text-[11px]">Skor 1 (Perlu Bimbingan)</span>
                                <textarea
                                    :name="'rubric[' + index + '][criteria][score1]'"
                                    x-model="r.criteria.score1"
                                    rows="2"
                                    class="w-full px-2 py-1 text-[11px] rounded-lg bg-white border border-slate-200"
                                ></textarea>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Section 7: Pertanyaan Laporan Praktikum -->
        <div class="p-5 sm:p-6 bg-white rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i data-lucide="help-circle" class="w-4 h-4 text-emerald-600"></i>
                    <span>7. Pertanyaan Laporan Praktikum</span>
                </h2>
                <button
                    type="button"
                    @click="addQuestion()"
                    class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 hover:text-emerald-800"
                >
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Tambah Pertanyaan</span>
                </button>
            </div>

            <div class="space-y-3">
                <template x-for="(q, index) in questionsList" :key="index">
                    <div class="flex items-start gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                        <span class="px-2 py-1 rounded text-xs font-mono font-bold bg-slate-200 text-slate-700" x-text="'Q' + (index + 1)"></span>
                        <input
                            type="hidden"
                            :name="'lks_questions[' + index + '][id]'"
                            :value="'q' + (index + 1)"
                        />
                        <textarea
                            :name="'lks_questions[' + index + '][question]'"
                            x-model="q.question"
                            rows="2"
                            class="flex-1 px-3 py-1.5 text-xs rounded-lg bg-white border border-slate-200"
                        ></textarea>
                        <button
                            type="button"
                            @click="removeQuestion(index)"
                            class="p-1 text-slate-400 hover:text-rose-600 transition-colors"
                            x-show="questionsList.length > 1"
                        >
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                </template>
            </div>
        </div>

        <!-- Form Submission Footer -->
        <div class="p-4 bg-white rounded-2xl border border-slate-200/80 shadow-2xs flex items-center justify-between gap-3">
            <a
                href="{{ route('modules.show', $module->id) }}"
                class="px-4 py-2 text-xs font-semibold rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors"
            >
                Batal
            </a>

            <button
                type="submit"
                class="px-5 py-2 text-xs font-semibold rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition-colors flex items-center gap-1.5"
            >
                <i data-lucide="check" class="w-4 h-4"></i>
                <span>Simpan Perubahan Modul</span>
            </button>
        </div>
    </form>
</div>

<script>
function moduleForm() {
    return {
        schoolId: '{{ old('school_id', $module->school_id) }}',
        isGlobal: {{ old('is_global', $module->is_global) ? 'true' : 'false' }},
        tujuanList: {!! json_encode(old('tujuan_pembelajaran', $module->tujuan_pembelajaran ?: ['Mampu mengoperasikan kit sesuai SOP'])) !!},
        alatList: {!! json_encode(old('alat_bahan', $module->alat_bahan ?: ['1 Unit BITANIC Precision Agriculture Trainer Kit'])) !!},
        wiringList: {!! json_encode(old('wiring_pinout', $module->wiring_pinout ?: [['pin' => 'RS485_A / B', 'port' => 'Terminal Block 2', 'component' => 'Modul MAX485', 'functionDesc' => 'Komunikasi data']])) !!},
        stepsList: {!! json_encode(old('steps', $module->steps ?: [['stepNumber' => 1, 'title' => 'Langkah Persiapan', 'instruction' => 'Siapkan kit dan media tanam.']])) !!},
        rubricList: {!! json_encode(old('rubric', $module->rubric ?: [[
            'id' => 'r1',
            'name' => 'Keterampilan Analisis',
            'weight' => 100,
            'criteria' => ['score4' => 'Sangat Baik', 'score3' => 'Baik', 'score2' => 'Cukup', 'score1' => 'Perlu Bimbingan']
        ]])) !!},
        questionsList: {!! json_encode(old('lks_questions', $module->lks_questions ?: [['id' => 'q1', 'question' => 'Tuliskan hasil analisis Anda:']])) !!},

        addTujuan() {
            this.tujuanList.push('');
        },
        removeTujuan(index) {
            this.tujuanList.splice(index, 1);
        },
        addAlat() {
            this.alatList.push('');
        },
        removeAlat(index) {
            this.alatList.splice(index, 1);
        },
        addWiring() {
            this.wiringList.push({ pin: '', port: '', component: '', functionDesc: '' });
        },
        removeWiring(index) {
            this.wiringList.splice(index, 1);
        },
        addStep() {
            this.stepsList.push({ stepNumber: this.stepsList.length + 1, title: '', instruction: '' });
        },
        removeStep(index) {
            this.stepsList.splice(index, 1);
        },
        addRubric() {
            this.rubricList.push({
                id: 'r' + (this.rubricList.length + 1),
                name: '',
                weight: 25,
                criteria: { score4: '', score3: '', score2: '', score1: '' }
            });
        },
        removeRubric(index) {
            this.rubricList.splice(index, 1);
        },
        addQuestion() {
            this.questionsList.push({
                id: 'q' + (this.questionsList.length + 1),
                question: ''
            });
        },
        removeQuestion(index) {
            this.questionsList.splice(index, 1);
        }
    };
}
</script>
@endsection

