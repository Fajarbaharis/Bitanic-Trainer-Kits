@props([
    'media' => null,
    'evaluations' => [],
    'device' => null,
    'totalPlots' => 0,
    'context' => 'monitoring',
    'schoolId' => null,
    'resolutionMode' => null,
    'selectedSlot' => null,
    'slotContexts' => [],
    'thresholdSource' => null,
    'isExplicitSlotFilter' => false,
])

@if($device)
    @php
        $canManageMedia = Auth::check() && Auth::user()->can('manage', App\Models\Media::class);
        $isSiswa = Auth::check() && Auth::user()->isSiswa();
        $mediaFilterParams = array_filter([
            'device_id' => $device->id,
            'media_slot' => $selectedSlot,
            'school_id' => $schoolId,
        ]);
        $sensorQueryParams = array_filter([
            'device_id' => $device->id,
            'media_slot' => $selectedSlot,
            'school_id' => $schoolId,
        ]);
        $targetRouteName = $context === 'analytics' ? 'analytics.index' : 'iot.index';
        $hasAnySlottedMedia = collect($slotContexts)->contains(fn ($s) => ! empty($s['media']));
    @endphp

    <div class="p-3.5 sm:p-4 rounded-2xl bg-white border border-slate-200/80 shadow-2xs space-y-3">
        @if(!empty($slotContexts))
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        Laci Media Trainer Kit:
                    </span>
                    @if(!empty($thresholdSource['label']))
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-emerald-50/80 text-emerald-800 border border-emerald-200/80">
                            <i data-lucide="sliders-horizontal" class="w-3 h-3 text-emerald-600"></i>
                            <span>{{ $thresholdSource['label'] }}</span>
                        </span>
                    @endif
                </div>
                <div class="flex items-center gap-1.5 flex-wrap">
                    @if($context === 'analytics' && $isExplicitSlotFilter)
                        <a
                            href="{{ route('analytics.index', array_filter(['device_id' => $device->id, 'school_id' => $schoolId])) }}"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold border bg-white hover:bg-slate-50 text-slate-600 border-slate-200 transition-colors"
                            title="Tampilkan seluruh histori sensor perangkat ini tanpa filter laci"
                        >
                            <span>Semua Laci</span>
                        </a>
                    @endif
                    @foreach($slotContexts as $slotNum => $slotInfo)
                        @php
                            $isSlotActive = (int) ($selectedSlot ?? 0) === (int) $slotNum;
                            $slotHasMedia = ! empty($slotInfo['media']);
                            $slotUrl = route($targetRouteName, array_filter([
                                'device_id' => $device->id,
                                'media_slot' => $slotNum,
                                'school_id' => $schoolId,
                            ]));
                        @endphp
                        <a
                            href="{{ $slotUrl }}"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition-colors {{ $isSlotActive ? 'bg-[#0c3c26] text-white border-[#0c3c26] shadow-2xs' : ($slotHasMedia ? 'bg-slate-50 hover:bg-emerald-50 text-slate-700 hover:text-emerald-800 border-slate-200' : 'bg-white text-slate-400 border-slate-200/80 hover:text-slate-600') }}"
                            title="{{ $slotHasMedia ? $slotInfo['media']->name : 'Belum ada plot terdaftar di laci ini' }}"
                        >
                            <span class="w-1.5 h-1.5 rounded-full {{ $isSlotActive ? 'bg-emerald-300' : ($slotHasMedia ? 'bg-emerald-500' : 'bg-slate-300') }}"></span>
                            <span>{{ $slotInfo['label'] }}</span>
                            @if($slotHasMedia && ! $isSlotActive)
                                <span class="text-[10px] font-normal text-slate-500 max-w-[90px] truncate hidden md:inline">· {{ $slotInfo['media']->name }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @if($media)
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <!-- Left: Plot Name, Soil Type & Target Bounds -->
                <div class="space-y-1.5 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider {{ $resolutionMode === 'session' ? 'text-indigo-700' : 'text-slate-500' }}">
                            <i data-lucide="sprout" class="w-3.5 h-3.5 {{ $resolutionMode === 'session' ? 'text-indigo-600' : 'text-emerald-600' }}"></i>
                            <span>{{ $resolutionMode === 'session' ? 'Plot Khusus Sesi Aktif' : ($resolutionMode === 'device_cycle' ? 'Plot Siklus Alat' : 'Plot Media Aktif') }}</span>
                        </span>
                        @if($media->media_slot)
                            <span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-800 border border-sky-200 text-[10px] font-bold uppercase">
                                Media {{ $media->media_slot }}
                            </span>
                        @endif
                        <span class="text-slate-300">·</span>
                        <span class="text-xs font-bold text-slate-900">{{ $media->name }}</span>

                        @if($totalPlots > 1)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-600 border border-slate-200 tabular-nums">
                                +{{ $totalPlots - 1 }} plot lain
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 flex-wrap text-xs">
                        @if($media->soilType)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold {{ $media->soilType->is_global ? 'bg-emerald-50 text-emerald-800 border border-emerald-200/80' : 'bg-indigo-50 text-indigo-800 border border-indigo-200/80' }}">
                                <i data-lucide="{{ $media->soilType->is_global ? 'shield-check' : 'flask-conical' }}" class="w-3 h-3"></i>
                                <span>{{ $media->soilType->name }}</span>
                            </span>

                            @if($media->soilType->ideal_ph_min !== null || $media->soilType->ideal_moisture_min !== null || $media->soilType->ideal_ec_min !== null)
                                <span class="text-[11px] text-slate-500 font-tabular">
                                    Target Tanah:
                                    @if($media->soilType->ideal_ph_min !== null && $media->soilType->ideal_ph_max !== null)
                                        pH {{ number_format((float) $media->soilType->ideal_ph_min, 1) }}–{{ number_format((float) $media->soilType->ideal_ph_max, 1) }}
                                    @endif
                                    @if($media->soilType->ideal_moisture_min !== null && $media->soilType->ideal_moisture_max !== null)
                                        · Lengas {{ number_format((float) $media->soilType->ideal_moisture_min, 0) }}–{{ number_format((float) $media->soilType->ideal_moisture_max, 0) }}%
                                    @endif
                                    @if($media->soilType->ideal_ec_min !== null && $media->soilType->ideal_ec_max !== null)
                                        · EC {{ number_format((float) $media->soilType->ideal_ec_min, 0) }}–{{ number_format((float) $media->soilType->ideal_ec_max, 0) }} µS
                                    @endif
                                </span>
                            @endif
                        @else
                            <span class="text-[11px] text-slate-400 italic">Tanpa acuan substrat tanah spesifik</span>
                        @endif

                        @php
                            $growthProgress = $media ? app(\App\Services\PlantConditionEvaluator::class)->resolveGrowthProgress($media, $media->school_id) : null;
                        @endphp
                        @if($growthProgress)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold font-tabular border {{ $growthProgress['is_harvest_ready'] ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-sky-50 text-sky-800 border-sky-200' }}">
                                <span>HST {{ $growthProgress['hst'] }}{{ $growthProgress['growing_days'] ? '/' . $growthProgress['growing_days'] . ' hr' : ' hr' }}</span>
                                @if($growthProgress['is_harvest_ready'])
                                    <span>· Siap Panen</span>
                                @endif
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Right: Quick Cross-Navigation Links -->
                <div class="flex items-center gap-2 flex-wrap shrink-0">
                    @if($context === 'monitoring' && ! $isSiswa)
                        <a
                            href="{{ route('analytics.index', $sensorQueryParams) }}"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-semibold transition-colors"
                        >
                            <i data-lucide="line-chart" class="w-3.5 h-3.5 text-emerald-600"></i>
                            <span>Analitik Agronomi</span>
                        </a>
                    @elseif($context === 'analytics')
                        <a
                            href="{{ route('iot.index', $sensorQueryParams) }}"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-semibold transition-colors"
                        >
                            <i data-lucide="gauge" class="w-3.5 h-3.5 text-emerald-600"></i>
                            <span>Monitoring Live</span>
                        </a>
                    @endif

                    @if($canManageMedia)
                        <a
                            href="{{ route('media.edit', $media->id) }}"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-emerald-50 hover:border-emerald-300 hover:text-emerald-800 text-slate-700 text-[11px] font-semibold transition-colors"
                            title="Ubah tanaman atau jenis tanah pada plot ini"
                        >
                            <i data-lucide="pencil" class="w-3 h-3"></i>
                            <span>Edit Plot</span>
                        </a>
                        <a
                            href="{{ route('media.index', $mediaFilterParams) }}"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 text-[11px] font-semibold transition-colors"
                        >
                            <span>Media Tanam</span>
                            <i data-lucide="arrow-right" class="w-3 h-3"></i>
                        </a>
                    @endif
                </div>
            </div>

            <!-- Live Crop Suitability Badges -->
            @if(!empty($evaluations))
                <div class="pt-2.5 border-t border-slate-100 flex items-center gap-2 flex-wrap">
                    <span class="text-[11px] font-semibold text-slate-500 mr-1">Komoditas &amp; Status Aktual:</span>
                    @foreach($evaluations as $eval)
                        @php
                            $st = $eval['status'] ?? 'pending';
                            $pillStyle = match ($st) {
                                'optimal' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
                                'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
                                'critical' => 'bg-rose-50 border-rose-200 text-rose-900',
                                default => 'bg-slate-50 border-slate-200 text-slate-700',
                            };
                            $dotStyle = match ($st) {
                                'optimal' => 'bg-emerald-500',
                                'warning' => 'bg-amber-500',
                                'critical' => 'bg-rose-500',
                                default => 'bg-slate-400',
                            };
                            $stLabel = match ($st) {
                                'optimal' => 'Optimal',
                                'warning' => 'Perhatian',
                                'critical' => 'Kritis',
                                default => 'Menunggu Sensor',
                            };
                        @endphp
                        <span
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-medium {{ $pillStyle }}"
                            title="{{ $eval['kondisi'] ?? '' }}"
                        >
                            <span class="w-1.5 h-1.5 rounded-full {{ $dotStyle }}"></span>
                            <span class="font-semibold">{{ $eval['tanaman'] ?? 'Tanaman' }}</span>
                            <span class="text-[10px] opacity-75">· {{ $stLabel }}</span>
                        </span>
                    @endforeach
                </div>
            @endif
        @else
            <!-- Honest Empty State when no Media plot is linked to this Trainer Kit -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                <div class="flex items-center gap-2 text-slate-500">
                    <i data-lucide="sprout" class="w-4 h-4 text-slate-400 shrink-0"></i>
                    <span>Belum ada plot <strong class="text-slate-700 font-semibold">Media Tanam</strong> (tanah &amp; komoditas) yang terhubung ke stasiun <span class="font-mono font-semibold text-slate-700">{{ $device->code }}</span>.</span>
                </div>

                @if($canManageMedia)
                    <a
                        href="{{ route('media.create', $mediaFilterParams) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold shadow-2xs transition-colors shrink-0 self-start sm:self-auto"
                    >
                        <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i>
                        <span>Hubungkan Plot Media</span>
                    </a>
                @endif
            </div>
        @endif
    </div>
@endif
