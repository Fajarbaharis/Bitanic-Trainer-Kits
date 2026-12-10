@props([
    'initialData' => [],
    'chartId' => 'telemetryTrendChart',
    'thresholds' => [],
    'heading' => 'Tren telemetri lahan',
    'showAiButton' => true,
    'enableRangeNavigation' => false,
    'activeRange' => '24h',
    'autoCycle' => false,
    'autoCycleSeconds' => 25,
])

<div
    class="p-5 rounded-2xl bg-white border border-slate-200 shadow-2xs space-y-4"
    x-data="{
        initialData: @js($initialData),
        thresholds: @js($thresholds),
        tabOrder: ['ph', 'moisture', 'ec', 'temperature', 'npk'],
        activeTab: 'ph', // 'ph' | 'moisture' | 'ec' | 'temperature' | 'npk'
        activeRange: '{{ $activeRange }}',
        enableRangeNavigation: {{ $enableRangeNavigation ? 'true' : 'false' }},
        autoCycleEnabled: {{ $autoCycle ? 'true' : 'false' }},
        isAutoCycling: {{ $autoCycle ? 'true' : 'false' }},
        cycleSeconds: {{ max(5, (int) $autoCycleSeconds) }},
        cycleTimer: null,
        isTransitioning: false,
        transitionTimeout: null,
        chartInstance: null,

        parametersMeta: {
            ph: {
                label: 'pH',
                unit: 'pH',
                min: 0,
                max: 14,
                idealMin: {{ $thresholds['ph']['ideal_min'] ?? 6.0 }},
                idealMax: {{ $thresholds['ph']['ideal_max'] ?? 7.2 }},
                color: '#16a34a'
            },
            moisture: {
                label: 'Kelembapan Tanah',
                unit: '%',
                min: 0,
                max: 100,
                idealMin: {{ $thresholds['moisture']['ideal_min'] ?? 45 }},
                idealMax: {{ $thresholds['moisture']['ideal_max'] ?? 65 }},
                color: '#0284c7'
            },
            ec: {
                label: 'EC',
                unit: 'µS/cm',
                min: 0,
                max: 4000,
                idealMin: {{ $thresholds['ec']['ideal_min'] ?? 1000 }},
                idealMax: {{ $thresholds['ec']['ideal_max'] ?? 2200 }},
                color: '#d97706'
            },
            temperature: {
                label: 'Suhu',
                unit: '°C',
                min: 10,
                max: 45,
                idealMin: {{ $thresholds['temperature']['ideal_min'] ?? 22 }},
                idealMax: {{ $thresholds['temperature']['ideal_max'] ?? 29 }},
                color: '#ea580c'
            },
        },

        getParamData(key) {
            if (!this.initialData || typeof this.initialData !== 'object') return [];
            if (this.initialData[key] && Array.isArray(this.initialData[key].values)) {
                return this.initialData[key].values;
            }
            if (key === 'moisture' && this.initialData['humidity'] && Array.isArray(this.initialData['humidity'].values)) {
                return this.initialData['humidity'].values;
            }
            if (key === 'humidity' && this.initialData['moisture'] && Array.isArray(this.initialData['moisture'].values)) {
                return this.initialData['moisture'].values;
            }
            return [];
        },

        hasData() {
            if (this.activeTab === 'npk') {
                const n = this.getParamData('nitrogen');
                const p = this.getParamData('phosphorus');
                const k = this.getParamData('potassium');
                return [...n, ...p, ...k].some(pt => pt && pt.y !== null);
            }
            const data = this.getParamData(this.activeTab);
            return data.length > 0 && data.some(pt => pt && pt.y !== null);
        },

        formatTimestamp(ts, withSeconds = false) {
            if (!ts) return '';
            try {
                const d = new Date(ts);
                if (isNaN(d.getTime())) return ts;
                const hh = String(d.getHours()).padStart(2, '0');
                const mm = String(d.getMinutes()).padStart(2, '0');
                if (withSeconds) {
                    const ss = String(d.getSeconds()).padStart(2, '0');
                    return `${hh}:${mm}:${ss}`;
                }
                return `${hh}:${mm}`;
            } catch (e) {
                return ts;
            }
        },

        initChart() {
            const el = document.getElementById('{{ $chartId }}');
            if (el && typeof ApexCharts !== 'undefined') {
                if (!this.hasData()) {
                    if (this.chartInstance) {
                        this.chartInstance.destroy();
                        this.chartInstance = null;
                    }
                } else {
                    const options = this.getChartOptions();
                    this.chartInstance = new ApexCharts(el, options);
                    this.chartInstance.render();
                }
            }

            if (this.autoCycleEnabled && this.isAutoCycling) {
                this.startAutoCycle();
            }

            document.addEventListener('turbo:before-cache', () => {
                this.stopAutoCycle();
            }, { once: true });
        },

        startAutoCycle() {
            this.stopAutoCycle();
            if (!this.autoCycleEnabled) return;
            this.cycleTimer = setInterval(() => {
                this.nextTab();
            }, this.cycleSeconds * 1000);
        },

        stopAutoCycle() {
            if (this.cycleTimer) {
                clearInterval(this.cycleTimer);
                this.cycleTimer = null;
            }
        },

        toggleAutoCycle() {
            this.isAutoCycling = !this.isAutoCycling;
            if (this.isAutoCycling) {
                this.startAutoCycle();
            } else {
                this.stopAutoCycle();
            }
        },

        nextTab() {
            const idx = this.tabOrder.indexOf(this.activeTab);
            const nextKey = this.tabOrder[(idx + 1) % this.tabOrder.length];
            this.switchTab(nextKey, false);
        },

        switchTab(tabKey, isManual = true) {
            if (isManual && this.autoCycleEnabled && this.isAutoCycling) {
                this.startAutoCycle();
            }

            if (this.activeTab === tabKey) return;

            if (this.transitionTimeout) {
                clearTimeout(this.transitionTimeout);
            }

            this.isTransitioning = true;
            this.transitionTimeout = setTimeout(() => {
                this.activeTab = tabKey;
                this.updateChart();
                this.isTransitioning = false;
            }, 140);
        },

        switchRange(rangeKey) {
            this.activeRange = rangeKey;
            if (this.enableRangeNavigation) {
                const url = new URL(window.location.href);
                url.searchParams.set('range', rangeKey);
                if (window.Turbo) {
                    window.Turbo.visit(url.toString());
                } else {
                    window.location.href = url.toString();
                }
                return;
            }
            this.updateChart();
        },

        getChartOptions() {
            let series = [];
            let categories = [];
            let yaxis = {};
            let annotations = {};

            if (this.activeTab === 'npk') {
                const nPoints = this.getParamData('nitrogen');
                const pPoints = this.getParamData('phosphorus');
                const kPoints = this.getParamData('potassium');

                const refPoints = nPoints.length > 0 ? nPoints : (pPoints.length > 0 ? pPoints : kPoints);
                categories = refPoints.map(pt => this.formatTimestamp(pt.x));

                series = [
                    { name: 'Nitrogen (N)', data: nPoints.map(pt => pt.y) },
                    { name: 'Fosfor (P)', data: pPoints.map(pt => pt.y) },
                    { name: 'Kalium (K)', data: kPoints.map(pt => pt.y) }
                ];

                yaxis = {
                    title: { text: 'mg/kg', style: { fontSize: '11px', fontFamily: 'JetBrains Mono' } },
                    labels: { style: { fontFamily: 'JetBrains Mono', fontSize: '11px' } }
                };
            } else {
                const meta = this.parametersMeta[this.activeTab] || { label: this.activeTab, unit: '', min: 0, max: 100, idealMin: 0, idealMax: 100, color: '#16a34a' };
                const points = this.getParamData(this.activeTab);

                categories = points.map(pt => this.formatTimestamp(pt.x));
                series = [{
                    name: meta.label,
                    data: points.map(pt => pt.y)
                }];

                yaxis = {
                    title: { text: meta.unit, style: { fontSize: '11px', fontFamily: 'JetBrains Mono' } },
                    labels: { style: { fontFamily: 'JetBrains Mono', fontSize: '11px' } },
                    min: meta.min,
                    max: meta.max
                };

                if (meta.idealMin !== undefined && meta.idealMax !== undefined) {
                    annotations = {
                        yaxis: [{
                            y: meta.idealMin,
                            y2: meta.idealMax,
                            fillColor: '#22c55e',
                            opacity: 0.12,
                            label: {
                                text: 'Zona Ideal: ' + meta.idealMin + '-' + meta.idealMax + ' ' + meta.unit,
                                style: { color: '#15803d', background: '#dcfce7', fontSize: '10px', fontWeight: 600 }
                            }
                        }]
                    };
                }
            }

            return {
                chart: {
                    type: 'area',
                    height: 260,
                    toolbar: { show: false },
                    fontFamily: 'Inter, sans-serif',
                    zoom: { enabled: false },
                    animations: {
                        enabled: true,
                        easing: 'easeinout',
                        speed: 350,
                        dynamicAnimation: { enabled: true, speed: 350 }
                    }
                },
                series: series,
                xaxis: {
                    categories: categories,
                    tickAmount: 5,
                    labels: {
                        rotate: 0,
                        trim: false,
                        hideOverlappingLabels: true,
                        minHeight: 28,
                        style: { fontFamily: 'JetBrains Mono', fontSize: '11px', colors: '#64748b' }
                    },
                    axisBorder: { show: false },
                    axisTicks: { show: false }
                },
                yaxis: yaxis,
                annotations: annotations,
                stroke: { curve: 'smooth', width: 2 },
                fill: {
                    type: 'gradient',
                    gradient: { shadeIntensity: 1, opacityFrom: 0.25, opacityTo: 0.02, stops: [0, 95, 100] }
                },
                colors: this.activeTab === 'npk'
                    ? ['#059669', '#ca8a04', '#7c3aed']
                    : [this.parametersMeta[this.activeTab]?.color || '#16a34a'],
                dataLabels: { enabled: false },
                grid: {
                    borderColor: '#f1f5f9',
                    strokeDashArray: 3,
                    padding: { left: 10, right: 10, top: 0, bottom: 0 }
                },
                tooltip: {
                    theme: 'light',
                    x: { show: true },
                    style: { fontSize: '11px', fontFamily: 'JetBrains Mono' }
                }
            };
        },

        appendTelemetryPoint(detail) {
            if (!detail || !detail.recorded_at_iso || !detail.telemetry) return;
            const ts = detail.recorded_at_iso;
            const t = detail.telemetry;
            const mapping = {
                ph: t.ph,
                moisture: t.humidity,
                humidity: t.humidity,
                ec: t.ec,
                temperature: t.temperature,
                nitrogen: t.nitrogen,
                phosphorus: t.phosphorus,
                potassium: t.potassium,
                flow_rate: t.flow_rate
            };

            if (!this.initialData || typeof this.initialData !== 'object') {
                this.initialData = {};
            }

            Object.entries(mapping).forEach(([key, val]) => {
                if (!this.initialData[key] || !Array.isArray(this.initialData[key].values)) {
                    this.initialData[key] = { values: [] };
                }
                const arr = this.initialData[key].values;
                const last = arr[arr.length - 1];
                if (!last || last.x !== ts) {
                    arr.push({ x: ts, y: val !== undefined ? val : null });
                    if (arr.length > 30) {
                        arr.shift();
                    }
                }
            });

            if (!this.hasData()) return;

            if (!this.chartInstance) {
                this.updateChart();
                return;
            }

            const options = this.getChartOptions();
            this.chartInstance.updateOptions({
                xaxis: options.xaxis,
                yaxis: options.yaxis,
                annotations: options.annotations
            }, false, false);
            this.chartInstance.updateSeries(options.series, true);
        },

        updateChart() {
            const el = document.getElementById('{{ $chartId }}');
            if (!el || typeof ApexCharts === 'undefined') return;

            if (!this.hasData()) {
                if (this.chartInstance) {
                    this.chartInstance.destroy();
                    this.chartInstance = null;
                }
                return;
            }

            const options = this.getChartOptions();
            if (this.chartInstance) {
                this.chartInstance.updateOptions(options, true, true);
            } else {
                this.chartInstance = new ApexCharts(el, options);
                this.chartInstance.render();
            }
        }
    }"
    x-init="initChart()"
    @telemetry-updated.window="appendTelemetryPoint($event.detail)"
    @bitanic-select-chart-tab.window="if ($event.detail?.tab) switchTab($event.detail.tab, true)"
>
    <!-- Header: Title, Repositioned AI Action & Time Range -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3">
        <div class="flex items-center gap-2">
            <i data-lucide="line-chart" class="w-4 h-4 text-emerald-600"></i>
            <h3 class="text-sm font-semibold text-slate-800">{{ $heading }}</h3>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            @if($showAiButton)
            <!-- Repositioned Analisis AI Secondary Button -->
            <button
                type="button"
                @click="$dispatch('open-ai-drawer')"
                class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/80 text-emerald-800 text-xs font-semibold flex items-center gap-1.5 shadow-2xs transition-colors"
                title="Buka panel konsultasi agronomi kecerdasan buatan"
            >
                <i data-lucide="sparkles" class="w-3.5 h-3.5 text-emerald-600"></i>
                <span>Analisis AI</span>
            </button>
            @endif

            @if($enableRangeNavigation)
            <!-- Time Range Selector -->
            <div class="flex items-center p-0.5 rounded-lg bg-slate-100 border border-slate-200 text-xs font-mono">
                <button
                    type="button"
                    @click="switchRange('1h')"
                    :class="activeRange === '1h' ? 'bg-[#0c3c26] text-white font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                    class="px-2.5 py-0.5 rounded-md text-[11px] transition-colors"
                >1J</button>
                <button
                    type="button"
                    @click="switchRange('6h')"
                    :class="activeRange === '6h' ? 'bg-[#0c3c26] text-white font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                    class="px-2.5 py-0.5 rounded-md text-[11px] transition-colors"
                >6J</button>
                <button
                    type="button"
                    @click="switchRange('24h')"
                    :class="activeRange === '24h' ? 'bg-[#0c3c26] text-white font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                    class="px-2.5 py-0.5 rounded-md text-[11px] transition-colors"
                >24J</button>
                <button
                    type="button"
                    @click="switchRange('7d')"
                    :class="activeRange === '7d' ? 'bg-[#0c3c26] text-white font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                    class="px-2.5 py-0.5 rounded-md text-[11px] transition-colors"
                >7H</button>
            </div>
            @endif
        </div>
    </div>

    <!-- Parameter Tabs: [pH] [Kelembapan Tanah] [EC] [Suhu] [N-P-K] + Auto-Cycle Control -->
    <div class="flex items-center justify-between gap-2 flex-wrap">
        <div class="flex items-center gap-1.5 flex-wrap">
            <button
                type="button"
                @click="switchTab('ph')"
                :class="activeTab === 'ph' ? 'bg-[#0c3c26] text-white font-bold shadow-2xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium'"
                class="px-3 py-1 rounded-lg text-xs transition-colors"
            >
                pH
            </button>
            <button
                type="button"
                @click="switchTab('moisture')"
                :class="activeTab === 'moisture' ? 'bg-[#0c3c26] text-white font-bold shadow-2xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium'"
                class="px-3 py-1 rounded-lg text-xs transition-colors"
            >
                Kelembapan Tanah
            </button>
            <button
                type="button"
                @click="switchTab('ec')"
                :class="activeTab === 'ec' ? 'bg-[#0c3c26] text-white font-bold shadow-2xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium'"
                class="px-3 py-1 rounded-lg text-xs transition-colors"
            >
                EC
            </button>
            <button
                type="button"
                @click="switchTab('temperature')"
                :class="activeTab === 'temperature' ? 'bg-[#0c3c26] text-white font-bold shadow-2xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium'"
                class="px-3 py-1 rounded-lg text-xs transition-colors"
            >
                Suhu
            </button>
            <button
                type="button"
                @click="switchTab('npk')"
                :class="activeTab === 'npk' ? 'bg-[#0c3c26] text-white font-bold shadow-2xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium'"
                class="px-3 py-1 rounded-lg text-xs transition-colors"
            >
                N-P-K
            </button>
        </div>

        <template x-if="autoCycleEnabled">
            <button
                type="button"
                @click="toggleAutoCycle()"
                :aria-pressed="isAutoCycling"
                :title="isAutoCycling ? 'Hentikan perpindahan tab otomatis' : 'Putar perpindahan tab otomatis setiap ' + cycleSeconds + ' detik'"
                :class="isAutoCycling
                    ? 'bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border-emerald-200/80'
                    : 'bg-slate-100 hover:bg-slate-200 text-slate-700 border-slate-200'"
                class="px-2.5 py-1 rounded-lg border text-xs font-medium flex items-center gap-1.5 transition-colors shrink-0"
            >
                <svg x-show="isAutoCycling" class="w-3.5 h-3.5 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="6" y="4" width="4" height="16" rx="1"></rect>
                    <rect x="14" y="4" width="4" height="16" rx="1"></rect>
                </svg>
                <svg x-show="!isAutoCycling" x-cloak class="w-3.5 h-3.5 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polygon points="6 4 20 12 6 20 6 4"></polygon>
                </svg>
                <span x-text="isAutoCycling ? 'Jeda (' + cycleSeconds + 'd)' : 'Putar'"></span>
            </button>
        </template>
    </div>

    <!-- Chart Canvas or Honest Empty State -->
    <div
        class="transition-opacity duration-200"
        :class="isTransitioning ? 'opacity-40' : 'opacity-100'"
    >
        <div x-show="!hasData()" x-cloak class="flex flex-col items-center justify-center h-[260px] bg-slate-50/50 rounded-xl border border-dashed border-slate-200 text-center p-6 space-y-1.5">
            <div class="p-3 text-center bg-white rounded-lg border border-slate-200/90 shadow-2xs space-y-0.5">
                <p class="text-xs font-bold text-slate-800">Belum ada rekaman telemetri</p>
                <p class="text-[11px] text-slate-400">Garis tren muncul setelah kit mengirim data.</p>
            </div>
        </div>

        <div x-show="hasData()" id="{{ $chartId }}" class="w-full h-[260px]"></div>
    </div>
</div>
