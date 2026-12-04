<!DOCTYPE html>
<html lang="id" class="h-full antialiased bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Layar Sensor {{ $device->code }} — Bitanic Kiosk</title>
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 font-sans selection:bg-emerald-100 selection:text-emerald-900">
    <div
        class="max-w-[1600px] mx-auto px-4 sm:px-6 py-4 sm:py-5 space-y-4"
        x-data="kioskDisplay({
            telemetryUrl: @js(route('display.kiosk.telemetry', ['device' => $device->code, 'token' => $kioskToken])),
            baseIntervalMs: @js($intervalSeconds * 1000),
            initialPayload: @js($initialPayload),
            initialReadings: @js($initialReadings),
        })"
        x-init="init()"
    >
        <!-- Top Kiosk Header -->
        <header class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs px-5 py-3.5 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ asset('logo.png') }}" alt="Bitanic" class="w-9 h-9 rounded-xl object-contain bg-emerald-950 p-1.5 shrink-0">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2.5 py-0.5 rounded-lg bg-[#0c3c26] text-white font-mono text-xs font-bold tracking-wide">
                            {{ $device->code }}
                        </span>
                        <h1 class="text-base sm:text-lg font-bold text-slate-900 truncate">
                            {{ $device->name }}
                        </h1>
                        <span
                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border"
                            :class="isOnline
                                ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                                : 'bg-slate-100 text-slate-600 border-slate-200'"
                        >
                            <span class="w-2 h-2 rounded-full" :class="isOnline ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'"></span>
                            <span x-text="isOnline ? 'Perangkat Online' : 'Perangkat Offline'"></span>
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5 truncate">
                        {{ $device->school?->name ?? 'Laboratorium ATPH 4.0' }}
                        <template x-if="lastSeenHuman">
                            <span> · Transmisi terakhir: <strong class="text-slate-700" x-text="lastSeenHuman"></strong></span>
                        </template>
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 text-xs">
                <template x-if="evaluation">
                    <div
                        class="px-3 py-1.5 rounded-xl border font-semibold flex items-center gap-1.5"
                        :class="evaluation.status === 'optimal'
                            ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
                            : (evaluation.status === 'warning'
                                ? 'bg-amber-50 border-amber-200 text-amber-900'
                                : 'bg-rose-50 border-rose-200 text-rose-900')"
                    >
                        <span x-text="evaluation.target_name + ':'"></span>
                        <span x-text="evaluation.label"></span>
                    </div>
                </template>

                <div class="px-3 py-1.5 rounded-xl bg-slate-100 border border-slate-200 text-slate-700 font-tabular flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full" :class="networkError ? 'bg-amber-500' : 'bg-emerald-500'"></span>
                    <span x-text="networkError ? 'Menyambung ulang...' : ('Update ' + Math.round(baseIntervalMs / 1000) + 'd')"></span>
                    <span class="text-slate-300">|</span>
                    <span class="font-bold text-slate-900" x-text="clockTime"></span>
                </div>
            </div>
        </header>

        <!-- Active Drawers / Slots Strip -->
        <section class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <template x-for="slot in slots" :key="slot.slot">
                <div
                    class="rounded-2xl border p-3.5 transition-colors flex items-center justify-between gap-3"
                    :class="slot.is_sensor_probed
                        ? 'bg-emerald-50/70 border-emerald-300 shadow-2xs'
                        : 'bg-white border-slate-200/90'"
                >
                    <div class="min-w-0 space-y-0.5">
                        <div class="flex items-center gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 font-mono" x-text="'Media ' + slot.slot"></span>
                            <template x-if="slot.is_sensor_probed">
                                <span class="px-2 py-0.5 rounded-md bg-emerald-700 text-white text-[10px] font-bold">
                                    Probe Sensor Aktif
                                </span>
                            </template>
                        </div>
                        <div class="text-sm font-bold text-slate-900 truncate" x-text="slot.occupied ? (slot.primary_plant || slot.media_name) : 'Laci Kosong'"></div>
                        <div class="text-[11px] text-slate-500 truncate" x-text="slot.occupied ? ((slot.soil_name || 'Substrat Umum') + (slot.media_name ? ' · ' + slot.media_name : '')) : 'Belum ada media tanam terpasang'"></div>
                    </div>
                </div>
            </template>
        </section>

        <!-- 7-in-1 Live Sensor Metrics Grid -->
        <section class="grid grid-cols-2 sm:grid-cols-4 xl:grid-cols-7 gap-3">
            <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs p-4 space-y-1">
                <div class="text-[11px] font-semibold text-slate-500">Keasaman (pH)</div>
                <div class="text-2xl sm:text-3xl font-bold text-slate-900 font-tabular" x-text="fmt(latest?.ph, 2)">—</div>
                <div class="text-[10px] text-slate-400">Skala 0 – 14</div>
            </div>

            <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs p-4 space-y-1">
                <div class="text-[11px] font-semibold text-slate-500">Kelembapan</div>
                <div class="text-2xl sm:text-3xl font-bold text-sky-700 font-tabular" x-text="fmt(latest?.moisture, 1, '%')">—</div>
                <div class="text-[10px] text-slate-400">Kadar Air Tanah</div>
            </div>

            <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs p-4 space-y-1">
                <div class="text-[11px] font-semibold text-slate-500">Nutrisi / EC</div>
                <div class="text-2xl sm:text-3xl font-bold text-emerald-700 font-tabular" x-text="fmt(latest?.ec, 0)">—</div>
                <div class="text-[10px] text-slate-400">µS/cm</div>
            </div>

            <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs p-4 space-y-1">
                <div class="text-[11px] font-semibold text-slate-500">Suhu Tanah</div>
                <div class="text-2xl sm:text-3xl font-bold text-amber-600 font-tabular" x-text="fmt(latest?.temperature, 1, '°C')">—</div>
                <div class="text-[10px] text-slate-400">Celcius</div>
            </div>

            <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs p-4 space-y-1">
                <div class="text-[11px] font-semibold text-slate-500">Nitrogen (N)</div>
                <div class="text-2xl sm:text-3xl font-bold text-slate-900 font-tabular" x-text="fmt(latest?.n, 0)">—</div>
                <div class="text-[10px] text-slate-400">mg/kg</div>
            </div>

            <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs p-4 space-y-1">
                <div class="text-[11px] font-semibold text-slate-500">Fosfor (P)</div>
                <div class="text-2xl sm:text-3xl font-bold text-slate-900 font-tabular" x-text="fmt(latest?.p, 0)">—</div>
                <div class="text-[10px] text-slate-400">mg/kg</div>
            </div>

            <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs p-4 space-y-1 col-span-2 sm:col-span-1">
                <div class="text-[11px] font-semibold text-slate-500">Kalium (K)</div>
                <div class="text-2xl sm:text-3xl font-bold text-slate-900 font-tabular" x-text="fmt(latest?.k, 0)">—</div>
                <div class="text-[10px] text-slate-400">mg/kg</div>
            </div>
        </section>

        <!-- Live Running Telemetry Charts -->
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs p-4 sm:p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Grafik Berjalan — Kelembapan (%) &amp; Suhu (°C)</h2>
                        <p class="text-[11px] text-slate-500">Menampilkan hingga 60 pembacaan sensor terbaru secara otomatis.</p>
                    </div>
                    <span class="text-[11px] font-tabular text-slate-500" x-text="readings.length + ' titik data'"></span>
                </div>
                <div x-show="readings.length === 0" class="h-64 flex items-center justify-center rounded-xl bg-slate-50 border border-dashed border-slate-200 text-xs text-slate-500">
                    Menunggu transmisi data dari perangkat...
                </div>
                <div x-show="readings.length > 0" x-ref="envChart" class="w-full h-64"></div>
            </div>

            <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs p-4 sm:p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Grafik Berjalan — pH Tanah &amp; EC (µS/cm)</h2>
                        <p class="text-[11px] text-slate-500">Pemantauan kestabilan keasaman dan kepekatan nutrisi media.</p>
                    </div>
                    <span class="text-[11px] font-tabular text-slate-500" x-text="latest ? ('Update: ' + latest.time_label) : '—'"></span>
                </div>
                <div x-show="readings.length === 0" class="h-64 flex items-center justify-center rounded-xl bg-slate-50 border border-dashed border-slate-200 text-xs text-slate-500">
                    Menunggu transmisi data dari perangkat...
                </div>
                <div x-show="readings.length > 0" x-ref="chemChart" class="w-full h-64"></div>
            </div>
        </section>
    </div>

    <script>
        function kioskDisplay(config) {
            return {
                telemetryUrl: config.telemetryUrl,
                baseIntervalMs: config.baseIntervalMs || 10000,
                isOnline: Boolean(config.initialPayload?.is_online),
                lastSeenHuman: config.initialPayload?.last_seen_human || 'Belum ada transmisi',
                slots: config.initialPayload?.slots || [],
                evaluation: config.initialPayload?.evaluation || null,
                latest: config.initialPayload?.latest || null,
                readings: Array.isArray(config.initialReadings) ? config.initialReadings.slice(-60) : [],
                networkError: false,
                backoffStep: 0,
                clockTime: new Date().toLocaleTimeString('id-ID', { hour12: false }),
                envChart: null,
                chemChart: null,
                pollTimer: null,

                init() {
                    setInterval(() => {
                        this.clockTime = new Date().toLocaleTimeString('id-ID', { hour12: false });
                    }, 1000);

                    this.$nextTick(() => {
                        this.renderCharts();
                    });

                    this.scheduleNextPoll();
                    document.addEventListener('visibilitychange', () => {
                        if (!document.hidden) {
                            this.pollOnce();
                        }
                    });
                },

                fmt(val, decimals = 1, suffix = '') {
                    if (val === null || val === undefined || Number.isNaN(Number(val))) return '—';
                    return Number(val).toFixed(decimals) + suffix;
                },

                scheduleNextPoll() {
                    if (this.pollTimer) clearTimeout(this.pollTimer);
                    let delay = document.hidden ? Math.max(30000, this.baseIntervalMs) : this.baseIntervalMs;
                    if (this.backoffStep > 0) {
                        delay = Math.min(60000, 15000 * Math.pow(2, this.backoffStep - 1));
                    }
                    this.pollTimer = setTimeout(() => this.pollOnce(), delay);
                },

                async pollOnce() {
                    try {
                        const lastId = this.readings.length > 0 ? this.readings[this.readings.length - 1].id : 0;
                        const sep = this.telemetryUrl.includes('?') ? '&' : '?';
                        const res = await fetch(`${this.telemetryUrl}${sep}after_id=${lastId}`, {
                            headers: { 'Accept': 'application/json' },
                            cache: 'no-store',
                        });
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        const data = await res.json();

                        this.networkError = false;
                        this.backoffStep = 0;
                        this.isOnline = Boolean(data.is_online);
                        this.lastSeenHuman = data.last_seen_human || this.lastSeenHuman;

                        if (data.has_new) {
                            if (data.latest) this.latest = data.latest;
                            if (Array.isArray(data.slots)) this.slots = data.slots;
                            this.evaluation = data.evaluation || null;

                            if (Array.isArray(data.readings) && data.readings.length > 0) {
                                const existingIds = new Set(this.readings.map((r) => r.id));
                                for (const pt of data.readings) {
                                    if (!existingIds.has(pt.id)) {
                                        this.readings.push(pt);
                                    }
                                }
                                if (this.readings.length > 60) {
                                    this.readings = this.readings.slice(-60);
                                }
                                this.updateCharts();
                            }
                        }
                    } catch (err) {
                        this.networkError = true;
                        this.backoffStep = Math.min(3, this.backoffStep + 1);
                    } finally {
                        this.scheduleNextPoll();
                    }
                },

                buildChartSeries() {
                    const labels = this.readings.map((r) => r.time_label);
                    return {
                        labels,
                        moisture: this.readings.map((r) => r.moisture),
                        temperature: this.readings.map((r) => r.temperature),
                        ph: this.readings.map((r) => r.ph),
                        ec: this.readings.map((r) => r.ec),
                    };
                },

                renderCharts() {
                    if (!window.ApexCharts || this.readings.length === 0) return;
                    const s = this.buildChartSeries();

                    if (this.$refs.envChart && !this.envChart) {
                        this.envChart = new window.ApexCharts(this.$refs.envChart, {
                            chart: { type: 'line', height: 256, animations: { enabled: true, dynamicAnimation: { speed: 400 } }, toolbar: { show: false } },
                            stroke: { curve: 'smooth', width: 2.5 },
                            colors: ['#0284c7', '#d97706'],
                            series: [
                                { name: 'Kelembapan (%)', data: s.moisture },
                                { name: 'Suhu (°C)', data: s.temperature },
                            ],
                            xaxis: { categories: s.labels, labels: { style: { fontSize: '10px' } } },
                            yaxis: { labels: { style: { fontSize: '10px' } } },
                            legend: { position: 'top', fontSize: '11px' },
                            grid: { borderColor: '#f1f5f9' },
                        });
                        this.envChart.render();
                    }

                    if (this.$refs.chemChart && !this.chemChart) {
                        this.chemChart = new window.ApexCharts(this.$refs.chemChart, {
                            chart: { type: 'line', height: 256, animations: { enabled: true, dynamicAnimation: { speed: 400 } }, toolbar: { show: false } },
                            stroke: { curve: 'smooth', width: 2.5 },
                            colors: ['#059669', '#0f766e'],
                            series: [
                                { name: 'pH Tanah', data: s.ph },
                                { name: 'EC (µS/cm)', data: s.ec },
                            ],
                            xaxis: { categories: s.labels, labels: { style: { fontSize: '10px' } } },
                            yaxis: [
                                { title: { text: 'pH', style: { fontSize: '10px' } }, min: 0, max: 14, labels: { style: { fontSize: '10px' } } },
                                { opposite: true, title: { text: 'EC (µS/cm)', style: { fontSize: '10px' } }, labels: { style: { fontSize: '10px' } } },
                            ],
                            legend: { position: 'top', fontSize: '11px' },
                            grid: { borderColor: '#f1f5f9' },
                        });
                        this.chemChart.render();
                    }
                },

                updateCharts() {
                    if (!this.envChart || !this.chemChart) {
                        this.$nextTick(() => this.renderCharts());
                        return;
                    }
                    const s = this.buildChartSeries();
                    this.envChart.updateOptions({ xaxis: { categories: s.labels } }, false, false);
                    this.envChart.updateSeries([
                        { name: 'Kelembapan (%)', data: s.moisture },
                        { name: 'Suhu (°C)', data: s.temperature },
                    ]);

                    this.chemChart.updateOptions({ xaxis: { categories: s.labels } }, false, false);
                    this.chemChart.updateSeries([
                        { name: 'pH Tanah', data: s.ph },
                        { name: 'EC (µS/cm)', data: s.ec },
                    ]);
                }
            };
        }
    </script>
</body>
</html>
