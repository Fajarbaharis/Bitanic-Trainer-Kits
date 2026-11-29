@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Page Header (Unboxed, Bitanic Standard) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight font-sans">
                Media Tanam
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Pengelolaan plot, media, dan tanaman praktikum greenhouse ATPH 4.0
            </p>
        </div>

        @can('manage', \App\Models\Media::class)
            <div class="flex items-center gap-2.5 shrink-0">
                <a
                    href="{{ route('media.create', $isSuperuser && !empty($selectedSchoolId) ? ['school_id' => $selectedSchoolId] : []) }}"
                    class="px-4 py-2 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white text-xs font-semibold shadow-xs transition-colors flex items-center gap-2 cursor-pointer"
                >
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah Media Tanam</span>
                </a>
            </div>
        @endcan
    </div>

    <!-- Filter & Search Toolbar (Integrated with Turbo Frame) -->
    <turbo-frame id="media_table" target="_top" class="block space-y-4">
        <div class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col md:flex-row items-center justify-between gap-3">
            <form
                method="GET"
                action="{{ route('media.index') }}"
                data-turbo-frame="media_table"
                data-turbo-action="replace"
                class="w-full md:w-auto flex-1 flex flex-col sm:flex-row items-center gap-2"
            >
                @if($isSuperuser)
                    <div class="w-full sm:w-56">
                        <select
                            name="school_id"
                            onchange="this.form.requestSubmit()"
                            class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-700 focus:bg-white focus:ring-1 focus:ring-emerald-500 cursor-pointer"
                        >
                            <option value="">Semua Sekolah</option>
                            @foreach($schools as $sch)
                                <option value="{{ $sch->id }}" {{ (string) $selectedSchoolId === (string) $sch->id ? 'selected' : '' }}>
                                    {{ $sch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="w-full sm:w-52">
                    <select
                        name="device_id"
                        onchange="this.form.requestSubmit()"
                        class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-700 focus:bg-white focus:ring-1 focus:ring-emerald-500 cursor-pointer"
                    >
                        <option value="">Semua Stasiun IoT</option>
                        @foreach($devices as $dev)
                            <option value="{{ $dev->id }}" {{ (string) $deviceIdFilter === (string) $dev->id ? 'selected' : '' }}>
                                {{ $dev->code }} ({{ $dev->name }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="relative w-full sm:w-72">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        @input.debounce.400ms="$el.form.requestSubmit()"
                        placeholder="Cari plot atau tanaman..."
                        class="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:ring-1 focus:ring-emerald-500"
                    />
                </div>

                @if(!empty($scheduleIdFilter))
                    <input type="hidden" name="activity_schedule_id" value="{{ $scheduleIdFilter }}">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-[11px] font-semibold text-emerald-800 whitespace-nowrap">
                        <i data-lucide="calendar" class="w-3 h-3"></i>
                        <span>Filter Jadwal #{{ $scheduleIdFilter }}</span>
                    </span>
                @endif

                @if(!empty($search) || !empty($deviceIdFilter) || !empty($scheduleIdFilter) || ($isSuperuser && !empty($selectedSchoolId)))
                    <a
                        href="{{ route('media.index') }}"
                        data-turbo-frame="media_table"
                        data-turbo-action="replace"
                        class="text-xs text-slate-500 hover:text-slate-800 font-medium px-2 py-1.5 rounded-lg hover:bg-slate-100 transition-colors whitespace-nowrap"
                    >
                        Reset Filter
                    </a>
                @endif
            </form>

            <div class="text-xs text-slate-500 font-tabular shrink-0 self-end md:self-center">
                Total: <span class="font-bold text-slate-800">{{ $medias->total() }}</span> Plot Media
            </div>
        </div>

        <!-- Media Table Card -->
        <div class="bg-white border border-slate-200/80 rounded-2xl shadow-2xs overflow-hidden">
            @if($medias->isEmpty())
                <div class="py-16 px-6 text-center space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-100 flex items-center justify-center mx-auto text-emerald-700">
                        <i data-lucide="sprout" class="w-6 h-6"></i>
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-sm font-bold text-slate-800">Tidak ada plot media tanam</h3>
                        <p class="text-xs text-slate-500 max-w-md mx-auto">
                            @if(!empty($search) || !empty($deviceIdFilter) || !empty($scheduleIdFilter))
                                Tidak ada plot yang cocok dengan kriteria pencarian Anda. Coba atur ulang filter pencarian.
                            @else
                                Belum ada plot media tanam yang didaftarkan. Tambahkan plot untuk mengaitkan substrat media, tanaman, dan stasiun Trainer Kit IoT.
                            @endif
                        </p>
                    </div>
                    @can('manage', \App\Models\Media::class)
                        <div class="pt-2">
                            <a
                                href="{{ route('media.create', $isSuperuser && !empty($selectedSchoolId) ? ['school_id' => $selectedSchoolId] : []) }}"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer"
                            >
                                <i data-lucide="plus" class="w-4 h-4"></i>
                                <span>Tambah Plot Baru</span>
                            </a>
                        </div>
                    @endcan
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-700">
                        <thead class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold text-[11px] uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3.5">Plot &amp; Substrat Media</th>
                                @if($isSuperuser && empty($selectedSchoolId))
                                    <th class="px-5 py-3.5">Sekolah</th>
                                @endif
                                <th class="px-5 py-3.5">Stasiun Trainer Kit</th>
                                <th class="px-5 py-3.5">Tanaman Terdaftar</th>
                                <th class="px-5 py-3.5">Evaluasi Agronomi Sensor</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($medias as $media)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="px-5 py-4">
                                        <div class="font-bold text-slate-900 text-sm tracking-tight">{{ $media->name }}</div>
                                        @if($media->soilType)
                                            <div class="mt-1 flex items-center gap-1.5">
                                                @if($media->soilType->is_global)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200/80">
                                                        <i data-lucide="shield-check" class="w-3 h-3 text-emerald-600"></i>
                                                        {{ $media->soilType->name }}
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-indigo-50 text-indigo-800 border border-indigo-200/80">
                                                        <i data-lucide="flask-conical" class="w-3 h-3 text-indigo-600"></i>
                                                        {{ $media->soilType->name }}
                                                    </span>
                                                @endif
                                            </div>
                                        @else
                                            <div class="mt-1 text-[11px] text-slate-400 italic">Tanpa acuan spesifik tanah</div>
                                        @endif
                                        @if($media->activitySchedule)
                                            <div class="mt-1">
                                                <a
                                                    href="{{ route('schedules.index', $isSuperuser ? ['school_id' => $media->school_id] : []) }}"
                                                    data-turbo-frame="_top"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-sky-50 hover:bg-sky-100 text-sky-800 border border-sky-200/80 text-[10px] font-medium transition-colors"
                                                    title="Buka Jadwal Praktikum terkait"
                                                >
                                                    <i data-lucide="calendar" class="w-3 h-3 shrink-0"></i>
                                                    <span class="truncate max-w-[200px]">
                                                        {{ $media->activitySchedule->title }}{{ $media->activitySchedule->classroom ? ' · '.$media->activitySchedule->classroom->name : '' }}
                                                    </span>
                                                </a>
                                            </div>
                                        @endif
                                        <div class="text-[10px] text-slate-400 font-tabular mt-1">Dibuat: {{ $media->created_at?->translatedFormat('d M Y, H:i') ?? '—' }}</div>
                                    </td>

                                    @if($isSuperuser && empty($selectedSchoolId))
                                        <td class="px-5 py-4">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                                <i data-lucide="building-2" class="w-3 h-3 text-slate-500"></i>
                                                {{ $media->school?->name ?? 'Tenant Sekolah' }}
                                            </span>
                                        </td>
                                    @endif

                                    <td class="px-5 py-4">
                                        @if($media->device)
                                            <div class="space-y-1">
                                                <div class="flex items-center gap-1.5">
                                                    <span class="w-2 h-2 rounded-full {{ $media->device->is_active ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                                                    <span class="font-mono text-slate-900 font-bold text-xs">{{ $media->device->code }}</span>
                                                </div>
                                                <div class="text-[11px] text-slate-500">{{ $media->device->name }}</div>
                                                @if($media->device->bench_location)
                                                    <div class="text-[10px] text-slate-400">Meja: {{ $media->device->bench_location }}</div>
                                                @endif
                                                <div class="flex items-center gap-1.5 pt-0.5 flex-wrap">
                                                    <a
                                                        href="{{ route('iot.index', array_filter(['device_id' => $media->device_id, 'school_id' => $isSuperuser ? $media->school_id : null])) }}"
                                                        data-turbo-frame="_top"
                                                        class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-slate-100 hover:bg-emerald-50 text-slate-600 hover:text-emerald-800 border border-slate-200 hover:border-emerald-200 text-[10px] font-semibold transition-colors"
                                                        title="Buka Monitoring Sensor Live untuk unit ini"
                                                    >
                                                        <i data-lucide="gauge" class="w-2.5 h-2.5"></i>
                                                        <span>Monitoring</span>
                                                    </a>
                                                    <a
                                                        href="{{ route('analytics.index', array_filter(['device_id' => $media->device_id, 'school_id' => $isSuperuser ? $media->school_id : null])) }}"
                                                        data-turbo-frame="_top"
                                                        class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-slate-100 hover:bg-emerald-50 text-slate-600 hover:text-emerald-800 border border-slate-200 hover:border-emerald-200 text-[10px] font-semibold transition-colors"
                                                        title="Buka Analitik Agronomi untuk unit ini"
                                                    >
                                                        <i data-lucide="line-chart" class="w-2.5 h-2.5"></i>
                                                        <span>Analitik</span>
                                                    </a>
                                                </div>
                                            </div>
                                        @else
                                            <span class="text-slate-400 text-xs italic">Estimasi Standar (Tanpa IoT)</span>
                                        @endif
                                    </td>

                                    <td class="px-5 py-4">
                                        <div class="flex flex-wrap gap-1 max-w-xs">
                                            @forelse($media->plants ?? [] as $plant)
                                                <span class="px-2 py-0.5 rounded-lg text-[11px] font-medium bg-emerald-50 text-emerald-800 border border-emerald-200/60">
                                                    {{ $plant }}
                                                </span>
                                            @empty
                                                <span class="text-slate-400 text-xs">—</span>
                                            @endforelse
                                        </div>
                                    </td>

                                    <td class="px-5 py-4">
                                        @php
                                            $displayedConditions = $media->live_conditions ?? $media->plants_condition;
                                        @endphp
                                        @if(!empty($displayedConditions))
                                            <div class="space-y-1.5 max-w-sm">
                                                @foreach(array_slice($displayedConditions, 0, 2) as $condition)
                                                    @php
                                                        $evalStatus = $condition['status'] ?? 'pending';
                                                        $evalBadge = match ($evalStatus) {
                                                            'optimal' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
                                                            'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
                                                            'critical' => 'bg-rose-50 border-rose-200 text-rose-900',
                                                            default => 'bg-slate-50 border-slate-200 text-slate-700',
                                                        };
                                                        $evalDot = match ($evalStatus) {
                                                            'optimal' => 'bg-emerald-500',
                                                            'warning' => 'bg-amber-500',
                                                            'critical' => 'bg-rose-500',
                                                            default => 'bg-slate-400',
                                                        };
                                                    @endphp
                                                    <div class="text-[11px] p-2 rounded-xl border {{ $evalBadge }} leading-snug">
                                                        <div class="flex items-center gap-1.5 font-bold mb-0.5">
                                                            <span class="w-1.5 h-1.5 rounded-full {{ $evalDot }}"></span>
                                                            <span>{{ $condition['tanaman'] ?? 'Tanaman' }}</span>
                                                            <span class="text-[9px] font-normal opacity-75 uppercase tracking-wider font-mono">({{ $evalStatus }})</span>
                                                        </div>
                                                        <div class="opacity-90 line-clamp-2 text-[10px]">{{ $condition['kondisi'] ?? '—' }}</div>
                                                    </div>
                                                @endforeach
                                                @if(count($displayedConditions) > 2)
                                                    <span class="text-[10px] text-slate-400 font-medium block">+{{ count($displayedConditions) - 2 }} komoditas lainnya</span>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-slate-400 text-xs italic">Belum ada evaluasi</span>
                                        @endif
                                    </td>

                                    <td class="px-5 py-4 text-right">
                                        @can('manage', $media)
                                            <div class="flex items-center justify-end gap-1.5">
                                                <a
                                                    href="{{ route('media.edit', $media->id) }}"
                                                    class="p-2 rounded-xl border border-slate-200 bg-white text-slate-600 hover:text-emerald-700 hover:border-emerald-300 hover:bg-emerald-50/50 transition-colors shadow-2xs cursor-pointer"
                                                    title="Edit plot media tanam"
                                                >
                                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                                </a>

                                                <button
                                                    type="button"
                                                    @click="$dispatch('open-confirm-modal', {
                                                        actionUrl: '{{ route('media.destroy', $media->id) }}',
                                                        method: 'DELETE',
                                                        theme: 'danger',
                                                        countdown: 5,
                                                        title: 'Hapus Plot Media Tanam',
                                                        badge: 'Tindakan Permanen',
                                                        itemName: '{{ $media->name }}',
                                                        itemDetails: 'Plot media tanam ini akan dihapus secara permanen dari laboratorium sekolah.',
                                                        confirmText: 'Ya, Hapus Permanen Sekarang'
                                                    })"
                                                    class="p-2 rounded-xl border border-slate-200 bg-white text-slate-400 hover:text-rose-600 hover:border-rose-200 hover:bg-rose-50/50 transition-colors shadow-2xs cursor-pointer"
                                                    title="Hapus plot"
                                                    aria-label="Hapus {{ $media->name }}"
                                                >
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </div>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-slate-100">
                    <x-table-pagination :paginator="$medias" />
                </div>
            @endif
        </div>
    </turbo-frame>
</div>
@endsection
