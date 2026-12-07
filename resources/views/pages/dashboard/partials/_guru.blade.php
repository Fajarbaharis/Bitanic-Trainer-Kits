@php
    $guruClassrooms = $guruData['classrooms'] ?? collect();
    $guruActiveSessions = $guruData['active_sessions'] ?? collect();
    $guruTodaySchedules = $guruData['today_schedules'] ?? collect();
    $guruPendingReports = $guruData['recent_pending_reports'] ?? collect();
    $pendingCount = (int) ($guruData['pending_reports_count'] ?? 0);
    $revisionCount = (int) ($guruData['revision_reports_count'] ?? 0);
    $studentsCount = (int) ($guruData['students_count'] ?? 0);
    $groupsCount = (int) ($guruData['groups_count'] ?? 0);
@endphp

<div class="space-y-6">
    {{-- Sesi Praktikum Aktif Saat Ini (Pemantauan Alat) --}}
    <section class="rounded-2xl bg-white border border-slate-200/90 p-5 sm:p-6 shadow-2xs" aria-labelledby="guru-active-session-heading">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <div class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600">
                    <span class="w-2 h-2 rounded-full {{ $guruActiveSessions->isNotEmpty() ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                    <span>Status Pemantauan Praktikum</span>
                </div>
                <h2 id="guru-active-session-heading" class="text-lg sm:text-xl font-bold tracking-tight text-slate-900">
                    @if($guruActiveSessions->isNotEmpty())
                        {{ $guruActiveSessions->count() }} Sesi Praktikum Sedang Berlangsung
                    @else
                        Tidak Ada Sesi Praktikum Aktif Saat Ini
                    @endif
                </h2>
                <p class="text-sm text-slate-600">
                    @if($guruActiveSessions->isNotEmpty())
                        Unit Trainer Kit untuk kelas bimbingan Anda sedang aktif dan dapat dipantau secara langsung.
                    @else
                        Pemantauan Trainer Kit terbuka otomatis saat jadwal praktikum kelas bimbingan Anda sedang berlangsung.
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a
                    href="{{ route('schedules.index') }}"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-semibold transition-colors"
                >
                    <i data-lucide="calendar" class="w-4 h-4 text-slate-500"></i>
                    <span>Jadwal Praktikum</span>
                </a>
                @if($guruActiveSessions->isNotEmpty())
                    @php $firstActive = $guruActiveSessions->first(); @endphp
                    <a
                        href="{{ route('iot.index', ['device_id' => $firstActive->device_id]) }}"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white text-xs font-semibold transition-colors"
                    >
                        <i data-lucide="activity" class="w-4 h-4"></i>
                        <span>Pantau {{ $firstActive->device?->code ?? 'Trainer Kit' }}</span>
                    </a>
                @endif
            </div>
        </div>

        @if($guruActiveSessions->isNotEmpty())
            <div class="mt-4 pt-4 border-t border-slate-100 grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($guruActiveSessions as $session)
                    <a
                        href="{{ route('iot.index', ['device_id' => $session->device_id]) }}"
                        class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-emerald-200 bg-emerald-50/50 hover:bg-emerald-50 transition-colors"
                    >
                        <div class="min-w-0 space-y-0.5">
                            <div class="text-xs font-bold text-slate-900 truncate">{{ $session->title }}</div>
                            <div class="text-xs text-slate-600 truncate">
                                {{ $session->classroom?->name ?? 'Kelas' }}
                                @if($session->studentGroup)
                                    · {{ $session->studentGroup->name }}
                                @endif
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-xs font-mono font-bold text-emerald-800">{{ $session->device?->code }}</div>
                            <div class="text-[11px] font-tabular text-slate-500">
                                {{ substr((string) $session->start_time, 0, 5) }}-{{ substr((string) $session->end_time, 0, 5) }} WIB
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Ringkasan Metrik Kelas & Penilaian --}}
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-4" aria-label="Ringkasan Pendampingan Guru">
        <a href="{{ route('classes.index') }}" class="rounded-xl bg-white border border-slate-200/90 p-4 shadow-2xs hover:border-slate-300 transition-colors">
            <div class="text-xs font-medium text-slate-500">Kelas Bimbingan</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 font-tabular">{{ $guruClassrooms->count() }}</div>
            <div class="mt-1 text-[11px] text-slate-500 font-tabular">{{ $studentsCount }} siswa · {{ $groupsCount }} kelompok</div>
        </a>

        <a href="{{ route('schedules.index') }}" class="rounded-xl bg-white border border-slate-200/90 p-4 shadow-2xs hover:border-slate-300 transition-colors">
            <div class="text-xs font-medium text-slate-500">Jadwal Hari Ini</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 font-tabular">{{ $guruTodaySchedules->count() }}</div>
            <div class="mt-1 text-[11px] text-slate-500">Sesi praktikum kelas Anda</div>
        </a>

        <a href="{{ route('reports.index', ['status' => 'submitted']) }}" class="rounded-xl bg-white border border-slate-200/90 p-4 shadow-2xs hover:border-slate-300 transition-colors">
            <div class="text-xs font-medium text-slate-500">Menunggu Dinilai</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 font-tabular">{{ $pendingCount }}</div>
            <div class="mt-1 text-[11px] text-slate-500">Laporan LKS siswa bimbingan</div>
        </a>

        <a href="{{ route('reports.index', ['status' => 'revision']) }}" class="rounded-xl bg-white border border-slate-200/90 p-4 shadow-2xs hover:border-slate-300 transition-colors">
            <div class="text-xs font-medium text-slate-500">Dalam Revisi</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 font-tabular">{{ $revisionCount }}</div>
            <div class="mt-1 text-[11px] text-slate-500">Menunggu perbaikan siswa</div>
        </a>
    </section>

    {{-- Detail Kelas Bimbingan & Antrean Penilaian --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- Kolom Kiri: Kelas Bimbingan --}}
        <section class="rounded-2xl bg-white border border-slate-200/90 p-5 shadow-2xs flex flex-col justify-between gap-4" aria-labelledby="guru-classes-heading">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h3 id="guru-classes-heading" class="text-sm font-bold text-slate-900">Kelas Bimbingan Anda</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Kelola pembagian kelompok dan ketua kelompok per kelas.</p>
                </div>
                <a href="{{ route('classes.index') }}" class="text-xs font-semibold text-[#0c3c26] hover:underline shrink-0">
                    Lihat Semua
                </a>
            </div>

            <div class="space-y-2.5">
                @forelse($guruClassrooms as $cls)
                    <a
                        href="{{ route('classes.show', $cls->id) }}"
                        class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-200/80 hover:border-emerald-300 hover:bg-emerald-50/30 transition-colors"
                    >
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-slate-900 truncate">{{ $cls->name }}</div>
                            <div class="text-xs text-slate-500 truncate">
                                {{ $cls->departmentProgram?->code ?? 'Umum' }} · {{ $cls->academic_year ?: 'Aktif' }}
                            </div>
                        </div>
                        <div class="flex items-center gap-3 shrink-0 text-xs font-tabular text-slate-600">
                            <span>{{ $cls->profiles_count }} siswa</span>
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold">{{ $cls->groups_count }} kelompok</span>
                        </div>
                    </a>
                @empty
                    <div class="py-8 text-center text-xs text-slate-500">
                        Admin sekolah belum menugaskan kelas bimbingan kepada Anda.
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Kolom Kanan: Antrean Penilaian Laporan --}}
        <section class="rounded-2xl bg-white border border-slate-200/90 p-5 shadow-2xs flex flex-col justify-between gap-4" aria-labelledby="guru-reports-heading">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h3 id="guru-reports-heading" class="text-sm font-bold text-slate-900">Antrean Penilaian LKS</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Laporan terbaru dari siswa kelas bimbingan Anda.</p>
                </div>
                <a href="{{ route('reports.index') }}" class="text-xs font-semibold text-[#0c3c26] hover:underline shrink-0">
                    Buka Hub Laporan
                </a>
            </div>

            <div class="space-y-2.5">
                @forelse($guruPendingReports as $report)
                    <a
                        href="{{ route('reports.show', $report->id) }}"
                        class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-200/80 hover:border-emerald-300 hover:bg-emerald-50/30 transition-colors"
                    >
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-slate-900 truncate">{{ $report->user?->name ?? 'Siswa' }}</div>
                            <div class="text-xs text-slate-500 truncate">
                                {{ $report->user?->profile?->classroom?->name ?? 'Kelas' }}
                                @if($report->module)
                                    · Modul #{{ $report->module->meeting_number }}: {{ $report->module->title }}
                                @endif
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-md bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-semibold shrink-0">
                            Nilai
                        </span>
                    </a>
                @empty
                    <div class="py-8 text-center text-xs text-slate-500">
                        Belum ada laporan siswa bimbingan yang menunggu penilaian.
                    </div>
                @endforelse
            </div>
        </section>
    </div>

    {{-- Jadwal Praktikum Hari Ini --}}
    <section class="rounded-2xl bg-white border border-slate-200/90 p-5 shadow-2xs space-y-3" aria-labelledby="guru-today-schedules-heading">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h3 id="guru-today-schedules-heading" class="text-sm font-bold text-slate-900">Jadwal Praktikum Hari Ini</h3>
                <p class="text-xs text-slate-500 mt-0.5">Daftar sesi terjadwal untuk kelas bimbingan Anda pada hari ini.</p>
            </div>
            <a href="{{ route('schedules.index') }}" class="text-xs font-semibold text-[#0c3c26] hover:underline shrink-0">
                Kelola Jadwal
            </a>
        </div>

        @if($guruTodaySchedules->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($guruTodaySchedules as $sched)
                    <div class="p-3.5 rounded-xl border border-slate-200/80 bg-slate-50/50 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold font-tabular text-slate-800">
                                {{ substr((string) $sched->start_time, 0, 5) }}-{{ substr((string) $sched->end_time, 0, 5) }} WIB
                            </span>
                            @if($sched->device)
                                <span class="text-[11px] font-mono font-semibold text-emerald-800 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded">
                                    {{ $sched->device->code }}
                                </span>
                            @endif
                        </div>
                        <div class="text-sm font-semibold text-slate-900 truncate">{{ $sched->title }}</div>
                        <div class="text-xs text-slate-600 truncate">
                            {{ $sched->classroom?->name ?? 'Kelas' }}
                            @if($sched->studentGroup)
                                · {{ $sched->studentGroup->name }}
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="py-6 text-center text-xs text-slate-500">
                Tidak ada jadwal praktikum untuk kelas bimbingan Anda hari ini.
            </div>
        @endif
    </section>
</div>
