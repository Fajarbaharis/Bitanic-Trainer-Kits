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
        'critical' => 'bg-rose-50 text-rose-700 border-rose-200',
        'warning' => 'bg-amber-50 text-amber-800 border-amber-200',
        default => 'bg-emerald-50 text-emerald-800 border-emerald-200',
    };

    $importanceText = trim((string) ($importance ?: ($sublabel ?: 'Memengaruhi kesehatan perakaran dan serapan nutrisi tanaman.')));
    $rawRisk = trim((string) ($riskNote ?: trim(($lowRisk ? $lowRisk.'. ' : '').($highRisk ?: ''))));
    $riskText = trim(str_replace(['⚠️', '🚫', '🕒', '✨', '•'], '', $rawRisk))
        ?: 'Jika terlalu jauh dari rentang ideal, pertumbuhan tanaman bisa melambat.';
@endphp

<div
    x-data="{ showHelp: false }"
    @if($paramKey)
        data-sensor-card="{{ $paramKey }}"
        data-scale-min="{{ $minVal }}"
        data-scale-max="{{ $maxVal }}"
    @endif
    class="rounded-xl bg-white border border-slate-200 {{ $compactMobile ? 'p-2.5 sm:p-4 gap-1.5 sm:gap-3.5' : 'p-4 gap-3.5' }} flex flex-col justify-between hover:border-slate-300 transition-colors"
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
            class="inline-flex items-center gap-1 {{ $compactMobile ? 'px-1.5 py-0.5 sm:px-2 text-[10px] sm:text-[11px]' : 'px-2 py-0.5 text-[11px]' }} rounded-full border font-semibold shrink-0 {{ $hasValue ? $pillClasses : 'bg-slate-100 text-slate-500 border-slate-200 font-medium' }}"
        >
            <span data-sensor-pill-dot class="w-1.5 h-1.5 rounded-full {{ $hasValue ? $dotColor : 'hidden' }}"></span>
            <span data-sensor-label class="{{ $compactMobile ? 'hidden sm:inline' : '' }}">{{ $hasValue ? $statusLabel : 'Belum ada data' }}</span>
        </span>
    </div>

    {{-- Nilai Utama + Arti Singkat --}}
    <div class="space-y-1">
        <div class="flex items-baseline gap-1 sm:gap-1.5">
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
        </div>
        <p class="{{ $compactMobile ? 'hidden sm:block' : '' }} text-[11px] text-slate-500 leading-relaxed">
            {{ $importanceText }}
        </p>
    </div>

    {{-- Bilah Rentang Ideal + Tombol Penjelasan Inline --}}
    <div class="{{ $compactMobile ? 'hidden sm:block' : '' }} space-y-2 pt-2 border-t border-slate-100">
        <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500">
            @if($idealMin !== null && $idealMax !== null)
                <span>Ideal: <strong class="font-tabular font-semibold text-slate-700">{{ $idealMin }}–{{ $idealMax }} {{ $unit }}</strong></span>
            @else
                <span class="text-slate-400">Rentang belum diatur</span>
            @endif

            <button
                type="button"
                @click="showHelp = !showHelp"
                class="text-[11px] font-semibold text-emerald-700 hover:text-emerald-800 hover:underline shrink-0 cursor-pointer"
                :aria-expanded="showHelp.toString()"
            >
                <span x-text="showHelp ? 'Tutup info' : 'Apa artinya?'">Apa artinya?</span>
            </button>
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

        <div
            x-show="showHelp"
            x-cloak
            class="mt-1 p-3 rounded-lg bg-slate-50 border border-slate-200/80 text-[11px] text-slate-600 space-y-1.5 leading-relaxed"
        >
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
</div>
