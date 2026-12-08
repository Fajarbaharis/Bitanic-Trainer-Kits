@extends('layouts.app')

@section('content')
@php
    $liveQueryUrl = route('iot.live', array_filter([
        'device_id' => $activeDevice?->id,
        'media_slot' => $requestedMediaSlot ?? null,
        'school_id' => $selectedSchoolId ?? null,
    ]));
    $isSiswaUser = Auth::check() && Auth::user()->isSiswa();
    $canControlRelays = Auth::check() && in_array(Auth::user()->role, ['guru', 'admin', 'admin_sekolah', 'super_admin_sekolah', 'superuser'], true);
    $canAccessIrrigation = $canControlRelays;
@endphp

<div
    class="space-y-6"
    x-data="{
        autoRefresh: true,
        lastIso: @js($recentReadings->first()?->recorded_at?->toIso8601String() ?? null),
        lastOnline: @js((bool) ($activeDevice?->is_online ?? false)),
        timerId: null,
        init() {
            this.startPolling();
        },
        destroy() {
            if (this.timerId) clearInterval(this.timerId);
        },
        applyLiveUpdate(data) {
            const scoreEl = document.querySelector('[data-live-health-score]');
            if (scoreEl) {
                scoreEl.textContent = data.health_score !== null && data.health_score !== undefined ? (data.health_score + '%') : '—';
            }
            const healthLabelEl = document.querySelector('[data-live-health-label]');
            if (healthLabelEl && data.health_label) {
                healthLabelEl.textContent = data.health_label;
            }
            const normalEl = document.querySelector('[data-live-normal-count]');
            if (normalEl && data.normal_count !== undefined) {
                normalEl.textContent = data.normal_count;
            }
            const warningEl = document.querySelector('[data-live-warning-count]');
            if (warningEl && data.warning_count !== undefined) {
                warningEl.textContent = data.warning_count;
            }
            const timeEl = document.querySelector('[data-live-recorded-at]');
            if (timeEl && data.recorded_at) {
                timeEl.textContent = data.recorded_at;
            }

            if (data.telemetry) {
                const pillStyles = {
                    critical: 'bg-rose-50 text-rose-700 border-rose-200',
                    warning: 'bg-amber-50 text-amber-800 border-amber-200',
                    optimal: 'bg-emerald-50 text-emerald-800 border-emerald-200'
                };
                const dotColors = {
                    critical: 'bg-rose-600',
                    warning: 'bg-amber-500',
                    optimal: 'bg-emerald-600'
                };

                Object.entries(data.telemetry).forEach(([key, val]) => {
                    const card = document.querySelector(`[data-sensor-card='${key}']`);
                    if (!card) return;

                    const valueEl = card.querySelector('[data-sensor-value]');
                    const unitEl = card.querySelector('[data-sensor-unit]');
                    const pillEl = card.querySelector('[data-sensor-pill]');
                    const pillDotEl = card.querySelector('[data-sensor-pill-dot]');
                    const labelEl = card.querySelector('[data-sensor-label]');
                    const markerEl = card.querySelector('[data-sensor-marker]');

                    const hasVal = val !== null && val !== undefined;
                    const evalInfo = data.evaluations ? data.evaluations[key] : null;
                    const status = (evalInfo && evalInfo.status) ? evalInfo.status : 'optimal';
                    const statusLabel = (evalInfo && evalInfo.label) ? evalInfo.label : 'Optimal';

                    if (valueEl) {
                        valueEl.textContent = hasVal ? Number(val).toFixed(1) : '—';
                        valueEl.classList.toggle('text-slate-900', hasVal);
                        valueEl.classList.toggle('text-slate-300', !hasVal);
                    }
                    if (unitEl) {
                        unitEl.classList.toggle('text-slate-500', hasVal);
                        unitEl.classList.toggle('text-slate-400', !hasVal);
                    }
                    if (pillEl && labelEl && pillDotEl) {
                        pillEl.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full border text-[11px] font-semibold shrink-0 ' + (hasVal ? (pillStyles[status] || pillStyles.optimal) : 'bg-slate-100 text-slate-500 border-slate-200 font-medium');
                        pillDotEl.className = hasVal ? ('w-1.5 h-1.5 rounded-full ' + (dotColors[status] || dotColors.optimal)) : 'hidden';
                        labelEl.textContent = hasVal ? statusLabel : 'Belum ada data';
                    }
                    if (markerEl) {
                        if (hasVal) {
                            const min = parseFloat(card.dataset.scaleMin || '0');
                            const max = parseFloat(card.dataset.scaleMax || '100');
                            const range = max > min ? (max - min) : 1;
                            const clamped = Math.max(min, Math.min(max, Number(val)));
                            const pct = Math.round(((clamped - min) / range) * 100);
                            markerEl.style.left = pct + '%';
                            markerEl.className = 'absolute top-1/2 -translate-y-1/2 -translate-x-1/2 w-2.5 h-2.5 rounded-full border border-white z-10 transition-all duration-300 ' + (dotColors[status] || dotColors.optimal);
                        } else {
                            markerEl.classList.add('hidden');
                        }
                    }
                });
            }

            const tbody = document.querySelector('[data-live-raw-tbody]');
            if (tbody && data.telemetry && data.recorded_at_short && data.recorded_at_short !== '—') {
                const existingFirst = tbody.querySelector('tr[data-recorded-iso]');
                if (!existingFirst || existingFirst.dataset.recordedIso !== data.recorded_at_iso) {
                    const emptyRow = tbody.querySelector('tr[data-empty-row]');
                    if (emptyRow) emptyRow.remove();

                    const t = data.telemetry;
                    const fmt = (v, dec, suffix = '') => (v !== null && v !== undefined) ? (Number(v).toFixed(dec) + suffix) : '—';
                    const prov = data.provenance === 'hardware' ? 'Hardware' : (data.provenance === 'simulation' ? 'Simulasi' : 'Fixture');
                    const provClass = data.provenance === 'hardware' ? 'bg-emerald-100 text-emerald-800' : (data.provenance === 'simulation' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-200 text-slate-700');

                    const tr = document.createElement('tr');
                    tr.dataset.recordedIso = data.recorded_at_iso || '';
                    tr.className = 'hover:bg-slate-50/80 transition-colors';
                    tr.innerHTML = `
                        <td class='py-2.5 px-3 text-slate-600 font-sans'>${data.recorded_at_short}</td>
                        <td class='py-2.5 px-3 font-tabular font-medium ${(t.ph !== null && t.ph < 5.5) ? 'text-rose-600' : 'text-slate-800'}'>${fmt(t.ph, 2)}</td>
                        <td class='py-2.5 px-3 font-tabular ${(t.humidity !== null && t.humidity < 25) ? 'text-rose-600' : 'text-slate-800'}'>${fmt(t.humidity, 1, '%')}</td>
                        <td class='py-2.5 px-3 font-tabular text-slate-800'>${fmt(t.ec, 0)}</td>
                        <td class='py-2.5 px-3 font-tabular text-slate-800'>${fmt(t.nitrogen, 1)}</td>
                        <td class='py-2.5 px-3 font-tabular text-slate-800'>${fmt(t.phosphorus, 1)}</td>
                        <td class='py-2.5 px-3 font-tabular text-slate-800'>${fmt(t.potassium, 1)}</td>
                        <td class='py-2.5 px-3 font-tabular text-slate-800'>${fmt(t.temperature, 1, '°C')}</td>
                        <td class='py-2.5 px-3 font-tabular text-slate-800'>${fmt(t.flow_rate, 1)}</td>
                        <td class='py-2.5 px-3 text-right'><span class='px-2 py-0.5 rounded text-[10px] font-medium font-sans ${provClass}'>${prov}</span></td>
                    `;
                    tbody.prepend(tr);
                    while (tbody.children.length > 8) {
                        tbody.removeChild(tbody.lastElementChild);
                    }
                }
            }

            window.dispatchEvent(new CustomEvent('telemetry-updated', { detail: data }));
        },
        startPolling() {
            if (this.timerId) clearInterval(this.timerId);
            this.timerId = setInterval(() => {
                if (!this.autoRefresh || document.hidden) return;
                fetch(@js($liveQueryUrl), { headers: { 'Accept': 'application/json' } })
                    .then(r => r.ok ? r.json() : null)
                    .then(data => {
                        if (!data || !data.has_device) return;
                        if (data.recorded_at_iso !== this.lastIso || Boolean(data.is_online) !== this.lastOnline) {
                            this.lastIso = data.recorded_at_iso;
                            this.lastOnline = Boolean(data.is_online);
                            this.applyLiveUpdate(data);
                        }
                    })
                    .catch(() => {});
            }, 15000);
        }
    }"
>
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 border-b border-slate-200/80 pb-4">
        <div>
            <x-breadcrumb :items="[
                ['label' => \App\Support\BreadcrumbGroup::for('iot')],
                ['label' => 'Monitoring IoT'],
            ]" />
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight font-sans">
                Monitoring IoT<span class="sr-only"> — Monitoring Telemetri Lahan & Trainer Kit Vokasi</span>
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Pantau kondisi tanah, nutrisi pupuk, dan aliran air pada perangkat kebun secara langsung
            </p>
        </div>

        <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
            <button
                type="button"
                @click="autoRefresh = !autoRefresh"
                :class="autoRefresh ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-white text-slate-600 border-slate-200'"
                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border text-xs font-semibold transition-colors cursor-pointer"
                title="Memperbarui angka sensor secara otomatis setiap 15 detik"
            >
                <span class="w-2 h-2 rounded-full" :class="autoRefresh ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                <span x-text="autoRefresh ? 'Pembaruan Otomatis: Aktif' : 'Pembaruan Otomatis: Jeda'">Pembaruan Otomatis: Aktif</span>
            </button>
        </div>
    </div>

    {{-- Spanduk Mode Simulasi Global --}}
    @if(!empty($isSimulationMode))
        <div class="rounded-xl bg-indigo-50 border border-indigo-200 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start gap-2.5 text-xs text-indigo-950">
                <span class="w-2 h-2 rounded-full bg-indigo-600 mt-1.5 shrink-0"></span>
                <div>
                    <div class="font-bold text-indigo-900">Mode Simulasi Aktif — Data &amp; Kontrol Uji Coba</div>
                    <p class="text-indigo-800/90 mt-0.5 leading-relaxed">
                        Angka sensor diperbarui otomatis dan tombol pompa di bawah bekerja dalam mode simulasi. Tidak ada alat fisik yang digerakkan, dan data simulasi akan dibersihkan otomatis saat mode ini dimatikan.
                    </p>
                </div>
            </div>
            @if(Auth::check() && Auth::user()->isSuperuser())
                <a
                    href="{{ route('settings.index') }}"
                    class="inline-flex items-center justify-center px-3 py-1.5 rounded-lg bg-white border border-indigo-200 hover:bg-indigo-100/60 text-xs font-semibold text-indigo-800 shrink-0 transition-colors"
                >
                    Atur di Pengaturan
                </a>
            @endif
        </div>
    @endif

    @if(!empty($isGuruBlockedBySchedule))
        <section class="rounded-2xl bg-white border border-slate-200/90 p-6 sm:p-8 shadow-2xs" aria-labelledby="guru-no-active-schedule-heading">
            <div class="max-w-xl space-y-4">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-xs font-semibold text-amber-800">
                    <i data-lucide="calendar-clock" class="w-3.5 h-3.5 text-amber-600"></i>
                    <span>Pemantauan Berbasis Jadwal</span>
                </div>

                <div class="space-y-1.5">
                    <h2 id="guru-no-active-schedule-heading" class="text-lg sm:text-xl font-bold tracking-tight text-slate-900">
                        {{ !empty($guruBlockedDeviceCode) ? 'Jadwal Praktikum Sudah Habis' : 'Tidak Ada Sesi Praktikum Aktif Saat Ini' }}
                    </h2>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        @if(!empty($guruBlockedDeviceCode))
                            Jadwal praktikum kelas bimbingan Anda untuk unit <span class="font-mono font-semibold text-slate-800">{{ $guruBlockedDeviceCode }}</span> sudah habis atau belum dimulai. Pemantauan alat hanya tersedia selama sesi praktikum berlangsung.
                        @else
                            Pemantauan Trainer Kit untuk Guru Pembimbing hanya aktif selama jam jadwal praktikum kelas bimbingan Anda sedang berlangsung. Saat ini jadwal sudah habis atau belum ada sesi aktif.
                        @endif
                    </p>
                </div>

                <div class="pt-1 flex flex-wrap items-center gap-3">
                    <a
                        href="{{ route('schedules.index') }}"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#0c3c26] hover:bg-[#092e1d] text-white text-xs font-semibold transition-colors"
                    >
                        <i data-lucide="calendar" class="w-4 h-4"></i>
                        <span>Buka Jadwal Praktikum</span>
                    </a>
                </div>
            </div>
        </section>
    @elseif(!empty($isSiswaBlockedBySchedule))
        <section class="rounded-2xl bg-white border border-slate-200/90 p-6 sm:p-8 shadow-2xs" aria-labelledby="siswa-no-active-schedule-heading">
            <div class="max-w-xl space-y-4">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-xs font-semibold text-amber-800">
                    <i data-lucide="calendar-clock" class="w-3.5 h-3.5 text-amber-600"></i>
                    <span>Pemantauan Berbasis Jadwal</span>
                </div>

                <div class="space-y-1.5">
                    <h2 id="siswa-no-active-schedule-heading" class="text-lg sm:text-xl font-bold tracking-tight text-slate-900">
                        {{ !empty($siswaBlockedDeviceCode) ? 'Jadwal Praktikum Tidak Aktif' : 'Belum Ada Jadwal Praktikum Aktif Saat Ini' }}
                    </h2>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        @if(!empty($siswaBlockedDeviceCode))
                            Unit <span class="font-mono font-semibold text-slate-800">{{ $siswaBlockedDeviceCode }}</span> tidak sedang dijadwalkan untuk kelas atau kelompok Anda saat ini.
                        @else
                            Pemantauan sensor Trainer Kit hanya muncul selama jam jadwal praktikum untuk kelas atau kelompok Anda sedang berlangsung.
                        @endif
                    </p>
                </div>

                <div class="pt-1 flex flex-wrap items-center gap-3">
                    <a
                        href="{{ route('modules.index') }}"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#0c3c26] hover:bg-[#092e1d] text-white text-xs font-semibold transition-colors"
                    >
                        <i data-lucide="book-open" class="w-4 h-4"></i>
                        <span>Buka Kegiatan Praktikum</span>
                    </a>
                </div>
            </div>
        </section>
    @else
    {{-- ZONA 1: FOCAL HERO SPLIT (5 COLS KESEHATAN + 7 COLS KONFIGURASI STASIUN) --}}
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5" aria-label="Ringkasan Kesehatan Lahan dan Stasiun Aktif">
        {{-- Kiri (5 cols): Ringkasan Kondisi Lahan --}}
        <div class="lg:col-span-5 rounded-xl bg-[#0c3c26] text-white p-5 flex flex-col justify-between gap-4 border border-[#0c3c26]">
            <div class="flex items-start justify-between gap-3">
                <div class="space-y-1.5">
                    <div class="text-xs font-medium text-emerald-200/90">Kondisi Umum Media Tanam</div>
                    <div class="flex items-baseline gap-2.5 flex-wrap">
                        <span data-live-health-score class="font-tabular text-4xl font-bold tracking-tight text-white">
                            {{ $healthScore !== null ? $healthScore.'%' : '—' }}
                        </span>
                        <span data-live-health-label class="text-xs font-semibold px-2.5 py-0.5 rounded-md bg-white/10 text-emerald-100 border border-white/15">
                            @if($healthScore !== null)
                                {{ !empty($isSimulatedLive) ? 'Simulasi · ' : '' }}{{ $healthScore >= 80 ? 'Kondisi Baik' : 'Perlu Penyesuaian' }}
                            @else
                                Menunggu Telemetri Alat
                            @endif
                        </span>
                    </div>
                </div>

                @if($telemetry['provenance'])
                    <span class="px-2.5 py-0.5 rounded text-[11px] font-semibold shrink-0 {{ $telemetry['provenance'] === 'hardware' ? 'bg-emerald-400/20 text-emerald-200 border border-emerald-300/30' : 'bg-indigo-400/20 text-indigo-100 border border-indigo-300/30' }}">
                        {{ $telemetry['provenance_label'] ?? $telemetry['provenance'] }}
                    </span>
                @endif
            </div>

            <div class="pt-3 border-t border-white/15 flex flex-wrap items-center justify-between gap-2 text-xs text-emerald-100/85">
                @if($hasTelemetry)
                    <div class="flex items-center gap-3 font-tabular">
                        <span>Parameter Optimal: <strong data-live-normal-count class="text-white">{{ $normalParamsCount }}</strong></span>
                        <span>Perlu Perhatian: <strong data-live-warning-count class="{{ $warningParamsCount > 0 ? 'text-amber-300' : 'text-white' }}">{{ $warningParamsCount }}</strong></span>
                    </div>
                @else
                    <span>Belum ada pembacaan sensor tersimpan.</span>
                @endif
                <span data-live-recorded-at class="text-[11px] text-emerald-200/80 font-tabular">{{ $telemetry['recorded_at'] }}</span>
            </div>
        </div>

        {{-- Kanan (7 cols): Pemilih Perangkat, Status Koneksi & Info Ringkas --}}
        <div class="lg:col-span-7 rounded-xl bg-white border border-slate-200 p-5 flex flex-col justify-between gap-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <form method="GET" action="{{ url('/iot-monitoring') }}" class="flex items-center gap-2 flex-1 min-w-0">
                    <label for="device-selector" class="text-xs font-semibold text-slate-700 whitespace-nowrap">Perangkat:</label>
                    <select
                        id="device-selector"
                        name="device_id"
                        onchange="this.form.requestSubmit()"
                        class="w-full sm:max-w-sm px-3 py-2 rounded-lg text-xs font-medium bg-slate-50 text-slate-800 border border-slate-200 focus:bg-white focus:ring-2 focus:ring-[#0c3c26]/20 focus:border-[#0c3c26] cursor-pointer"
                        @if($devices->isEmpty()) disabled aria-describedby="device-selector-empty" @endif
                    >
                        @forelse($devices as $dev)
                            @php
                                $devActiveSchedule = ($activeSchedulesByDeviceId ?? collect())->get($dev->id);
                                $devSessionSuffix = $devActiveSchedule
                                    ? ' · Sesi Aktif ('.($devActiveSchedule->classroom?->name ?? $devActiveSchedule->title).')'
                                    : '';
                            @endphp
                            <option value="{{ $dev->id }}" {{ ($activeDevice->id ?? null) == $dev->id ? 'selected' : '' }}>
                                {{ $dev->code }} — {{ $dev->bench_location ?? $dev->name }}{{ $devSessionSuffix }}
                            </option>
                        @empty
                            <option value="">Tidak ada Trainer Kit terdaftar</option>
                        @endforelse
                    </select>
                    @if($devices->isEmpty())
                        <span id="device-selector-empty" class="sr-only">Tidak ada Trainer Kit untuk dimonitor.</span>
                    @endif
                </form>

                @if(!empty($activeDeviceSchedule))
                    <div class="flex items-center gap-2 flex-wrap shrink-0">
                        <span class="px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-semibold">
                            Praktikum: {{ $activeDeviceSchedule->title }}
                        </span>
                        @if($activeDeviceSchedule->modulePracticum)
                            <a href="{{ route('modules.show', $activeDeviceSchedule->modulePracticum->id) }}" class="text-[11px] font-semibold text-emerald-700 hover:underline">
                                Modul #{{ $activeDeviceSchedule->modulePracticum->meeting_number }} &rarr;
                            </a>
                        @endif
                    </div>
                @elseif(Auth::check() && Auth::user()->isSiswa() && !empty($studentRecommendedSchedule) && ($activeDevice?->id === $studentRecommendedSchedule->device_id))
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-700 border border-slate-200 text-[11px] font-semibold">
                            Jadwal Anda: {{ $studentRecommendedSchedule->title }}
                        </span>
                    </div>
                @endif
            </div>

            {{-- Status Koneksi Sederhana + Detail Teknis Tersembunyi --}}
            <div class="pt-3 border-t border-slate-100 flex flex-col gap-2.5 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="inline-flex items-center gap-2 font-medium">
                        @if(! $activeDevice)
                            <span class="w-2 h-2 rounded-full bg-slate-300 shrink-0"></span>
                            <span class="text-slate-500">Tidak ada Trainer Kit terdaftar</span>
                        @elseif(!empty($isSimulationMode))
                            <span class="w-2 h-2 rounded-full bg-indigo-500 shrink-0"></span>
                            <span class="text-indigo-800 font-semibold">Mode Simulasi Aktif</span>
                            <span class="text-slate-300">·</span>
                            <span class="text-indigo-700">Data sensor disimulasikan otomatis</span>
                        @elseif($activeDevice->is_online)
                            <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                            <span class="text-emerald-700 font-semibold">Alat Terhubung</span>
                            <span class="text-slate-300">·</span>
                            @if($telemetry['provenance'] === 'simulation' || $telemetry['provenance'] === 'fixture')
                                <span class="text-indigo-700">Data {{ $telemetry['provenance_label'] ?? 'Simulasi' }}</span>
                            @elseif($telemetry['is_live'])
                                <span class="text-emerald-700">Streaming Modbus Aktif</span>
                            @elseif($telemetry['has_telemetry'])
                                <span class="text-slate-600">Menunggu pembaruan data terbaru</span>
                            @else
                                <span class="text-slate-500">Belum Ada Pembacaan Sensor</span>
                            @endif
                        @else
                            <span class="w-2 h-2 rounded-full bg-slate-400 shrink-0"></span>
                            <span class="text-slate-700 font-semibold">Alat Tidak Terhubung</span>
                            <span class="text-slate-300">·</span>
                            @if($telemetry['has_telemetry'])
                                <span class="text-amber-700">Menampilkan data terakhir yang tersimpan</span>
                                <span class="sr-only">Telemetri Terakhir (Stale / Offline)</span>
                            @else
                                <span class="text-slate-500">Belum Ada Transmisi Data</span>
                            @endif
                        @endif
                    </div>
                </div>

                @if($activeDevice)
                    <details class="group text-[11px] text-slate-500">
                        <summary class="inline-flex items-center gap-1 font-medium text-slate-500 hover:text-slate-800 cursor-pointer select-none list-none">
                            <span>Detail Teknis Perangkat</span>
                            <span class="text-slate-400 group-open:hidden">▾</span>
                            <span class="text-slate-400 hidden group-open:inline">▴</span>
                        </summary>
                        <div class="mt-2 pt-2 border-t border-slate-100 grid grid-cols-2 sm:grid-cols-4 gap-3 font-mono text-[11px]">
                            <div>
                                <div class="font-sans text-slate-400">Protokol</div>
                                <div class="text-slate-700 font-semibold">{{ $activeDevice->protocol ?? '—' }}</div>
                            </div>
                            <div>
                                <div class="font-sans text-slate-400">Baudrate</div>
                                <div class="text-slate-700 font-semibold">{{ $activeDevice?->baudrate ? ($activeDevice->baudrate.' bps') : '—' }}</div>
                            </div>
                            <div>
                                <div class="font-sans text-slate-400">Firmware</div>
                                <div class="text-slate-700 font-semibold">{{ $activeDevice->firmware_version ?? '—' }}</div>
                            </div>
                            <div>
                                <div class="font-sans text-slate-400">IP Gateway</div>
                                <div class="text-slate-700 font-semibold">
                                    @if(Auth::check() && in_array(Auth::user()->role, ['superuser', 'admin', 'admin_sekolah', 'super_admin_sekolah', 'guru'], true))
                                        {{ $activeDevice->ip_address ?? '—' }}
                                    @else
                                        Terbatas
                                    @endif
                                </div>
                            </div>
                        </div>
                    </details>
                @endif
            </div>
        </div>
    </section>

    {{-- Konteks Plot Media Tanam & Evaluasi Komoditas Aktif --}}
    <x-agronomy-plot-context
        :media="$activeMedia ?? null"
        :evaluations="$mediaEvaluations ?? []"
        :device="$activeDevice ?? null"
        :totalPlots="$deviceMediasCount ?? 0"
        context="monitoring"
        :schoolId="$selectedSchoolId ?? null"
        :resolutionMode="$mediaResolutionMode ?? null"
        :selectedSlot="$selectedMediaSlot ?? null"
        :slotContexts="$mediaSlotContexts ?? []"
        :thresholdSource="$thresholdSource ?? null"
        :thresholds="$thresholds ?? null"
    />

    {{-- Kejujuran Slot Media: Info bila laci yang dipilih belum punya telemetri khusus --}}
    @if(!empty($requestedMediaSlot) && empty($slotHasTaggedReadings) && $hasTelemetry)
        <div class="px-4 py-2.5 rounded-xl bg-amber-50/70 border border-amber-200/80 text-xs text-amber-900 flex items-center gap-2">
            <i data-lucide="info" class="w-4 h-4 text-amber-700 shrink-0"></i>
            <span>
                <strong>Laci Media {{ $requestedMediaSlot }}</strong> belum memiliki pembacaan sensor bertag khusus laci ini; angka di bawah menampilkan pembacaan umum terakhir dari perangkat.
            </span>
        </div>
    @endif

    {{-- ZONA 2: PARAMETER SENSOR (TERKELOMPOK SECARA AKURAT) --}}
    <div class="space-y-5">
        {{-- Grup 1: Kondisi Media Tanah (4 Kolom) --}}
        <div class="space-y-2.5">
            <h2 class="text-xs font-semibold text-slate-700">Kondisi tanah &amp; kelembapan (4 parameter utama)</h2>
            <div class="grid {{ $isSiswaUser ? 'grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-4' : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4' }}">
                <x-sensor-card
                    paramKey="ph"
                    :compactMobile="$isSiswaUser"
                    parameter="{{ $thresholds['ph']['parameter'] }}"
                    :value="$telemetry['ph']"
                    unit="{{ $thresholds['ph']['unit'] }}"
                    :scaleMin="$thresholds['ph']['scale_min']"
                    :scaleMax="$thresholds['ph']['scale_max']"
                    :idealMin="$thresholds['ph']['ideal_min']"
                    :idealMax="$thresholds['ph']['ideal_max']"
                    :status="$evaluations['ph']['status']"
                    :statusLabel="$evaluations['ph']['label']"
                    icon="ph"
                    sublabel="{{ $thresholds['ph']['sublabel'] }}"
                    definition="{{ $thresholds['ph']['definition'] }}"
                    importance="{{ $thresholds['ph']['importance'] }}"
                    riskNote="{{ $thresholds['ph']['riskNote'] }}"
                />

                <x-sensor-card
                    paramKey="humidity"
                    :compactMobile="$isSiswaUser"
                    parameter="{{ $thresholds['moisture']['parameter'] }}"
                    :value="$telemetry['humidity']"
                    unit="{{ $thresholds['moisture']['unit'] }}"
                    :scaleMin="$thresholds['moisture']['scale_min']"
                    :scaleMax="$thresholds['moisture']['scale_max']"
                    :idealMin="$thresholds['moisture']['ideal_min']"
                    :idealMax="$thresholds['moisture']['ideal_max']"
                    :status="$evaluations['moisture']['status']"
                    :statusLabel="$evaluations['moisture']['label']"
                    icon="droplets"
                    sublabel="{{ $thresholds['moisture']['sublabel'] }}"
                    definition="{{ $thresholds['moisture']['definition'] }}"
                    importance="{{ $thresholds['moisture']['importance'] }}"
                    riskNote="{{ $thresholds['moisture']['riskNote'] }}"
                />

                <x-sensor-card
                    paramKey="ec"
                    :compactMobile="$isSiswaUser"
                    parameter="{{ $thresholds['ec']['parameter'] }}"
                    :value="$telemetry['ec']"
                    unit="{{ $thresholds['ec']['unit'] }}"
                    :scaleMin="$thresholds['ec']['scale_min']"
                    :scaleMax="$thresholds['ec']['scale_max']"
                    :idealMin="$thresholds['ec']['ideal_min']"
                    :idealMax="$thresholds['ec']['ideal_max']"
                    :status="$evaluations['ec']['status']"
                    :statusLabel="$evaluations['ec']['label']"
                    icon="gauge"
                    sublabel="{{ $thresholds['ec']['sublabel'] }}"
                    definition="{{ $thresholds['ec']['definition'] }}"
                    importance="{{ $thresholds['ec']['importance'] }}"
                    riskNote="{{ $thresholds['ec']['riskNote'] }}"
                />

                <x-sensor-card
                    paramKey="temperature"
                    :compactMobile="$isSiswaUser"
                    parameter="{{ $thresholds['temperature']['parameter'] }}"
                    :value="$telemetry['temperature']"
                    unit="{{ $thresholds['temperature']['unit'] }}"
                    :scaleMin="$thresholds['temperature']['scale_min']"
                    :scaleMax="$thresholds['temperature']['scale_max']"
                    :idealMin="$thresholds['temperature']['ideal_min']"
                    :idealMax="$thresholds['temperature']['ideal_max']"
                    :status="$evaluations['temperature']['status']"
                    :statusLabel="$evaluations['temperature']['label']"
                    icon="thermometer"
                    sublabel="{{ $thresholds['temperature']['sublabel'] }}"
                    definition="{{ $thresholds['temperature']['definition'] }}"
                    importance="{{ $thresholds['temperature']['importance'] }}"
                    riskNote="{{ $thresholds['temperature']['riskNote'] }}"
                />
            </div>
        </div>

        {{-- Grup 2 (3 Kolom Hara Makro N-P-K) + Grup 3 (1 Kolom Aliran Irigasi) --}}
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-4">
            <div class="{{ $isSiswaUser ? 'lg:col-span-4' : 'lg:col-span-3' }} space-y-2.5">
                <h2 class="text-xs font-semibold text-slate-700">Kandungan nutrisi pupuk (N-P-K)</h2>
                <div class="grid {{ $isSiswaUser ? 'grid-cols-3 gap-2 sm:gap-4' : 'grid-cols-1 sm:grid-cols-3 gap-4' }}">
                    <x-sensor-card
                        paramKey="nitrogen"
                        :compactMobile="$isSiswaUser"
                        parameter="{{ $thresholds['nitrogen']['parameter'] }}"
                        :value="$telemetry['nitrogen']"
                        unit="{{ $thresholds['nitrogen']['unit'] }}"
                        :scaleMin="$thresholds['nitrogen']['scale_min']"
                        :scaleMax="$thresholds['nitrogen']['scale_max']"
                        :idealMin="$thresholds['nitrogen']['ideal_min']"
                        :idealMax="$thresholds['nitrogen']['ideal_max']"
                        :status="$evaluations['nitrogen']['status']"
                        :statusLabel="$evaluations['nitrogen']['label']"
                        letter="N"
                        sublabel="{{ $thresholds['nitrogen']['sublabel'] }}"
                        definition="{{ $thresholds['nitrogen']['definition'] }}"
                        importance="{{ $thresholds['nitrogen']['importance'] }}"
                        riskNote="{{ $thresholds['nitrogen']['riskNote'] }}"
                    />

                    <x-sensor-card
                        paramKey="phosphorus"
                        :compactMobile="$isSiswaUser"
                        parameter="{{ $thresholds['phosphorus']['parameter'] }}"
                        :value="$telemetry['phosphorus']"
                        unit="{{ $thresholds['phosphorus']['unit'] }}"
                        :scaleMin="$thresholds['phosphorus']['scale_min']"
                        :scaleMax="$thresholds['phosphorus']['scale_max']"
                        :idealMin="$thresholds['phosphorus']['ideal_min']"
                        :idealMax="$thresholds['phosphorus']['ideal_max']"
                        :status="$evaluations['phosphorus']['status']"
                        :statusLabel="$evaluations['phosphorus']['label']"
                        letter="P"
                        sublabel="{{ $thresholds['phosphorus']['sublabel'] }}"
                        definition="{{ $thresholds['phosphorus']['definition'] }}"
                        importance="{{ $thresholds['phosphorus']['importance'] }}"
                        riskNote="{{ $thresholds['phosphorus']['riskNote'] }}"
                    />

                    <x-sensor-card
                        paramKey="potassium"
                        :compactMobile="$isSiswaUser"
                        parameter="{{ $thresholds['potassium']['parameter'] }}"
                        :value="$telemetry['potassium']"
                        unit="{{ $thresholds['potassium']['unit'] }}"
                        :scaleMin="$thresholds['potassium']['scale_min']"
                        :scaleMax="$thresholds['potassium']['scale_max']"
                        :idealMin="$thresholds['potassium']['ideal_min']"
                        :idealMax="$thresholds['potassium']['ideal_max']"
                        :status="$evaluations['potassium']['status']"
                        :statusLabel="$evaluations['potassium']['label']"
                        letter="K"
                        sublabel="{{ $thresholds['potassium']['sublabel'] }}"
                        definition="{{ $thresholds['potassium']['definition'] }}"
                        importance="{{ $thresholds['potassium']['importance'] }}"
                        riskNote="{{ $thresholds['potassium']['riskNote'] }}"
                    />
                </div>
            </div>

            @if(! $isSiswaUser)
                <div class="space-y-2.5">
                    <h2 class="text-xs font-semibold text-slate-700">Aliran air &amp; pupuk cair</h2>
                @php
                    $flowVal = $telemetry['flow_rate'];
                    $flowStatus = match (true) {
                        $flowVal === null => 'optimal',
                        $flowVal <= 0 => 'warning',
                        $flowVal < 1.0 => 'warning',
                        $flowVal > 15.0 => 'warning',
                        default => 'optimal',
                    };
                    $flowLabel = match (true) {
                        $flowVal === null => 'Menunggu Sensor',
                        $flowVal <= 0 => 'Siaga / Nol',
                        $flowVal < 1.0 => 'Aliran Lemah',
                        $flowVal > 15.0 => 'Aliran Deras',
                        default => 'Mengalir Normal',
                    };
                @endphp
                <x-sensor-card
                    paramKey="flow_rate"
                    parameter="Debit Aliran"
                    :value="$flowVal"
                    unit="L/min"
                    :scaleMin="0"
                    :scaleMax="30"
                    :idealMin="1.0"
                    :idealMax="15.0"
                    :status="$flowStatus"
                    :statusLabel="$flowLabel"
                    icon="gauge"
                    sublabel="Debit Irigasi & Fertigasi"
                    definition="Laju volume fluida fertigasi atau irigasi yang mengalir melalui pipa per satuan waktu (L/min)."
                    importance="Memastikan dosis aplikasi air dan pupuk cair terdistribusi merata ke seluruh nozzle perakaran."
                    riskNote="Aliran nol saat pompa aktif mengindikasikan sumbatan pipa; debit terlalu deras berisiko merusak nozzle tetes."
                />
                </div>
            @endif
        </div>
    </div>

    {{-- Anomaly Alerts Banner jika ada --}}
    <x-anomaly-alerts :alerts="$alerts" />

    {{-- ZONA 3: GRAFIK / TABEL RAW DATA (8 COLS) + PANEL AKTUATOR PERSISTEN (4 COLS) --}}
    <div x-data="{ activeSection: 'chart' }" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <div class="{{ $isSiswaUser ? 'lg:col-span-12' : 'lg:col-span-8' }} space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-200/90 pb-3">
                <div class="inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200 text-xs font-semibold">
                    <button
                        type="button"
                        @click="activeSection = 'chart'"
                        :class="activeSection === 'chart' ? 'bg-white text-slate-900 shadow-2xs font-bold' : 'text-slate-600 hover:text-slate-900'"
                        class="px-3.5 py-1.5 rounded-lg flex items-center gap-1.5 transition-all cursor-pointer"
                    >
                        <i data-lucide="line-chart" class="w-3.5 h-3.5 text-emerald-600"></i>
                        <span>Grafik Tren Sensor</span>
                    </button>
                    <button
                        type="button"
                        @click="activeSection = 'table'"
                        :class="activeSection === 'table' ? 'bg-white text-slate-900 shadow-2xs font-bold' : 'text-slate-600 hover:text-slate-900'"
                        class="px-3.5 py-1.5 rounded-lg flex items-center gap-1.5 transition-all cursor-pointer"
                    >
                        <i data-lucide="table" class="w-3.5 h-3.5 text-indigo-600"></i>
                        <span>Tabel Raw Data (Riwayat)</span>
                    </button>
                </div>

                <a
                    href="{{ url('/telemetry/history') }}"
                    class="text-xs font-semibold text-emerald-700 hover:text-emerald-800 inline-flex items-center gap-1 transition-colors"
                >
                    <span>Arsip Riwayat Telemetri Lengkap</span>
                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>

            <div x-show="activeSection === 'chart'">
                <x-telemetry-chart :initialData="$chartData ?? []" :thresholds="$thresholds" :autoCycle="false" :autoCycleSeconds="25" />
            </div>

            <div x-show="activeSection === 'table'" x-cloak class="p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-semibold text-slate-900">Riwayat pembacaan terakhir</h3>
                    <a
                        href="{{ url('/telemetry/history') }}"
                        class="text-xs font-medium text-emerald-700 hover:text-emerald-800 flex items-center gap-1 transition-colors"
                    >
                        <span>Lihat semua log</span>
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 text-slate-600 text-xs font-medium bg-slate-50/70">
                                <th class="py-2.5 px-3">Waktu rekam</th>
                                <th class="py-2.5 px-3">pH</th>
                                <th class="py-2.5 px-3">Kelembapan Tanah (%)</th>
                                <th class="py-2.5 px-3">EC (µS/cm)</th>
                                <th class="py-2.5 px-3">N (mg/kg)</th>
                                <th class="py-2.5 px-3">P (mg/kg)</th>
                                <th class="py-2.5 px-3">K (mg/kg)</th>
                                <th class="py-2.5 px-3">Suhu (°C)</th>
                                <th class="py-2.5 px-3">Debit (L/min)</th>
                                <th class="py-2.5 px-3 text-right">Asal Data</th>
                            </tr>
                        </thead>
                        <tbody data-live-raw-tbody class="divide-y divide-slate-100 text-xs">
                            @forelse($recentReadings as $reading)
                                <tr data-recorded-iso="{{ $reading->recorded_at?->toIso8601String() }}" class="hover:bg-slate-50/80 transition-colors">
                                    <td class="py-2.5 px-3 text-slate-600 font-sans">
                                        {{ $reading->recorded_at ? $reading->recorded_at->format('d/m H:i:s') : '—' }}
                                    </td>
                                    <td class="py-2.5 px-3 font-tabular font-medium {{ $reading->ph !== null && $reading->ph < 5.5 ? 'text-rose-600' : 'text-slate-800' }}">
                                        {{ $reading->ph !== null ? number_format((float)$reading->ph, 2) : '—' }}
                                    </td>
                                    <td class="py-2.5 px-3 font-tabular {{ $reading->humidity !== null && $reading->humidity < 25 ? 'text-rose-600' : 'text-slate-800' }}">
                                        {{ $reading->humidity !== null ? number_format((float)$reading->humidity, 1) . '%' : '—' }}
                                    </td>
                                    <td class="py-2.5 px-3 font-tabular text-slate-800">
                                        {{ $reading->ec !== null ? number_format((float)$reading->ec, 0) : '—' }}
                                    </td>
                                    <td class="py-2.5 px-3 font-tabular text-slate-800">
                                        {{ $reading->nitrogen !== null ? number_format((float)$reading->nitrogen, 1) : '—' }}
                                    </td>
                                    <td class="py-2.5 px-3 font-tabular text-slate-800">
                                        {{ $reading->phosphorus !== null ? number_format((float)$reading->phosphorus, 1) : '—' }}
                                    </td>
                                    <td class="py-2.5 px-3 font-tabular text-slate-800">
                                        {{ $reading->potassium !== null ? number_format((float)$reading->potassium, 1) : '—' }}
                                    </td>
                                    <td class="py-2.5 px-3 font-tabular text-slate-800">
                                        {{ $reading->temperature !== null ? number_format((float)$reading->temperature, 1) . '°C' : '—' }}
                                    </td>
                                    <td class="py-2.5 px-3 font-tabular text-slate-800">
                                        {{ $reading->flow_rate !== null ? number_format((float)$reading->flow_rate, 1) : '—' }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-medium font-sans {{ $reading->provenance === 'hardware' ? 'bg-emerald-100 text-emerald-800' : ($reading->provenance === 'simulation' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-200 text-slate-700') }}">
                                            {{ $reading->provenance === 'hardware' ? 'Hardware' : ($reading->provenance === 'simulation' ? 'Simulasi' : 'Fixture') }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr data-empty-row="true">
                                    <td colspan="10" class="py-4 text-center text-slate-400 font-sans">
                                        Belum ada data telemetri tercatat untuk trainer kit ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if(! $isSiswaUser)
            {{-- Kanan (4 cols): Aktuator Trainer Kit 4-Kanal (Persisten di tab Grafik maupun Tabel) --}}
            <div id="actuator-panel" class="lg:col-span-4 scroll-mt-20">
                <x-relay-controls
                    :deviceId="$activeDevice?->id"
                    :relays="$relaysState ?? []"
                    :canControl="$canControlRelays && $activeDevice !== null"
                    :isOnline="$activeDevice?->is_online ?? false"
                    :simulationMode="$isSimulationMode ?? false"
                    :irrigationUrl="$canAccessIrrigation ? route('irrigation.index') : null"
                />
            </div>
        @endif
    </div>

    @if(! $isSiswaUser)
        {{-- Akses Cepat Kontrol Pompa & Aktuator di Layar Kecil (Mobile / Tablet) --}}
        <button
            type="button"
            onclick="document.getElementById('actuator-panel')?.scrollIntoView({ behavior: 'smooth', block: 'start' })"
            class="lg:hidden fixed bottom-5 right-4 z-40 inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-[#0c3c26] hover:bg-[#092e1d] text-white text-xs font-semibold shadow-lg border border-emerald-700/40 cursor-pointer"
            aria-label="Lompat ke panel Kontrol Pompa dan Aktuator"
        >
            <i data-lucide="power" class="w-4 h-4 text-emerald-300"></i>
            <span>Kontrol Pompa</span>
        </button>
    @endif
    @endif
</div>
@endsection
