@props([
    'paramKey' => null,
    'parameter' => 'pH Tanah',
    'value' => null,
    'unit' => 'pH',
    'scaleMin' => 0,
    'scaleMax' => 14,
    'idealMin' => 6.0,
    'idealMax' => 7.2,
    'status' => 'optimal', // 'optimal' | 'warning' | 'critical'
    'statusLabel' => 'Optimal',
    'icon' => null,
    'letter' => null,
    'definition' => 'Derajat kemasaman tanah yang menentukan kelarutan ion hara bagi penyerapan perakaran tanaman.',
    'importance' => 'Mengatur ketersediaan hara makro dan menjaga aktivitas mikroorganisme tanah yang menguntungkan.',
    'riskNote' => 'Nilai terlalu rendah mengikat fosfor dan memicu keracunan aluminium, sedangkan nilai tinggi menghambat hara mikro.',
    'sublabel' => '', // backward compatibility
    'lowRisk' => '',  // backward compatibility
    'highRisk' => '', // backward compatibility
    'compactMobile' => false,
    'trend' => null,
    'chartTab' => null,
])

@php
    $hasValue = $value !== null;
    $val = $hasValue ? (float) $value : 0.0;
    $minVal = (float) $scaleMin;
    $maxVal = (float) $scaleMax;
    $range = $maxVal > $minVal ? ($maxVal - $minVal) : 1;
    $clampedVal = max($minVal, min($maxVal, $val));
    $percent = round((($clampedVal - $minVal) / $range) * 100);

    $idealLeftPercent = $idealMin !== null ? max(0, min(100, round((($idealMin - $minVal) / $range) * 100))) : 0;
    $idealRightPercent = $idealMax !== null ? max(0, min(100, round((($idealMax - $minVal) / $range) * 100))) : 0;
    $idealWidthPercent = max(0, $idealRightPercent - $idealLeftPercent);

    $dotColor = match ($status) {
        'critical' => 'bg-rose-600',
        'warning' => 'bg-amber-500',
        default => 'bg-emerald-600',
    };

    $pillClasses = match ($status) {
        'critical' => 'text-rose-700',
        'warning' => 'text-amber-700',
        default => 'text-emerald-700',
    };

    $trendDirection = is_array($trend) ? ($trend['direction'] ?? null) : null;
    $trendLabel = is_array($trend) ? ($trend['label'] ?? null) : null;
    $trendClasses = match ($trendDirection) {
        'up' => 'text-emerald-700',
        'down' => 'text-rose-600',
        'flat' => 'text-slate-500',
        default => 'hidden',
    };

    $importanceText = trim((string) ($importance ?: ($sublabel ?: 'Memengaruhi kesehatan perakaran dan serapan nutrisi tanaman.')));
    $rawRisk = trim((string) ($riskNote ?: trim(($lowRisk ? $lowRisk.'. ' : '').($highRisk ?: ''))));
    $riskText = trim(str_replace(['⚠️', '🚫', '🕒', '✨', '•'], '', $rawRisk))
        ?: 'Jika terlalu jauh dari rentang ideal, pertumbuhan tanaman bisa melambat.';
@endphp

<div
    x-data="{ flipped: false }"
    @if($paramKey)
        data-sensor-card="{{ $paramKey }}"
        data-scale-min="{{ $minVal }}"
        data-scale-max="{{ $maxVal }}"
    @endif
    class="relative w-full h-full"
    style="perspective: 1200px;"
>
    <div
        class="relative w-full h-full transition-transform duration-500 ease-out"
        style="transform-style: preserve-3d;"
        :style="{ transformStyle: 'preserve-3d', transform: flipped ? 'rotateY(180deg)' : 'rotateY(0deg)' }"
    >
        {{-- Sisi Depan Kartu --}}
        <div
            class="h-full rounded-xl bg-white border border-slate-200 {{ $compactMobile ? 'p-2.5 sm:p-4 gap-1.5 sm:gap-3.5 min-h-[108px] sm:min-h-[196px]' : 'p-4 gap-3.5 min-h-[196px]' }} flex flex-col justify-between hover:border-slate-300 transition-[colors,opacity] duration-300"
            style="backface-visibility: hidden; -webkit-backface-visibility: hidden; transform: rotateY(0deg);"
            :class="flipped ? 'opacity-0 pointer-events-none' : 'opacity-100'"
        >
            {{-- Header: Nama Parameter & Status --}}
            <div class="flex items-start justify-between gap-1.5 sm:gap-2">
                <div class="flex items-center gap-1.5 sm:gap-2 min-w-0">
                    @if($letter)
                        <span class="inline-flex items-center justify-center {{ $compactMobile ? 'w-5 h-5 sm:w-6 sm:h-6 text-[10px] sm:text-xs' : 'w-6 h-6 text-xs' }} rounded-md bg-slate-100 border border-slate-200 font-mono font-bold text-slate-800 shrink-0">
                            {{ $letter }}
                        </span>
                    @endif
                    <h3 class="{{ $compactMobile ? 'text-[11px] sm:text-xs truncate' : 'text-xs' }} font-semibold text-slate-800 leading-snug">
                        {{ $parameter }}
                    </h3>
                </div>

                <span
                    data-sensor-pill
                    class="inline-flex items-center gap-1.5 {{ $compactMobile ? 'text-[10px] sm:text-[11px]' : 'text-[11px]' }} font-semibold shrink-0 {{ $hasValue ? $pillClasses : 'text-slate-400 font-medium' }}"
                >
                    <span data-sensor-pill-dot class="w-1.5 h-1.5 rounded-full {{ $hasValue ? $dotColor : 'hidden' }}"></span>
                    <span data-sensor-label class="{{ $compactMobile ? 'hidden sm:inline' : '' }}">{{ $hasValue ? $statusLabel : 'Belum ada data' }}</span>
                </span>
            </div>

            {{-- Nilai Utama + Arti Singkat --}}
            <div class="space-y-1">
                <div class="flex items-baseline gap-1 sm:gap-1.5 flex-wrap">
                    <span
                        data-sensor-value
                        class="font-tabular {{ $compactMobile ? 'text-xl sm:text-[26px]' : 'text-2xl sm:text-[26px]' }} font-bold tracking-tight leading-none {{ $hasValue ? 'text-slate-900' : 'text-slate-300' }}"
                    >
                        {{ $hasValue ? number_format((float) $value, 1) : '—' }}
                    </span>
                    <span
                        data-sensor-unit
                        class="{{ $compactMobile ? 'text-[10px] sm:text-xs' : 'text-xs' }} font-medium font-mono {{ $hasValue ? 'text-slate-500' : 'text-slate-400' }}"
                    >
                        {{ $unit }}
                    </span>
                    <span
                        data-sensor-trend
                        data-compact-mobile="{{ $compactMobile ? '1' : '0' }}"
                        class="ml-auto items-center text-[11px] font-semibold font-tabular leading-none {{ ($hasValue && $trendLabel) ? (($compactMobile ? 'hidden sm:inline-flex ' : 'inline-flex ').$trendClasses) : 'hidden' }}"
                        title="Perubahan dibanding pembacaan sebelumnya"
                    >{{ $trendLabel ?? '' }}</span>
                </div>
                <p class="{{ $compactMobile ? 'hidden sm:block' : '' }} text-[11px] text-slate-500 leading-relaxed">
                    {{ $importanceText }}
                </p>
            </div>

            {{-- Bilah Rentang Ideal + Tombol Putar Kartu --}}
            <div class="{{ $compactMobile ? 'hidden sm:block' : '' }} space-y-2 pt-2 border-t border-slate-100">
                <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500">
                    @if($idealMin !== null && $idealMax !== null)
                        <span>Ideal: <strong class="font-tabular font-semibold text-slate-700">{{ $idealMin }}–{{ $idealMax }} {{ $unit }}</strong></span>
                    @else
                        <span class="text-slate-400">Rentang belum diatur</span>
                    @endif

                    <div class="flex items-center gap-2.5 shrink-0">
                        @if($chartTab)
                            <button
                                type="button"
                                @click="window.dispatchEvent(new CustomEvent('bitanic-select-chart-tab', { detail: { tab: '{{ $chartTab }}' } }))"
                                class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-600 hover:text-emerald-700 hover:underline cursor-pointer"
                                title="Lihat grafik tren {{ $parameter }}"
                            >
                                <i data-lucide="line-chart" class="w-3 h-3"></i>
                                <span>Lihat tren</span>
                            </button>
                        @endif
                        <button
                            type="button"
                            @click="flipped = true"
                            class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 hover:text-emerald-800 hover:underline shrink-0 cursor-pointer"
                            :aria-expanded="flipped.toString()"
                        >
                            <span>Apa artinya?</span>
                        </button>
                    </div>
                </div>

                <div class="relative w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                    @if($idealMin !== null && $idealMax !== null)
                        <div
                            class="absolute top-0 bottom-0 bg-emerald-500/65 rounded-full"
                            style="left: {{ $idealLeftPercent }}%; width: {{ $idealWidthPercent }}%;"
                        ></div>
                    @endif

                    <div
                        data-sensor-marker
                        class="absolute top-1/2 -translate-y-1/2 -translate-x-1/2 w-2.5 h-2.5 rounded-full {{ $dotColor }} border border-white z-10 transition-all duration-300 {{ $hasValue ? '' : 'hidden' }}"
                        style="left: {{ $percent }}%;"
                        title="{{ $val }} {{ $unit }}"
                    ></div>
                </div>

                <div class="flex items-center justify-between text-[10px] font-mono text-slate-400">
                    <span>{{ $scaleMin }}</span>
                    <span>{{ $scaleMax }}</span>
                </div>
            </div>
        </div>

        {{-- Sisi Belakang Kartu (Penjelasan Parameter) --}}
        <div
            class="absolute inset-0 h-full rounded-xl bg-slate-50 border border-emerald-200 p-4 flex flex-col justify-between gap-2.5 overflow-y-auto transition-opacity duration-300"
            style="backface-visibility: hidden; -webkit-backface-visibility: hidden; transform: rotateY(180deg);"
            :class="flipped ? 'opacity-100 z-10' : 'opacity-0 pointer-events-none'"
        >
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2 border-b border-slate-200/80 pb-2">
                    <h4 class="text-xs font-bold text-slate-900 truncate">{{ $parameter }}</h4>
                    @if($idealMin !== null && $idealMax !== null)
                        <span class="text-[10px] font-semibold font-tabular px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 shrink-0">
                            {{ $idealMin }}–{{ $idealMax }} {{ $unit }}
                        </span>
                    @endif
                </div>

                <div class="text-[11px] text-slate-600 space-y-1.5 leading-relaxed">
                    <div>
                        <span class="font-semibold text-slate-800">Fungsi:</span>
                        <span>{{ $definition }}</span>
                    </div>
                    <div>
                        <span class="font-semibold text-slate-800">Jika tidak sesuai:</span>
                        <span>{{ $riskText }}</span>
                    </div>
                </div>
            </div>

            <div class="pt-1.5 border-t border-slate-200/80 flex justify-end">
                <button
                    type="button"
                    @click="flipped = false"
                    class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 hover:text-emerald-800 hover:underline cursor-pointer"
                >
                    <span>← Kembali</span>
                </button>
            </div>
        </div>
    </div>
</div>
