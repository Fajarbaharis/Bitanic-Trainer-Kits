@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Unboxed Header & Action Bar matching approved Monitoring IoT & Analytics -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1">
            <x-breadcrumb :items="[
                ['label' => \App\Support\BreadcrumbGroup::for('academic')],
                ['label' => 'Laporan Praktikum'],
            ]" />
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight font-sans">
                Laporan Praktikum
            </h1>
            <p class="text-xs text-slate-500">
                Pengumpulan, pemeriksaan, dan penilaian hasil praktikum siswa
            </p>
        </div>

        <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
            @if(!empty($isSuperuser) && $schools->isNotEmpty())
                <form method="GET" action="{{ url('/reports') }}" class="flex items-center gap-2">
                    <label for="school_id" class="text-xs font-semibold text-slate-600">Sekolah:</label>
                    <select
                        id="school_id"
                        name="school_id"
                        onchange="this.form.requestSubmit()"
                        class="px-3 py-1.5 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 shadow-2xs cursor-pointer"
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

            @if(!empty($user) && ($user->isGuru() || $user->isSuperuser() || $user->isAdmin()))
                <a
                    href="{{ url('/reports/export' . ($currentClass ? '?class=' . urlencode($currentClass) : '') . ($currentModuleId ? ($currentClass ? '&' : '?') . 'module_id=' . $currentModuleId : '') . ($selectedSchoolId ? (($currentClass || $currentModuleId) ? '&' : '?') . 'school_id=' . $selectedSchoolId : '')) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition-colors"
                    title="Unduh rekapitulasi laporan praktikum siswa format CSV"
                >
                    <i data-lucide="download" class="w-4 h-4"></i>
                    <span>Ekspor CSV</span>
                </a>
            @endif

            <a
                href="{{ url('/modules') }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-2xs transition-colors"
                title="Lihat katalog 12 modul praktikum ATPH"
            >
                <i data-lucide="book-open" class="w-4 h-4"></i>
                <span>Katalog 12 Modul</span>
            </a>
        </div>
    </div>

    <!-- Contextual Summary Strip (4 Cards) -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
        <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-2xs">
            <div class="text-xs font-medium text-slate-500">Total Pengumpulan</div>
            <div class="text-2xl font-semibold text-slate-900 tabular-nums mt-1">
                {{ number_format($stats['total'], 0, ',', '.') }} <span class="text-xs font-normal text-slate-500">Laporan</span>
            </div>
            <div class="text-[11px] text-slate-400 mt-0.5">Seluruh modul praktikum</div>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-2xs">
            <div class="text-xs font-medium text-slate-500">Menunggu Review</div>
            <div class="text-2xl font-semibold {{ $stats['submitted'] > 0 ? 'text-amber-700' : 'text-slate-900' }} tabular-nums mt-1">
                {{ number_format($stats['submitted'], 0, ',', '.') }} <span class="text-xs font-normal text-slate-500">Laporan</span>
            </div>
            <div class="text-[11px] text-slate-400 mt-0.5">Perlu verifikasi &amp; nilai guru</div>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-2xs">
            <div class="text-xs font-medium text-slate-500">Selesai Dinilai</div>
            <div class="text-2xl font-semibold {{ $stats['graded'] > 0 ? 'text-emerald-700' : 'text-slate-900' }} tabular-nums mt-1">
                {{ number_format($stats['graded'], 0, ',', '.') }} <span class="text-xs font-normal text-slate-500">Laporan</span>
            </div>
            <div class="text-[11px] text-slate-400 mt-0.5">Telah diberi skor rubrik</div>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-2xs">
            <div class="text-xs font-medium text-slate-500">Rata-Rata Nilai</div>
            <div class="text-2xl font-semibold text-slate-900 tabular-nums mt-1">
                {{ $stats['avg_grade'] !== null ? number_format($stats['avg_grade'], 1, ',', '.') : '—' }}
            </div>
            <div class="text-[11px] text-slate-400 mt-0.5">Skala 0 – 100 (laporan dinilai)</div>
        </div>
    </div>

    <!-- Turbo Frame: Filter Bar + Reports Table -->
    <turbo-frame id="reports_table" target="_top" class="block space-y-4">
        <!-- Filter Bar -->
        <div class="p-3.5 sm:p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs">
            <form
                method="GET"
                action="{{ url('/reports') }}"
                data-turbo-frame="reports_table"
                data-turbo-action="replace"
                class="flex flex-wrap items-center gap-3"
            >
                @if($isSuperuser && $selectedSchoolId)
                    <input type="hidden" name="school_id" value="{{ $selectedSchoolId }}">
                @endif

                <div class="flex items-center gap-2">
                    <label for="status" class="text-xs font-semibold text-slate-600">Status:</label>
                    <select
                        id="status"
                        name="status"
                        onchange="this.form.requestSubmit()"
                        class="px-3 py-1.5 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 cursor-pointer"
                    >
                        <option value="">Semua Status</option>
                        <option value="submitted" {{ $currentStatus === 'submitted' ? 'selected' : '' }}>Menunggu Review</option>
                        <option value="graded" {{ $currentStatus === 'graded' ? 'selected' : '' }}>Selesai Dinilai</option>
                        <option value="revision_needed" {{ $currentStatus === 'revision_needed' ? 'selected' : '' }}>Perlu Revisi</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <label for="module_id" class="text-xs font-semibold text-slate-600">Modul:</label>
                    <select
                        id="module_id"
                        name="module_id"
                        onchange="this.form.requestSubmit()"
                        class="px-3 py-1.5 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 max-w-xs cursor-pointer"
                    >
                        <option value="">Semua Modul Praktikum</option>
                        @foreach($modules as $m)
                            <option value="{{ $m->id }}" {{ (string)$currentModuleId === (string)$m->id ? 'selected' : '' }}>
                                #{{ $m->meeting_number }} — {{ $m->title }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if(isset($classrooms) && $classrooms->isNotEmpty())
                    <div class="flex items-center gap-2">
                        <label for="class" class="text-xs font-semibold text-slate-600">Kelas:</label>
                        <select
                            id="class"
                            name="class"
                            onchange="this.form.requestSubmit()"
                            class="px-3 py-1.5 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 cursor-pointer"
                        >
                            <option value="">Semua Kelas</option>
                            @foreach($classrooms as $cls)
                                <option value="{{ $cls->name }}" {{ (string)$currentClass === (string)$cls->name ? 'selected' : '' }}>
                                    {{ $cls->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if($currentStatus || $currentModuleId || $currentClass)
                    <a
                        href="{{ url('/reports' . ($isSuperuser && $selectedSchoolId ? '?school_id='.$selectedSchoolId : '')) }}"
                        data-turbo-frame="reports_table"
                        data-turbo-action="replace"
                        class="text-xs font-semibold text-rose-600 hover:text-rose-700 transition-colors"
                    >
                        Reset Filter
                    </a>
                @endif
            </form>
        </div>

        <!-- Reports Table -->
        <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 shadow-2xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Daftar Laporan Praktikum Siswa</h2>
                    <p class="text-[11px] text-slate-500">Penilaian rubrik 4-skala dan bukti telemetri sensor praktikum</p>
                </div>
                <div class="text-[11px] text-slate-500 font-medium">
                    Total data: <span class="font-semibold text-slate-800 tabular-nums">{{ $reports->total() }}</span> laporan
                </div>
            </div>

            <div class="overflow-x-auto -mx-4 sm:mx-0">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50/70 text-slate-600 text-[11px] font-semibold">
                            <th class="py-2.5 px-3">Praktikan</th>
                            <th class="py-2.5 px-3">Modul &amp; Pertemuan</th>
                            <th class="py-2.5 px-3">Snapshot Sensor Telemetri</th>
                            <th class="py-2.5 px-3">Waktu Kumpul</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3">Nilai</th>
                            <th class="py-2.5 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-sans text-xs">
                        @forelse($reports as $r)
                            @php
                                $snap = $r->telemetry_snapshot ?? [];
                                $hasTelemetry = ! empty($snap) && (
                                    ($snap['has_telemetry'] ?? null) === true
                                    || (! array_key_exists('has_telemetry', $snap) && (isset($snap['ph']) || isset($snap['moisture']) || isset($snap['humidity']) || isset($snap['ec'])))
                                );
                                $moistureVal = $snap['moisture'] ?? $snap['humidity'] ?? null;
                                $studentClass = $r->user?->profile?->classroom?->name ?? $r->user?->profile?->class_grade ?? 'Kelas ATPH';
                                $isEvaluator = $user && ($user->isGuru() || $user->isSuperuser() || $user->isAdmin());
                                $actionUrl = $isEvaluator
                                    ? route('modules.show', array_filter([
                                        'id' => $r->module_id ?? 1,
                                        'tab' => 'rubric',
                                        'classroom_id' => $r->user?->profile?->classroom_id,
                                    ]))
                                    : route('modules.show', [
                                        'id' => $r->module_id ?? 1,
                                        'tab' => 'lks',
                                    ]);
                                $actionLabel = $isEvaluator
                                    ? ($r->status === 'graded' ? 'Lihat Rubrik' : 'Nilai LKS & Rubrik')
                                    : ($r->status === 'revision' ? 'Revisi LKS' : 'Lihat LKS');
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-3">
                                    <div class="font-semibold text-slate-900">{{ $r->user->name ?? 'Siswa Praktikan' }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        <span class="font-mono">{{ $r->user->profile->identifier_number ?? 'NISN —' }}</span>
                                        <span class="text-slate-300 mx-1">·</span>
                                        <span>{{ $studentClass }}</span>
                                    </div>
                                </td>
                                <td class="py-3 px-3">
                                    <div class="font-semibold text-slate-800 line-clamp-1">
                                        #{{ $r->module->meeting_number ?? '-' }} {{ $r->module->title ?? '-' }}
                                    </div>
                                    <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                                        <span class="inline-block text-[10px] font-medium text-emerald-800 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">
                                            {{ $r->module->badge ?? 'Praktikum' }}
                                        </span>
                                        @if($r->device)
                                            <span class="inline-block text-[10px] font-mono font-medium text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200">
                                                {{ $r->device->code }}
                                            </span>
                                        @endif
                                        @if($r->schedule)
                                            <span class="text-[10px] text-slate-500 font-tabular">
                                                · Sesi {{ $r->schedule->activity_date?->format('d/m') }}@if($r->schedule->start_time && $r->schedule->end_time) ({{ substr($r->schedule->start_time, 0, 5) }}–{{ substr($r->schedule->end_time, 0, 5) }})@endif
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-3">
                                    @if($hasTelemetry)
                                        <div class="flex items-center gap-1.5 font-mono text-[11px] text-slate-700 flex-wrap">
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 tabular-nums">pH: {{ $snap['ph'] ?? '-' }}</span>
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 tabular-nums">Lengas: {{ $moistureVal ?? '-' }}%</span>
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 tabular-nums">EC: {{ $snap['ec'] ?? '-' }}</span>
                                        </div>
                                    @else
                                        <span class="text-slate-400 italic text-[11px]">
                                            {{ $snap['message'] ?? 'Tidak ada snapshot' }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap tabular-nums text-[11px] text-slate-600 font-medium">
                                    {{ $r->created_at ? $r->created_at->format('d/m/Y H:i') : '-' }} WIB
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    @if($r->status === 'graded')
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>Selesai Dinilai
                                        </span>
                                    @elseif($r->status === 'submitted')
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>Menunggu Review
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-800 border border-rose-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>Perlu Revisi
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 tabular-nums font-semibold text-sm whitespace-nowrap">
                                    @if($r->final_grade !== null)
                                        <span class="text-slate-900">{{ number_format($r->final_grade, 0) }}</span>
                                        <span class="text-xs text-slate-400 font-normal">/100</span>
                                    @else
                                        <span class="text-slate-400 font-normal text-xs">-</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        @php
                                            $sessionDeviceId = $r->schedule?->device_id ?? $r->device_id;
                                            $sessionDate = $r->schedule?->activity_date?->format('Y-m-d');
                                        @endphp
                                        @if($r->schedule && $sessionDeviceId && $sessionDate)
                                            <a
                                                href="{{ route('telemetry.history', array_filter([
                                                    'school_id' => !empty($isSuperuser) && !empty($selectedSchoolId) ? $selectedSchoolId : null,
                                                    'device_id' => $sessionDeviceId,
                                                    'start_date' => $sessionDate,
                                                    'end_date' => $sessionDate,
                                                    'start_time' => $r->schedule->start_time ? substr($r->schedule->start_time, 0, 5) : null,
                                                    'end_time' => $r->schedule->end_time ? substr($r->schedule->end_time, 0, 5) : null,
                                                ])) }}"
                                                class="px-2 py-1.5 rounded-lg bg-white hover:bg-slate-50 text-slate-600 hover:text-emerald-700 border border-slate-200 font-medium text-xs transition-colors inline-flex items-center gap-1"
                                                title="Lihat data sensor selama sesi praktikum ini"
                                            >
                                                <i data-lucide="activity" class="w-3.5 h-3.5 text-emerald-600"></i>
                                                <span>Telemetri</span>
                                            </a>
                                        @endif
                                        <a
                                            href="{{ $actionUrl }}"
                                            class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-emerald-50 hover:text-emerald-700 text-slate-700 font-semibold text-xs transition-colors inline-flex items-center gap-1.5"
                                        >
                                            <span>{{ $actionLabel }}</span>
                                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                        <i data-lucide="file-text" class="w-6 h-6"></i>
                                    </div>
                                    <h3 class="text-sm font-semibold text-slate-800">Belum Ada Laporan Praktikum</h3>
                                    <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                                        Pengumpulan laporan praktikum akan terdaftar di sini setelah siswa mengumpulkan laporan dari modul praktikum.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-table-pagination :paginator="$reports" class="-mx-4 sm:-mx-5 -mb-4 sm:-mb-5 rounded-b-2xl border-t border-slate-100" />
        </div>
    </turbo-frame>
</div>
@endsection
