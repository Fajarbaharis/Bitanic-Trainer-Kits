@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Unboxed Header & Contextual Toolbar matching approved Bitanic baseline -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight font-sans">
                Modul Praktikum
            </h1>
            <p class="text-xs text-slate-500">
                Materi dan panduan kegiatan praktikum pertanian presisi • 12 Modul Praktikum Pertanian Presisi & Modul Kustom Sekolah
            </p>
        </div>

        <div class="flex items-center gap-3 shrink-0 flex-wrap">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-white border border-slate-200/80 text-xs font-medium text-slate-700 shadow-2xs">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                <span class="tabular-nums">{{ $modules->count() }} Modul Praktikum</span>
                <span class="text-slate-300">•</span>
                <span class="tabular-nums">{{ round($modules->sum('duration_minutes') / 60) }} Jam Praktikum</span>
            </div>

            @can('create', App\Models\ModulePracticum::class)
                <a
                    href="{{ route('modules.create') }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-2xs transition-colors"
                >
                    <i data-lucide="plus-circle" class="w-4 h-4"></i>
                    <span>Tambah Modul Kustom</span>
                </a>
            @endcan

            @if(Auth::check() && (Auth::user()->isGuru() || Auth::user()->isSuperuser() || Auth::user()->isAdmin()))
                <a
                    href="{{ url('/reports') }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition-colors"
                >
                    <i data-lucide="file-check" class="w-4 h-4 text-slate-500"></i>
                    <span>Laporan Praktikum Siswa</span>
                </a>
            @endif
        </div>
    </div>

    <!-- Filter Bar & School Scoping -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3 bg-white rounded-2xl border border-slate-200/80 shadow-2xs">
        <!-- Filter Tabs -->
        <div class="inline-flex items-center p-1 bg-slate-100/80 rounded-xl text-xs font-semibold text-slate-600">
            <a
                href="{{ route('modules.index', array_merge(request()->query(), ['type' => 'all'])) }}"
                class="px-3 py-1.5 rounded-lg transition-colors {{ ($typeFilter ?? 'all') === 'all' ? 'bg-white text-slate-900 shadow-2xs' : 'hover:text-slate-900' }}"
            >
                Semua ({{ $modules->count() }})
            </a>
            <a
                href="{{ route('modules.index', array_merge(request()->query(), ['type' => 'global'])) }}"
                class="px-3 py-1.5 rounded-lg transition-colors {{ ($typeFilter ?? '') === 'global' ? 'bg-white text-slate-900 shadow-2xs' : 'hover:text-slate-900' }}"
            >
                Kurikulum Standar (12 Inti)
            </a>
            <a
                href="{{ route('modules.index', array_merge(request()->query(), ['type' => 'custom'])) }}"
                class="px-3 py-1.5 rounded-lg transition-colors {{ ($typeFilter ?? '') === 'custom' ? 'bg-white text-slate-900 shadow-2xs' : 'hover:text-slate-900' }}"
            >
                Modul Kustom Sekolah
            </a>
        </div>

        @if(Auth::check() && Auth::user()->isSuperuser() && $schools->isNotEmpty())
            <form method="GET" action="{{ route('modules.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="type" value="{{ $typeFilter ?? 'all' }}">
                <label for="school_id" class="text-xs text-slate-500 font-medium">Filter Sekolah:</label>
                <select
                    name="school_id"
                    id="school_id"
                    onchange="this.form.requestSubmit()"
                    class="px-2.5 py-1.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:ring-1 focus:ring-emerald-500"
                >
                    <option value="">Semua Sekolah Mitra</option>
                    @foreach($schools as $sch)
                        <option value="{{ $sch->id }}" {{ request('school_id') == $sch->id ? 'selected' : '' }}>
                            {{ $sch->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    <!-- Session Feedback -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">
            <div class="flex items-center gap-2 font-semibold mb-1">
                <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0"></i>
                <span>Terdapat kesalahan:</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5 text-rose-700">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Modules Grid -->
    @if($modules->isEmpty())
        <div class="p-12 text-center bg-white rounded-2xl border border-slate-200/80 shadow-2xs space-y-3">
            <div class="w-12 h-12 mx-auto rounded-full bg-slate-100 flex items-center justify-center text-slate-400">
                <i data-lucide="book-open" class="w-6 h-6"></i>
            </div>
            <h3 class="text-sm font-semibold text-slate-900">Belum Ada Modul pada Kategori Ini</h3>
            <p class="text-xs text-slate-500 max-w-sm mx-auto">
                Tidak ada modul praktikum yang sesuai dengan filter yang dipilih. Silakan ubah filter atau tambahkan modul kustom baru.
            </p>
            @can('create', App\Models\ModulePracticum::class)
                <a
                    href="{{ route('modules.create') }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-2xs transition-colors"
                >
                    <i data-lucide="plus-circle" class="w-4 h-4"></i>
                    <span>Buat Modul Kustom Baru</span>
                </a>
            @endcan
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
            @foreach($modules as $module)
                @php
                    $report = $userReports->get($module->id);
                    $isCompleted = $report && $report->status === 'graded';
                    $isSubmitted = $report && $report->status === 'submitted';
                @endphp
                <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs hover:border-emerald-300 hover:shadow-xs transition-all flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <!-- Top Card Header: Sequence, Provenance & Subject Category -->
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div class="flex items-center gap-1.5">
                                <span class="text-xs font-semibold text-slate-500 tabular-nums">
                                    Modul {{ str_pad($module->meeting_number, 2, '0', STR_PAD_LEFT) }}
                                </span>
                                @if($module->isGlobal())
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200/60" title="Kurikulum Standar Bitanic Core">
                                        Standar
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200" title="Modul Kustom Milik {{ $module->school?->name ?? 'Sekolah' }}">
                                        Kustom: {{ Str::limit($module->school?->name ?? 'Sekolah', 15) }}
                                    </span>
                                @endif
                            </div>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-700">
                                {{ $module->badge }}
                            </span>
                        </div>

                        <!-- Title & Subtitle -->
                        <div class="space-y-1">
                            <h3 class="text-sm font-semibold text-slate-900 leading-snug line-clamp-2">
                                {{ $module->title }}
                            </h3>
                            <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed">
                                {{ $module->subtitle }}
                            </p>
                        </div>

                        <!-- Concise Learning Target Summary -->
                        <div class="p-3 rounded-xl bg-slate-50/75 border border-slate-100 text-xs text-slate-600 line-clamp-2 leading-relaxed">
                            <span class="font-medium text-slate-800">Capaian:</span> {{ $module->capaian_pembelajaran }}
                        </div>
                    </div>

                    <!-- Footer Card: Duration, Status, Action -->
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2 flex-wrap">
                        <div class="flex items-center gap-1.5 text-xs text-slate-500 tabular-nums font-normal">
                            <i data-lucide="clock" class="w-3.5 h-3.5 text-slate-400"></i>
                            <span>{{ $module->duration_minutes }} menit</span>
                        </div>

                        <div class="flex items-center gap-2">
                            @if($isCompleted)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200 tabular-nums">
                                    <i data-lucide="check" class="w-3 h-3"></i>
                                    <span>Nilai: {{ $report->final_grade }}</span>
                                </span>
                            @elseif($isSubmitted)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                    Menunggu Nilai
                                </span>
                            @endif

                            @can('clone', $module)
                                <form method="POST" action="{{ route('modules.clone', $module->id) }}" class="inline" onsubmit="return confirm('Duplikasi modul ini menjadi modul kustom untuk sekolah Anda?')">
                                    @csrf
                                    <button
                                        type="submit"
                                        title="Duplikasi ke Modul Kustom Sekolah"
                                        class="p-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-600 hover:text-emerald-700 transition-colors"
                                    >
                                        <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                                    </button>
                                </form>
                            @endcan

                            @can('update', $module)
                                <a
                                    href="{{ route('modules.edit', $module->id) }}"
                                    title="Edit Modul"
                                    class="p-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-600 hover:text-indigo-700 transition-colors"
                                >
                                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                </a>
                            @endcan

                            <a
                                href="{{ route('modules.show', $module->id) }}"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-2xs transition-colors shrink-0"
                            >
                                <span>Buka Modul</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
