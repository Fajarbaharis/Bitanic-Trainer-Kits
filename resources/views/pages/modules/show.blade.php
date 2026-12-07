@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ activeTab: '{{ request('tab', 'theory') }}' }">
    <!-- Breadcrumb & Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <a
            href="{{ route('modules.index') }}"
            class="text-xs font-semibold text-slate-500 hover:text-emerald-700 flex items-center gap-1.5 transition-colors"
        >
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Kembali ke Katalog Modul</span>
        </a>

        <div class="flex items-center gap-2 flex-wrap">
            <span class="px-2.5 py-0.5 rounded text-xs font-mono font-bold bg-slate-100 text-slate-700">
                Pertemuan #{{ $module->meeting_number }}
            </span>
            <span class="px-2.5 py-0.5 rounded text-xs font-bold uppercase bg-emerald-50 text-emerald-800 border border-emerald-200">
                {{ $module->badge }}
            </span>

            @can('update', $module)
                <a
                    href="{{ route('modules.edit', $module->id) }}"
                    class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 transition-colors flex items-center gap-1"
                >
                    <i data-lucide="edit-3" class="w-3.5 h-3.5 text-slate-500"></i>
                    <span>Edit Modul</span>
                </a>
            @endcan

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
                    class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 transition-colors flex items-center gap-1 cursor-pointer"
                >
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    <span>Hapus</span>
                </button>
            @endcan
        </div>
    </div>

    <!-- Main Module Header -->
    <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-sm space-y-3">
        <x-breadcrumb :items="[
            ['label' => \App\Support\BreadcrumbGroup::for('modules')],
            ['label' => 'Modul Praktikum', 'url' => route('modules.index')],
            ['label' => 'Modul #' . $module->meeting_number],
        ]" />
        <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight font-sans">
            {{ $module->title }}
        </h1>
        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed max-w-4xl">
            {{ $module->subtitle }}
        </p>

        <div class="pt-2 flex items-center gap-4 text-xs font-mono text-slate-500 flex-wrap">
            <span class="flex items-center gap-1.5">
                <i data-lucide="clock" class="w-4 h-4 text-slate-400"></i>
                <span>Durasi: {{ $module->duration_minutes }} Menit ({{ max(1, (int) round($module->duration_minutes / 45)) }} JP)</span>
            </span>
            @if(!empty($module->activity_mode))
                <span>•</span>
                <span class="flex items-center gap-1.5 font-sans font-medium text-slate-600">
                    <i data-lucide="compass" class="w-4 h-4 text-slate-400"></i>
                    <span>Mode: {{ $module->activity_mode }}</span>
                </span>
            @endif
            <span>•</span>
            @if($module->isGlobal())
                <span class="flex items-center gap-1.5 text-emerald-700 font-semibold">
                    <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600"></i>
                    <span>Standar Industri Pertanian Presisi 4.0</span>
                </span>
            @else
                <span class="flex items-center gap-1.5 text-indigo-700 font-semibold">
                    <i data-lucide="building-2" class="w-4 h-4 text-indigo-600"></i>
                    <span>Modul Kustom: {{ $module->school?->name ?? 'Sekolah Mitra' }}</span>
                </span>
                @if($module->creator)
                    <span>•</span>
                    <span class="text-slate-500 font-normal">
                        Oleh: {{ $module->creator->name }}
                    </span>
                @endif
            @endif
        </div>
    </div>

    <!-- Tab Navigation -->
    <div class="flex items-center border-b border-slate-200 gap-2 overflow-x-auto text-xs font-semibold">
        <button
            type="button"
            @click="activeTab = 'theory'"
            :class="activeTab === 'theory' ? 'border-emerald-600 text-emerald-800 border-b-2 font-bold' : 'text-slate-500 hover:text-slate-800'"
            class="py-3 px-4 flex items-center gap-2 transition-colors shrink-0"
        >
            <i data-lucide="book-open" class="w-4 h-4"></i>
            <span>1. Teori & Capaian</span>
        </button>

        <button
            type="button"
            @click="activeTab = 'wiring'"
            :class="activeTab === 'wiring' ? 'border-emerald-600 text-emerald-800 border-b-2 font-bold' : 'text-slate-500 hover:text-slate-800'"
            class="py-3 px-4 flex items-center gap-2 transition-colors shrink-0"
        >
            <i data-lucide="cpu" class="w-4 h-4"></i>
            <span>2. Skema Wiring & Terminal</span>
        </button>

        <button
            type="button"
            @click="activeTab = 'steps'"
            :class="activeTab === 'steps' ? 'border-emerald-600 text-emerald-800 border-b-2 font-bold' : 'text-slate-500 hover:text-slate-800'"
            class="py-3 px-4 flex items-center gap-2 transition-colors shrink-0"
        >
            <i data-lucide="list-ordered" class="w-4 h-4"></i>
            <span>3. Langkah Kerja (SOP)</span>
        </button>

        <button
            type="button"
            @click="activeTab = 'lks'"
            :class="activeTab === 'lks' ? 'border-emerald-600 text-emerald-800 border-b-2 font-bold' : 'text-slate-500 hover:text-slate-800'"
            class="py-3 px-4 flex items-center gap-2 transition-colors shrink-0"
        >
            <i data-lucide="file-text" class="w-4 h-4"></i>
            <span>4. Laporan Praktikum</span>
        </button>

        <button
            type="button"
            @click="activeTab = 'rubric'"
            :class="activeTab === 'rubric' ? 'border-emerald-600 text-emerald-800 border-b-2 font-bold' : 'text-slate-500 hover:text-slate-800'"
            class="py-3 px-4 flex items-center gap-2 transition-colors shrink-0"
        >
            <i data-lucide="award" class="w-4 h-4"></i>
            <span>5. Rubrik Penilaian Guru</span>
        </button>

        <button
            type="button"
            @click="activeTab = 'pdf'"
            :class="activeTab === 'pdf' ? 'border-emerald-600 text-emerald-800 border-b-2 font-bold' : 'text-slate-500 hover:text-slate-800'"
            class="py-3 px-4 flex items-center gap-2 transition-colors shrink-0"
        >
            <i data-lucide="file" class="w-4 h-4"></i>
            <span>6. Materi Modul (PDF Viewer)</span>
        </button>
    </div>

    <!-- Tab 1: Teori & Capaian -->
    <div x-show="activeTab === 'theory'" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <!-- Capaian Pembelajaran -->
                <div class="p-5 rounded-xl bg-white border border-slate-200 shadow-sm space-y-2">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Capaian Pembelajaran (CP)</h3>
                    <p class="text-sm text-slate-800 leading-relaxed font-medium">
                        {{ $module->capaian_pembelajaran }}
                    </p>
                </div>

                <!-- Landasan Teori -->
                <div class="p-5 rounded-xl bg-white border border-slate-200 shadow-sm space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Landasan Teori Agronomi</h3>
                    <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                        {{ $module->theory_summary }}
                    </p>
                </div>

                <!-- Tujuan Instruksional Khusus -->
                <div class="p-5 rounded-xl bg-white border border-slate-200 shadow-sm space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Tujuan Pembelajaran</h3>
                    <ul class="space-y-2 text-xs text-slate-700">
                        @foreach($module->tujuan_pembelajaran ?? [] as $tujuan)
                            <li class="flex items-start gap-2">
                                <i data-lucide="check" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5"></i>
                                <span>{{ $tujuan }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <!-- Sidebar Alat, Bahan & K3 -->
            <div class="space-y-6">
                <div class="p-5 rounded-xl bg-white border border-slate-200 shadow-sm space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Alat & Bahan Praktikum</h3>
                    <ul class="space-y-2 text-xs text-slate-700">
                        @foreach($module->alat_bahan ?? [] as $alat)
                            <li class="flex items-center gap-2 p-2 rounded-lg bg-slate-50 border border-slate-100">
                                <i data-lucide="wrench" class="w-3.5 h-3.5 text-slate-500 shrink-0"></i>
                                <span>{{ $alat }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                @if(!empty($module->safety_checklist))
                    <div class="p-5 rounded-xl bg-white border border-slate-200 shadow-sm space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Keselamatan Kerja (K3) &amp; Pemeriksaan Awal</h3>
                        <ul class="space-y-2 text-xs text-slate-700">
                            @foreach($module->safety_checklist as $k3Item)
                                <li class="flex items-start gap-2 p-2 rounded-lg bg-amber-50/50 border border-amber-100">
                                    <i data-lucide="shield-check" class="w-3.5 h-3.5 text-amber-700 shrink-0 mt-0.5"></i>
                                    <span>{{ $k3Item }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Tab 2: Wiring & Register Modbus -->
    <div x-show="activeTab === 'wiring'" class="space-y-6">
        <div class="p-5 rounded-xl bg-white border border-slate-200 shadow-sm space-y-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Skema Terminal & Pinout Hardware Kit</h3>
                <p class="text-xs text-slate-500">Koneksi kelistrikan dan proteksi arus trainer kit laboratorium</p>
            </div>

            @if(empty($module->wiring_pinout))
                <div class="p-6 rounded-xl bg-slate-50 border border-slate-200/80 text-center space-y-1.5">
                    <p class="text-xs font-semibold text-slate-700">Tidak Ada Perubahan Pengkabelan Khusus</p>
                    <p class="text-[11px] text-slate-500 max-w-md mx-auto">
                        Pertemuan ini tidak memerlukan skema wiring/pinout tambahan di luar instalasi standar meja Trainer Kit.
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-slate-500 font-mono text-[11px] uppercase">
                                <th class="py-2.5 px-3">Pin / Jalur</th>
                                <th class="py-2.5 px-3">Port Fisik</th>
                                <th class="py-2.5 px-3">Komponen Terpasang</th>
                                <th class="py-2.5 px-3">Fungsi Teknis</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-mono text-[11px]">
                            @foreach($module->wiring_pinout ?? [] as $pin)
                                <tr class="hover:bg-slate-50">
                                    <td class="py-2.5 px-3 font-bold text-emerald-800">{{ $pin['pin'] ?? '-' }}</td>
                                    <td class="py-2.5 px-3 text-slate-700">{{ $pin['port'] ?? '-' }}</td>
                                    <td class="py-2.5 px-3 text-slate-900 font-sans font-medium">{{ $pin['component'] ?? '-' }}</td>
                                    <td class="py-2.5 px-3 text-slate-500 font-sans">{{ $pin['functionDesc'] ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- Tab 3: Langkah Kerja (SOP) -->
    <div x-show="activeTab === 'steps'" class="space-y-4">
        @foreach($module->steps ?? [] as $step)
            <div class="p-5 rounded-xl bg-white border border-slate-200 shadow-sm space-y-2">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-lg bg-emerald-600 text-white font-mono font-bold text-xs flex items-center justify-center">
                        {{ $step['stepNumber'] ?? $loop->iteration }}
                    </span>
                    <h4 class="text-sm font-bold text-slate-900">{{ $step['title'] }}</h4>
                </div>
                <p class="text-xs sm:text-sm text-slate-700 leading-relaxed pl-10">
                    {{ $step['instruction'] }}
                </p>
            </div>
        @endforeach
    </div>

    <!-- Tab 4: Laporan Praktikum -->
    <div x-show="activeTab === 'lks'" class="space-y-6">
        <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-sm space-y-6">
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Form Pengisian Laporan Praktikum</h3>
                    <p class="text-xs text-slate-500">Jawab pertanyaan observasi berbasis data sensor telemetri aktual</p>
                </div>
                @if($currentReport)
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded text-[11px] font-mono font-medium bg-slate-100 text-slate-700">
                            Percobaan ke-{{ $currentReport->attempt_count ?? 1 }}
                        </span>
                        <span class="px-2.5 py-1 rounded text-xs font-mono font-bold uppercase {{ $currentReport->status === 'graded' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                            Status: {{ $currentReport->status }} (Nilai: {{ $currentReport->final_grade ?? 'Belum Dinilai' }})
                        </span>
                    </div>
                @endif
            </div>

            @if($currentReport && $currentReport->status === 'graded')
                <div class="p-4 rounded-xl border border-emerald-200 bg-emerald-50/50 space-y-2">
                    <div class="flex items-center gap-2 text-emerald-900 font-bold text-xs">
                        <i data-lucide="shield-check" class="w-4 h-4 text-emerald-700"></i>
                        <span>Laporan Terkunci — Penilaian Selesai</span>
                    </div>
                    <p class="text-xs text-emerald-800">
                        Laporan ini telah dinilai oleh guru pembimbing dengan nilai akhir <strong>{{ $currentReport->final_grade }}</strong>. Formulir terkunci untuk menjaga integritas asesmen akademik.
                    </p>
                    @if($currentReport->teacher_feedback)
                        <div class="pt-2 border-t border-emerald-200 text-xs text-emerald-900">
                            <span class="font-bold">Umpan Balik Guru:</span> {{ $currentReport->teacher_feedback }}
                        </div>
                    @endif
                </div>
            @endif

            @if($currentReport && !empty($currentReport->telemetry_snapshot))
                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-2">
                    <div class="flex items-center justify-between text-xs font-bold text-slate-800">
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="cpu" class="w-3.5 h-3.5 text-emerald-600"></i>
                            Bukti Telemetri Snapshot (Evidence Ref #{{ $currentReport->evidence_reading_id ?? 'N/A' }})
                        </span>
                        <span class="text-[11px] font-mono text-slate-500">
                            Perangkat: {{ $currentReport->telemetry_snapshot['device_code'] ?? '-' }}
                        </span>
                    </div>
                    @php
                        $snap = $currentReport->telemetry_snapshot ?? [];
                        $hasAnySnapMetric = ($snap['has_telemetry'] ?? null) === true || isset($snap['ph']) || isset($snap['ec']);
                        $snapMetrics = [
                            ['label' => 'pH', 'value' => $snap['ph'] ?? null, 'dec' => 2, 'unit' => ''],
                            ['label' => 'EC', 'value' => $snap['ec'] ?? null, 'dec' => 0, 'unit' => ' µS'],
                            ['label' => 'Suhu', 'value' => $snap['temperature'] ?? null, 'dec' => 1, 'unit' => '°C'],
                            ['label' => 'Kelembapan', 'value' => $snap['humidity'] ?? ($snap['moisture'] ?? null), 'dec' => 1, 'unit' => '%'],
                            ['label' => 'N', 'value' => $snap['nitrogen'] ?? null, 'dec' => 1, 'unit' => ''],
                            ['label' => 'P', 'value' => $snap['phosphorus'] ?? null, 'dec' => 1, 'unit' => ''],
                            ['label' => 'K', 'value' => $snap['potassium'] ?? null, 'dec' => 1, 'unit' => ''],
                        ];
                    @endphp
                    @if($hasAnySnapMetric)
                        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2 pt-1">
                            @foreach($snapMetrics as $m)
                                <div class="p-2 rounded bg-white border border-slate-200 text-center">
                                    <span class="text-[10px] text-slate-500 uppercase block">{{ $m['label'] }}</span>
                                    <span class="text-xs font-mono font-bold text-slate-800 font-tabular">
                                        {{ $m['value'] !== null ? number_format((float) $m['value'], $m['dec']) . $m['unit'] : '—' }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-slate-500 italic">
                            {{ $currentReport->telemetry_snapshot['message'] ?? 'Belum ada transmisi data telemetri dari Trainer Kit yang terhubung.' }}
                        </p>
                    @endif
                </div>
            @endif

            @if(Auth::user()?->isSiswa() && empty($canStudentSubmitLks))
                <div class="p-6 rounded-2xl bg-slate-50 border border-slate-200 text-center space-y-2.5">
                    <div class="w-11 h-11 rounded-2xl bg-white border border-slate-200 text-slate-400 flex items-center justify-center mx-auto shadow-2xs">
                        <i data-lucide="lock" class="w-5 h-5"></i>
                    </div>
                    <h4 class="text-sm font-bold text-slate-900">Pengisian Laporan Belum Dibuka</h4>
                    <p class="text-xs text-slate-500 max-w-md mx-auto leading-relaxed">
                        Modul praktikum ini belum dijadwalkan untuk kelas atau kelompok Anda. Pengisian LKS dan pengumpulan laporan akan otomatis terbuka setelah modul dijadwalkan oleh Guru atau Admin Sekolah.
                    </p>
                </div>
            @else
            <form method="POST" action="{{ route('modules.submit-lks', $module->id) }}" class="space-y-5">
                @csrf

                <!-- Integrasi Sesi Praktikum & Trainer Kit IoT -->
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/90 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <i data-lucide="radio" class="w-4 h-4 text-emerald-600"></i>
                            <span class="text-xs font-bold text-slate-900">Alokasi Sesi Praktikum &amp; Trainer Kit IoT</span>
                        </div>

                        @if(isset($studentKitInfo))
                            @if($studentKitInfo['device'])
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>Terhubung: {{ $studentKitInfo['device']->code }} ({{ $studentKitInfo['source'] === 'schedule' ? 'Jadwal Aktif' : 'Alokasi Kelompok/Profil' }})</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-amber-50 text-amber-800 border border-amber-200">
                                    <i data-lucide="alert-circle" class="w-3 h-3"></i>
                                    <span>Belum ada alokasi unit Kit/Jadwal aktif (pilih manual atau hubungi guru)</span>
                                </span>
                            @endif
                        @endif
                    </div>

                    @php
                        $preselectedScheduleId = old('activity_schedule_id', $currentReport?->activity_schedule_id ?? ($studentKitInfo['active_schedule'] ?? null)?->id);
                        $preselectedDeviceId = old('device_id', $currentReport?->device_id ?? ($studentKitInfo['device'] ?? null)?->id);
                    @endphp

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="activity_schedule_id" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                Sesi Jadwal Praktikum
                            </label>
                            <select
                                name="activity_schedule_id"
                                id="activity_schedule_id"
                                {{ ($currentReport && $currentReport->status === 'graded') ? 'disabled' : '' }}
                                class="w-full text-xs p-2.5 rounded-lg border border-slate-200 bg-white text-slate-800 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600 outline-none {{ ($currentReport && $currentReport->status === 'graded') ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : '' }}"
                            >
                                <option value="">-- Hubungkan Jadwal Praktikum (Opsional) --</option>
                                @foreach($activeSchedules as $sch)
                                    <option value="{{ $sch->id }}" {{ (string) $preselectedScheduleId === (string) $sch->id ? 'selected' : '' }}>
                                        {{ $sch->activity_date?->format('d/m/Y') }} • {{ $sch->classroom?->name ?? 'Semua Kelas' }} • {{ substr($sch->start_time, 0, 5) }}-{{ substr($sch->end_time, 0, 5) }} ({{ $sch->device?->code ?? 'Tanpa Kit' }})
                                    </option>
                                @endforeach
                            </select>
                            <span class="text-[10px] text-slate-400 mt-0.5 block">Pilih sesi jadwal untuk verifikasi kehadiran dan data kelompok.</span>
                        </div>

                        <div>
                            <label for="device_id" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                Unit Trainer Kit IoT (7-in-1 Sensor)
                            </label>
                            <select
                                name="device_id"
                                id="device_id"
                                {{ ($currentReport && $currentReport->status === 'graded') ? 'disabled' : '' }}
                                class="w-full text-xs p-2.5 rounded-lg border border-slate-200 bg-white text-slate-800 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600 outline-none {{ ($currentReport && $currentReport->status === 'graded') ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : '' }}"
                            >
                                <option value="">-- Pilih Stasiun IoT Telemetri (Opsional) --</option>
                                @foreach($devices as $dev)
                                    <option value="{{ $dev->id }}" {{ (string) $preselectedDeviceId === (string) $dev->id ? 'selected' : '' }}>
                                        {{ $dev->code }} — {{ $dev->name }} ({{ $dev->is_online ? 'Online' : 'Offline' }})
                                    </option>
                                @endforeach
                            </select>
                            <span class="text-[10px] text-slate-400 mt-0.5 block">Snapshot sensor 7 parameter akan diambil langsung saat pengumpulan.</span>
                        </div>
                    </div>
                </div>

                @foreach($module->lks_questions ?? [] as $q)
                    @php
                        $savedAns = $currentReport->lks_answers[$q['id']] ?? '';
                    @endphp
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-800">
                            {{ $loop->iteration }}. {{ $q['question'] }}
                        </label>
                        <textarea
                            name="lks_answers[{{ $q['id'] }}]"
                            rows="3"
                            required
                            {{ ($currentReport && $currentReport->status === 'graded') ? 'disabled' : '' }}
                            class="w-full text-xs p-3 rounded-lg border border-slate-300 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600 outline-none transition-all placeholder:text-slate-400 {{ ($currentReport && $currentReport->status === 'graded') ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : '' }}"
                            placeholder="Tuliskan analisis pengamatan kelompokmu di sini..."
                        >{{ old('lks_answers.'.$q['id'], $savedAns) }}</textarea>
                    </div>
                @endforeach

                <div class="space-y-2">
                    <label class="block text-xs font-bold text-slate-800">Catatan Observasi Tambahan & Kendala Lapangan</label>
                    <textarea
                        name="observation_notes"
                        rows="2"
                        {{ ($currentReport && $currentReport->status === 'graded') ? 'disabled' : '' }}
                        class="w-full text-xs p-3 rounded-lg border border-slate-300 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600 outline-none transition-all placeholder:text-slate-400 {{ ($currentReport && $currentReport->status === 'graded') ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : '' }}"
                        placeholder="Kondisi cuaca, respons tanaman, atau deviasi sensor jika ada..."
                    >{{ old('observation_notes', $currentReport->observation_notes ?? '') }}</textarea>
                </div>

                @if($currentReport && $currentReport->status !== 'graded')
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-800">Catatan Revisi (Opsional)</label>
                        <textarea
                            name="revision_notes"
                            rows="1"
                            class="w-full text-xs p-2.5 rounded-lg border border-slate-300 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600 outline-none transition-all placeholder:text-slate-400"
                            placeholder="Tuliskan alasan perbaikan laporan jika melakukan pengumpulan ulang..."
                        >{{ old('revision_notes', $currentReport->revision_notes ?? '') }}</textarea>
                    </div>
                @endif

                @if(!$currentReport || $currentReport->status !== 'graded')
                    <div class="pt-2 flex items-center justify-between">
                        <p class="text-[11px] text-slate-400">
                            * Snapshot telemetri 7-in-1 saat submit akan otomatis disertakan ke laporan sebagai bukti autentik.
                        </p>
                        <button
                            type="submit"
                            class="px-5 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition-colors flex items-center gap-2"
                        >
                            <i data-lucide="send" class="w-3.5 h-3.5"></i>
                            <span>{{ $currentReport ? 'Kumpulkan Revisi Laporan' : 'Kumpulkan Laporan Praktikum' }}</span>
                        </button>
                    </div>
                @endif
            </form>
            @endif
        </div>
    </div>

    <!-- Tab 5: Rubrik Penilaian Guru -->
    <div x-show="activeTab === 'rubric'" class="space-y-6">
        <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-sm space-y-6">
            <div class="border-b border-slate-100 pb-4">
                <h3 class="text-sm font-bold text-slate-900">Rubrik Asesmen Kompetensi Vokasi 4-Skala</h3>
                <p class="text-xs text-slate-500">Standar evaluasi ketercapaian capaian pembelajaran Kurikulum Merdeka SMK</p>
            </div>

            <!-- Rubric Criteria Reference -->
            <div class="space-y-4">
                @foreach($module->rubric ?? [] as $aspect)
                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-3">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-slate-900">{{ $aspect['name'] }}</h4>
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-100 text-emerald-800">
                                Bobot: {{ $aspect['weight'] }}%
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 text-[11px]">
                            <div class="p-2.5 rounded bg-white border border-slate-200 space-y-1">
                                <span class="text-[10px] font-bold text-emerald-700 block uppercase">Sangat Kompeten (4)</span>
                                <p class="text-slate-600">{{ $aspect['criteria']['score4'] ?? '-' }}</p>
                            </div>
                            <div class="p-2.5 rounded bg-white border border-slate-200 space-y-1">
                                <span class="text-[10px] font-bold text-blue-700 block uppercase">Kompeten (3)</span>
                                <p class="text-slate-600">{{ $aspect['criteria']['score3'] ?? '-' }}</p>
                            </div>
                            <div class="p-2.5 rounded bg-white border border-slate-200 space-y-1">
                                <span class="text-[10px] font-bold text-amber-700 block uppercase">Cukup Kompeten (2)</span>
                                <p class="text-slate-600">{{ $aspect['criteria']['score2'] ?? '-' }}</p>
                            </div>
                            <div class="p-2.5 rounded bg-white border border-slate-200 space-y-1">
                                <span class="text-[10px] font-bold text-rose-700 block uppercase">Belum Kompeten (1)</span>
                                <p class="text-slate-600">{{ $aspect['criteria']['score1'] ?? '-' }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Guru Grading Table if reports exist or for authorized staff -->
            @if(Auth::check() && (Auth::user()->isGuru() || Auth::user()->isSuperuser() || Auth::user()->isAdmin()))
                <div class="pt-6 border-t border-slate-200 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="space-y-0.5">
                            <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Laporan Siswa Masuk (Perlu Penilaian)</h4>
                            <p class="text-[11px] text-slate-500">Evaluasi lembar kerja siswa berdasarkan rubrik 4-skala Kurikulum Merdeka.</p>
                        </div>

                        @if($classrooms->isNotEmpty())
                            <form method="GET" action="{{ route('modules.show', $module->id) }}" class="flex items-center gap-2">
                                <input type="hidden" name="tab" value="rubric">
                                <label for="classroom_id" class="text-xs font-medium text-slate-600 whitespace-nowrap">Filter Rombel:</label>
                                <select
                                    name="classroom_id"
                                    id="classroom_id"
                                    onchange="this.form.submit()"
                                    class="px-2.5 py-1.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:ring-1 focus:ring-emerald-500 cursor-pointer"
                                >
                                    <option value="">Semua Rombel / Kelas</option>
                                    @foreach($classrooms as $cls)
                                        <option value="{{ $cls->id }}" {{ (string) $selectedClassroomId === (string) $cls->id ? 'selected' : '' }}>
                                            {{ $cls->name }}{{ $cls->department ? ' (' . $cls->department . ')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @if(!empty($selectedClassroomId))
                                    <a
                                        href="{{ route('modules.show', ['id' => $module->id, 'tab' => 'rubric']) }}"
                                        class="text-xs text-slate-500 hover:text-slate-800 font-medium px-2 py-1 rounded hover:bg-slate-100 transition-colors"
                                    >
                                        Reset
                                    </a>
                                @endif
                            </form>
                        @endif
                    </div>

                    @if($allReports->isEmpty())
                        <div class="p-8 text-center bg-slate-50 rounded-xl border border-slate-200/80 space-y-2">
                            <div class="w-10 h-10 mx-auto rounded-full bg-slate-100 flex items-center justify-center text-slate-400">
                                <i data-lucide="inbox" class="w-5 h-5"></i>
                            </div>
                            <h5 class="text-xs font-bold text-slate-800">Belum Ada Pengumpulan Laporan</h5>
                            <p class="text-[11px] text-slate-500 max-w-sm mx-auto">
                                @if(!empty($selectedClassroomId))
                                    Tidak ada laporan praktikum yang masuk dari rombel/kelas yang dipilih.
                                @else
                                    Siswa belum mengumpulkan laporan praktikum digital untuk modul pertemuan ini.
                                @endif
                            </p>
                        </div>
                    @else
                        <div class="space-y-4">
                            @foreach($allReports as $rep)
                                <div class="p-4 rounded-xl border border-slate-200 bg-white space-y-3">
                                    <div class="flex items-center justify-between flex-wrap gap-2">
                                        <div class="space-y-0.5">
                                            <div class="flex items-center gap-2">
                                                <span class="text-xs font-bold text-slate-900">{{ $rep->user->name ?? 'Siswa' }}</span>
                                                <span class="text-[11px] text-slate-500 font-mono">({{ $rep->user->email }})</span>
                                                @php
                                                    $repClassroomName = $rep->user?->profile?->classroom?->name ?? $rep->user?->profile?->class_grade;
                                                @endphp
                                                @if($repClassroomName)
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700">
                                                        {{ $repClassroomName }}
                                                    </span>
                                                @endif
                                            </div>
                                            @if($rep->device || $rep->schedule)
                                                <div class="text-[10px] text-slate-500 flex items-center gap-2 font-mono">
                                                    @if($rep->device)
                                                        <span>Unit IoT: <strong class="text-slate-700">{{ $rep->device->code }}</strong></span>
                                                    @endif
                                                    @if($rep->schedule)
                                                        <span>• Jadwal: {{ $rep->schedule->activity_date?->format('d/m/Y') }}</span>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>

                                        <span class="px-2.5 py-1 rounded text-[10px] font-mono font-bold uppercase {{ $rep->status === 'graded' ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-amber-100 text-amber-800 border border-amber-200' }}">
                                            {{ $rep->status }} • Nilai: {{ $rep->final_grade ?? 'Belum Dinilai' }}
                                        </span>
                                    </div>

                                    <!-- Student Answers Preview -->
                                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-100 space-y-2 text-xs">
                                        <div class="font-bold text-slate-700 text-[11px]">Jawaban Observasi LKS:</div>
                                        @foreach($module->lks_questions ?? [] as $q)
                                            <div class="space-y-0.5 pl-2 border-l-2 border-emerald-500">
                                                <div class="font-medium text-slate-800 text-[11px]">{{ $loop->iteration }}. {{ $q['question'] }}</div>
                                                <div class="text-slate-600 text-[11px] italic">
                                                    "{{ $rep->lks_answers[$q['id']] ?? '—' }}"
                                                </div>
                                            </div>
                                        @endforeach
                                        @if($rep->observation_notes)
                                            <div class="pt-1 text-[11px] text-slate-500">
                                                <strong class="text-slate-700">Catatan Siswa:</strong> {{ $rep->observation_notes }}
                                            </div>
                                        @endif
                                    </div>

                                    <form method="POST" action="{{ route('modules.grade-report', $rep->id) }}" class="space-y-3 pt-2">
                                        @csrf
                                        @if(!empty($selectedClassroomId))
                                            <input type="hidden" name="classroom_id" value="{{ $selectedClassroomId }}">
                                        @endif
                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                            @foreach($module->rubric ?? [] as $aspect)
                                                <div>
                                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">
                                                        {{ $aspect['name'] }}
                                                    </label>
                                                    <select
                                                        name="rubric_scores[{{ $aspect['id'] }}]"
                                                        class="w-full text-xs p-2 rounded-lg border border-slate-300 bg-white focus:border-emerald-600 outline-none"
                                                    >
                                                        <option value="4" {{ ($rep->rubric_scores[$aspect['id']] ?? 3) == 4 ? 'selected' : '' }}>4 - Sangat Kompeten (100)</option>
                                                        <option value="3" {{ ($rep->rubric_scores[$aspect['id']] ?? 3) == 3 ? 'selected' : '' }}>3 - Kompeten (85)</option>
                                                        <option value="2" {{ ($rep->rubric_scores[$aspect['id']] ?? 3) == 2 ? 'selected' : '' }}>2 - Cukup (75)</option>
                                                        <option value="1" {{ ($rep->rubric_scores[$aspect['id']] ?? 3) == 1 ? 'selected' : '' }}>1 - Belum Kompeten (60)</option>
                                                    </select>
                                                </div>
                                            @endforeach
                                        </div>

                                        <div>
                                            <input
                                                type="text"
                                                name="teacher_feedback"
                                                value="{{ $rep->teacher_feedback }}"
                                                placeholder="Catatan guru pembimbing..."
                                                class="w-full text-xs p-2.5 rounded-lg border border-slate-300 focus:border-emerald-600 outline-none"
                                            />
                                        </div>

                                        <div class="flex justify-end">
                                            <button
                                                type="submit"
                                                class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-colors shadow-sm"
                                            >
                                                Simpan Nilai Siswa
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <!-- Tab 6: Materi Modul (PDF Viewer) -->
    <div x-show="activeTab === 'pdf'" x-cloak class="space-y-4">
        @if(!empty($module->pdf_path))
            <div class="p-4 rounded-xl bg-white border border-slate-200 shadow-2xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <i data-lucide="file-text" class="w-4 h-4 text-emerald-600"></i>
                        <span>Buku Panduan / Materi Praktikum #{{ $module->meeting_number }} (PDF)</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Format dokumen panduan resmi untuk siswa dan guru saat praktikum.</p>
                </div>
                <a
                    href="{{ asset('storage/' . $module->pdf_path) }}"
                    target="_blank"
                    download
                    class="px-3.5 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold flex items-center gap-1.5 transition-colors shadow-2xs cursor-pointer"
                >
                    <i data-lucide="download" class="w-3.5 h-3.5"></i>
                    <span>Unduh PDF</span>
                </a>
            </div>

            <div class="rounded-2xl border border-slate-200 overflow-hidden bg-slate-100 shadow-sm">
                <iframe
                    src="{{ asset('storage/' . $module->pdf_path) }}"
                    class="w-full h-[650px] sm:h-[800px] border-0"
                    title="PDF Viewer Modul Praktikum #{{ $module->meeting_number }}"
                >
                    <div class="p-6 text-center text-xs text-slate-500">
                        Browser Anda tidak mendukung pratinjau PDF langsung. 
                        <a href="{{ asset('storage/' . $module->pdf_path) }}" class="text-emerald-700 underline font-semibold">Klik di sini untuk mengunduh berkas PDF</a>.
                    </div>
                </iframe>
            </div>
        @else
            <div class="p-8 rounded-2xl bg-white border border-slate-200 text-center space-y-3 shadow-2xs">
                <div class="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center mx-auto text-slate-400">
                    <i data-lucide="file-text" class="w-6 h-6"></i>
                </div>
                <h4 class="text-sm font-semibold text-slate-700">Berkas Materi PDF Belum Diunggah</h4>
                <p class="text-xs text-slate-500 max-w-md mx-auto">
                    Guru atau Superuser dapat mengunggah buku panduan praktikum format PDF untuk pertemuan #{{ $module->meeting_number }} ini melalui menu Edit Modul.
                </p>
                @can('update', $module)
                    <a href="{{ route('modules.edit', $module->id) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold transition-colors">
                        <i data-lucide="upload" class="w-3.5 h-3.5"></i>
                        <span>Unggah Berkas PDF Sekarang</span>
                    </a>
                @endcan
            </div>
        @endif
    </div>
</div>
@endsection
