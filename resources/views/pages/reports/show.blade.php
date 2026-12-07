@extends('layouts.app')

@section('content')
@php
    $module = $report->module;
    $student = $report->user;
    $profile = $student?->profile;
    $studentClass = $profile?->classroom?->name ?? $profile?->class_grade ?? 'Kelas ATPH';
    $snap = $report->telemetry_snapshot ?? [];
    $hasTelemetry = ! empty($snap) && (
        ($snap['has_telemetry'] ?? null) === true
        || (! array_key_exists('has_telemetry', $snap) && (isset($snap['ph']) || isset($snap['moisture']) || isset($snap['humidity']) || isset($snap['ec'])))
    );
    $moistureVal = $snap['moisture'] ?? $snap['humidity'] ?? null;
    $provenance = $snap['provenance'] ?? null;
    $provenanceMeta = match ($provenance) {
        'hardware' => ['label' => 'Hardware', 'classes' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'simulation' => ['label' => 'Simulasi', 'classes' => 'bg-indigo-50 text-indigo-700 border-indigo-200'],
        'fixture' => ['label' => 'Fixture', 'classes' => 'bg-slate-100 text-slate-700 border-slate-200'],
        default => null,
    };

    $submittedAt = $report->latestAttempt?->submitted_at ?? $report->created_at;
    $submittedWib = $submittedAt ? $submittedAt->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i') : '—';
    $snapshotRecordedAt = ! empty($snap['recorded_at'])
        ? \Carbon\Carbon::parse($snap['recorded_at'])->timezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB'
        : null;

    $backUrl = route('reports.index', array_filter([
        'school_id' => ! empty($isSuperuser) && ! empty($selectedSchoolId) ? $selectedSchoolId : null,
    ]));

    $rubricAspects = $module?->rubric ?? [];
    $initialScores = [];
    foreach ($rubricAspects as $aspect) {
        $aid = $aspect['id'] ?? '';
        if ($aid !== '') {
            $initialScores[$aid] = (int) old('rubric_scores.' . $aid, $report->rubric_scores[$aid] ?? 3);
        }
    }
    $rubricMetaForAlpine = collect($rubricAspects)->map(fn ($a) => [
        'id' => $a['id'] ?? '',
        'weight' => (float) ($a['weight'] ?? 0),
    ])->values();
@endphp

<div class="space-y-6">
    <!-- Header -->
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end justify-between border-b border-slate-200/80 pb-4">
        <div class="min-w-0 space-y-1">
            <x-breadcrumb :items="[
                ['label' => \App\Support\BreadcrumbGroup::for('academic')],
                ['label' => 'Laporan Praktikum', 'url' => $backUrl],
                ['label' => 'Detail Laporan'],
            ]" />
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-page-title text-slate-900">
                    #{{ $module?->meeting_number ?? '—' }} {{ $module?->title ?? 'Modul Praktikum' }}
                </h1>
                @if($report->status === 'graded')
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>Selesai Dinilai
                    </span>
                @elseif($report->status === 'submitted')
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>Menunggu Review
                    </span>
                @elseif($report->status === 'revision')
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>Perlu Revisi
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>Draft
                    </span>
                @endif
            </div>
            <p class="text-supporting text-slate-500">
                <span class="font-semibold text-slate-700">{{ $student?->name ?? 'Siswa Praktikan' }}</span>
                · NIS <span class="font-tabular text-slate-700">{{ $profile?->identifier_number ?? '—' }}</span>
                · {{ $studentClass }}
                · Dikumpulkan <span class="font-tabular">{{ $submittedWib }} WIB</span>
                (Percobaan ke-<span class="font-tabular">{{ $report->attempt_count ?? 1 }}</span>)
            </p>
        </div>

        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <a
                href="{{ $backUrl }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition-colors"
            >
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Kembali ke Daftar</span>
            </a>

            @if($module)
                <a
                    href="{{ route('modules.show', ['id' => $module->id, 'tab' => $isEvaluator ? 'rubric' : 'lks']) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition-colors"
                >
                    <i data-lucide="book-open" class="w-4 h-4 text-emerald-700"></i>
                    <span>Buka Modul</span>
                </a>
            @endif
        </div>
    </header>

    @if(session('success'))
        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-medium flex items-center gap-2">
            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-xs space-y-1">
            <div class="font-semibold">Terdapat kesalahan pada input penilaian:</div>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left Column: Telemetry Evidence, LKS Answers, Attempt History -->
        <div class="lg:col-span-7 space-y-6">
            <!-- 1. Telemetry Snapshot Evidence -->
            <section class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 flex items-center gap-2">
                            <i data-lucide="cpu" class="w-4 h-4 text-emerald-700"></i>
                            <span>Bukti Snapshot Telemetri Sensor 7-in-1</span>
                        </h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            @if($report->device)
                                Unit <span class="font-tabular font-semibold text-slate-700">{{ $report->device->code }}</span>
                            @else
                                Tanpa alokasi unit Trainer Kit
                            @endif
                            @if($report->schedule)
                                · Sesi {{ $report->schedule->activity_date?->format('d/m/Y') }}
                                @if($report->schedule->start_time && $report->schedule->end_time)
                                    ({{ substr($report->schedule->start_time, 0, 5) }}–{{ substr($report->schedule->end_time, 0, 5) }} WIB)
                                @endif
                            @endif
                        </p>
                    </div>

                    <div class="flex items-center gap-2 flex-wrap">
                        @if($hasTelemetry && $provenanceMeta)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold border {{ $provenanceMeta['classes'] }}">
                                {{ $provenanceMeta['label'] }}
                            </span>
                        @endif

                        @php
                            $sessionDeviceId = $report->schedule?->device_id ?? $report->device_id;
                            $sessionDate = $report->schedule?->activity_date?->format('Y-m-d');
                        @endphp
                        @if($report->schedule && $sessionDeviceId && $sessionDate)
                            <a
                                href="{{ route('telemetry.history', array_filter([
                                    'school_id' => ! empty($isSuperuser) && ! empty($selectedSchoolId) ? $selectedSchoolId : null,
                                    'device_id' => $sessionDeviceId,
                                    'start_date' => $sessionDate,
                                    'end_date' => $sessionDate,
                                    'start_time' => $report->schedule->start_time ? substr($report->schedule->start_time, 0, 5) : null,
                                    'end_time' => $report->schedule->end_time ? substr($report->schedule->end_time, 0, 5) : null,
                                ])) }}"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-50 hover:bg-emerald-50 text-slate-700 hover:text-emerald-800 border border-slate-200 text-[11px] font-semibold transition-colors"
                            >
                                <i data-lucide="activity" class="w-3.5 h-3.5 text-emerald-600"></i>
                                <span>Log Telemetri Sesi</span>
                            </a>
                        @endif
                    </div>
                </div>

                @if($hasTelemetry)
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        @php
                            $sensorTiles = [
                                ['label' => 'pH Tanah', 'value' => $snap['ph'] ?? null, 'unit' => 'pH'],
                                ['label' => 'Lengas / Moisture', 'value' => $moistureVal, 'unit' => '%'],
                                ['label' => 'EC / Salinitas', 'value' => $snap['ec'] ?? null, 'unit' => 'µS/cm'],
                                ['label' => 'Suhu Media', 'value' => $snap['temperature'] ?? null, 'unit' => '°C'],
                                ['label' => 'Nitrogen (N)', 'value' => $snap['nitrogen'] ?? null, 'unit' => 'mg/kg'],
                                ['label' => 'Fosfor (P)', 'value' => $snap['phosphorus'] ?? null, 'unit' => 'mg/kg'],
                                ['label' => 'Kalium (K)', 'value' => $snap['potassium'] ?? null, 'unit' => 'mg/kg'],
                            ];
                        @endphp
                        @foreach($sensorTiles as $tile)
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                                <div class="text-[11px] font-medium text-slate-500">{{ $tile['label'] }}</div>
                                <div class="text-base font-semibold text-slate-900 font-tabular mt-0.5">
                                    @if($tile['value'] !== null)
                                        {{ $tile['value'] }} <span class="text-[10px] font-normal text-slate-500">{{ $tile['unit'] }}</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @if($snapshotRecordedAt)
                        <div class="text-[11px] text-slate-500">
                            Waktu rekam sensor: <span class="font-tabular text-slate-700">{{ $snapshotRecordedAt }}</span>
                        </div>
                    @endif
                @else
                    <div class="p-4 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-xs text-slate-500 flex items-center gap-2.5">
                        <i data-lucide="info" class="w-4 h-4 text-slate-400 shrink-0"></i>
                        <span>{{ $snap['message'] ?? 'Tidak ada snapshot telemetri sensor pada pengumpulan ini.' }}</span>
                    </div>
                @endif
            </section>

            <!-- 2. LKS Answers & Observation Notes -->
            <section class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs space-y-4">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900 flex items-center gap-2">
                        <i data-lucide="clipboard-list" class="w-4 h-4 text-emerald-700"></i>
                        <span>Jawaban Lembar Kerja Siswa (LKS)</span>
                    </h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">Jawaban evaluasi dan catatan observasi lapangan praktikan</p>
                </div>

                @php
                    $questions = $module?->lks_questions ?? [];
                    $answers = $report->lks_answers ?? [];
                    $mappedQuestionIds = collect($questions)->pluck('id')->filter()->all();
                    $extraAnswers = collect($answers)->reject(fn ($v, $k) => in_array($k, $mappedQuestionIds, true));
                @endphp

                @if(empty($questions) && empty($answers))
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70 text-xs text-slate-500 italic">
                        Belum ada jawaban LKS yang tercatat.
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach($questions as $q)
                            @php
                                $qId = $q['id'] ?? null;
                                $ans = $qId !== null ? ($answers[$qId] ?? null) : null;
                            @endphp
                            <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70 space-y-1.5">
                                <div class="text-xs font-semibold text-slate-800">
                                    {{ $loop->iteration }}. {{ $q['question'] ?? 'Pertanyaan LKS' }}
                                </div>
                                <div class="text-xs text-slate-700 leading-relaxed whitespace-pre-line pl-3 border-l-2 border-emerald-600">
                                    {{ $ans !== null && $ans !== '' ? $ans : '—' }}
                                </div>
                            </div>
                        @endforeach

                        @foreach($extraAnswers as $key => $val)
                            <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70 space-y-1">
                                <div class="text-[11px] font-semibold text-slate-600 font-tabular">{{ $key }}</div>
                                <div class="text-xs text-slate-700 whitespace-pre-line pl-3 border-l-2 border-slate-300">
                                    {{ is_array($val) ? json_encode($val, JSON_UNESCAPED_UNICODE) : ($val ?: '—') }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($report->observation_notes)
                    <div class="p-3.5 rounded-xl bg-emerald-50/50 border border-emerald-200/70 space-y-1">
                        <div class="text-[11px] font-semibold text-emerald-900">Catatan Pengamatan Siswa</div>
                        <p class="text-xs text-slate-700 whitespace-pre-line">{{ $report->observation_notes }}</p>
                    </div>
                @endif

                @if($report->revision_notes)
                    <div class="p-3.5 rounded-xl bg-amber-50/60 border border-amber-200/70 space-y-1">
                        <div class="text-[11px] font-semibold text-amber-900">Catatan Perbaikan dari Siswa</div>
                        <p class="text-xs text-slate-700 whitespace-pre-line">{{ $report->revision_notes }}</p>
                    </div>
                @endif
            </section>

            <!-- 3. Attempt History -->
            <section class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs space-y-4">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900 flex items-center gap-2">
                        <i data-lucide="history" class="w-4 h-4 text-slate-600"></i>
                        <span>Riwayat Pengumpulan ({{ $report->attempts->count() }})</span>
                    </h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">Arsip permanen setiap percobaan pengumpulan LKS siswa</p>
                </div>

                @if($report->attempts->isEmpty())
                    <p class="text-xs text-slate-400 italic">
                        Belum ada log percobaan terpisah; data saat ini tersimpan pada laporan utama.
                    </p>
                @else
                    <div class="space-y-2.5">
                        @foreach($report->attempts->sortByDesc('attempt_number') as $attempt)
                            @php
                                $aSnap = $attempt->telemetry_snapshot ?? [];
                                $aTime = $attempt->submitted_at
                                    ? $attempt->submitted_at->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB'
                                    : '—';
                            @endphp
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                <div class="space-y-0.5">
                                    <div class="font-semibold text-slate-800">
                                        Percobaan ke-{{ $attempt->attempt_number }}
                                        @if($attempt->device)
                                            <span class="font-tabular text-[11px] font-normal text-slate-500">· {{ $attempt->device->code }}</span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-slate-500 font-tabular">{{ $aTime }}</div>
                                </div>
                                <div class="text-[11px] font-tabular text-slate-600">
                                    @if(! empty($aSnap['has_telemetry']))
                                        pH: {{ $aSnap['ph'] ?? '-' }} · Lengas: {{ $aSnap['humidity'] ?? $aSnap['moisture'] ?? '-' }}% · EC: {{ $aSnap['ec'] ?? '-' }}
                                    @else
                                        <span class="italic font-sans text-slate-400">Tanpa snapshot</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <!-- Right Column: Grading / Revision Actions (Evaluator) or Grade Summary (Student) -->
        <div class="lg:col-span-5 space-y-6">
            @if($isEvaluator)
                <!-- Rubric Grading Form -->
                <section
                    x-data="{
                        scores: @js($initialScores),
                        aspects: @js($rubricMetaForAlpine),
                        get previewGrade() {
                            if (! this.aspects.length) return 80;
                            let totalWeight = 0;
                            let sum = 0;
                            const pctMap = { 4: 100, 3: 85, 2: 75, 1: 60 };
                            for (const a of this.aspects) {
                                const w = Number(a.weight || 0);
                                totalWeight += w;
                                const s = Number(this.scores[a.id] || 2);
                                sum += (pctMap[s] ?? 75) * (w / 100);
                            }
                            return totalWeight > 0 ? Math.round(sum * 10) / 10 : 80;
                        }
                    }"
                    class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs space-y-4"
                >
                    <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900">Penilaian Rubrik 4-Skala</h2>
                            <p class="text-[11px] text-slate-500 mt-0.5">Skor aspek berbobot sesuai standar Kurikulum Merdeka</p>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                                {{ $report->final_grade !== null ? 'Nilai Tersimpan / Pratinjau' : 'Pratinjau Nilai' }}
                            </div>
                            <div class="text-xl font-bold text-emerald-700 font-tabular">
                                <span x-text="previewGrade"></span><span class="text-xs text-slate-400 font-normal">/100</span>
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('reports.grade', $report->id) }}" class="space-y-4">
                        @csrf

                        @forelse($rubricAspects as $aspect)
                            @php
                                $aid = $aspect['id'] ?? ('aspect_' . $loop->index);
                            @endphp
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <label for="rubric_{{ $aid }}" class="text-xs font-semibold text-slate-800">
                                        {{ $aspect['name'] ?? 'Aspek Penilaian' }}
                                    </label>
                                    <span class="text-[10px] font-semibold font-tabular px-1.5 py-0.5 rounded bg-white border border-slate-200 text-slate-600">
                                        Bobot {{ $aspect['weight'] ?? 0 }}%
                                    </span>
                                </div>

                                <select
                                    id="rubric_{{ $aid }}"
                                    name="rubric_scores[{{ $aid }}]"
                                    x-model.number="scores['{{ $aid }}']"
                                    class="w-full text-xs px-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-600 cursor-pointer"
                                >
                                    <option value="4">4 — Sangat Kompeten (100%)</option>
                                    <option value="3">3 — Kompeten (85%)</option>
                                    <option value="2">2 — Cukup Kompeten (75%)</option>
                                    <option value="1">1 — Belum Kompeten (60%)</option>
                                </select>

                                @if(! empty($aspect['criteria']))
                                    <div class="text-[11px] text-slate-500 space-y-0.5 pt-0.5">
                                        <div x-show="scores['{{ $aid }}'] == 4"><strong>Kriteria 4:</strong> {{ $aspect['criteria']['score4'] ?? '—' }}</div>
                                        <div x-show="scores['{{ $aid }}'] == 3"><strong>Kriteria 3:</strong> {{ $aspect['criteria']['score3'] ?? '—' }}</div>
                                        <div x-show="scores['{{ $aid }}'] == 2"><strong>Kriteria 2:</strong> {{ $aspect['criteria']['score2'] ?? '—' }}</div>
                                        <div x-show="scores['{{ $aid }}'] == 1"><strong>Kriteria 1:</strong> {{ $aspect['criteria']['score1'] ?? '—' }}</div>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <input type="hidden" name="rubric_scores[_default]" value="3">
                            <p class="text-xs text-slate-500 italic">Modul ini belum mendefinisikan aspek rubrik kustom; nilai default 80 akan digunakan.</p>
                        @endforelse

                        <div>
                            <label for="teacher_feedback" class="block text-xs font-semibold text-slate-700 mb-1">
                                Umpan Balik Guru Pembimbing
                            </label>
                            <textarea
                                id="teacher_feedback"
                                name="teacher_feedback"
                                rows="3"
                                placeholder="Tuliskan catatan apresiasi atau poin perbaikan untuk praktikan..."
                                class="w-full text-xs p-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-600"
                            >{{ old('teacher_feedback', $report->teacher_feedback) }}</textarea>
                        </div>

                        @if($report->gradeHistory->isNotEmpty() || $report->status === 'graded')
                            <div>
                                <label for="adjustment_reason" class="block text-xs font-semibold text-slate-700 mb-1">
                                    Alasan Penyesuaian Nilai <span class="font-normal text-slate-400">(opsional)</span>
                                </label>
                                <input
                                    type="text"
                                    id="adjustment_reason"
                                    name="adjustment_reason"
                                    value="{{ old('adjustment_reason') }}"
                                    placeholder="Misal: Penilaian ulang setelah revisi LKS"
                                    class="w-full text-xs px-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-600"
                                >
                            </div>
                        @endif

                        <button
                            type="submit"
                            class="w-full py-2.5 px-4 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white text-xs font-semibold shadow-2xs transition-colors cursor-pointer"
                        >
                            {{ $report->status === 'graded' ? 'Perbarui Nilai Rubrik' : 'Simpan Nilai & Selesaikan Penilaian' }}
                        </button>
                    </form>
                </section>

                <!-- Request Revision Form -->
                <section class="p-5 rounded-2xl bg-white border border-rose-200/80 shadow-2xs space-y-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 flex items-center gap-2">
                            <i data-lucide="rotate-ccw" class="w-4 h-4 text-rose-600"></i>
                            <span>Minta Revisi LKS</span>
                        </h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Membuka kembali status laporan menjadi <span class="font-semibold text-rose-700">Perlu Revisi</span> agar siswa dapat memperbaiki dan mengirim ulang jawaban.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('reports.request-revision', $report->id) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label for="instructions" class="block text-xs font-semibold text-slate-700 mb-1">
                                Instruksi Revisi untuk Siswa <span class="text-rose-600">*</span>
                            </label>
                            <textarea
                                id="instructions"
                                name="instructions"
                                rows="2"
                                required
                                placeholder="Jelaskan bagian LKS atau pengamatan yang perlu dilengkapi siswa..."
                                class="w-full text-xs p-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-rose-500"
                            >{{ old('instructions') }}</textarea>
                        </div>
                        <button
                            type="submit"
                            class="w-full py-2 px-4 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold transition-colors cursor-pointer"
                        >
                            Kirim Permintaan Revisi
                        </button>
                    </form>
                </section>
            @else
                <!-- Student Grade & Feedback Summary -->
                <section class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900">Hasil Penilaian &amp; Feedback</h2>
                            <p class="text-[11px] text-slate-500 mt-0.5">Evaluasi dari guru pembimbing</p>
                        </div>
                        @if($report->final_grade !== null)
                            <div class="text-2xl font-bold text-emerald-700 font-tabular">
                                {{ number_format($report->final_grade, 1) }}<span class="text-xs text-slate-400 font-normal">/100</span>
                            </div>
                        @else
                            <span class="text-xs font-medium text-slate-400">Belum dinilai</span>
                        @endif
                    </div>

                    @if($report->status === 'revision')
                        <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 space-y-2">
                            <div class="text-xs font-semibold text-rose-900 flex items-center gap-1.5">
                                <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600"></i>
                                <span>Laporan Perlu Diperbaiki</span>
                            </div>
                            <p class="text-xs text-rose-800">
                                {{ $report->teacher_feedback ?: 'Silakan perbaiki jawaban LKS Anda sesuai arahan guru pembimbing.' }}
                            </p>
                            @if($module)
                                <a
                                    href="{{ route('modules.show', ['id' => $module->id, 'tab' => 'lks']) }}"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold transition-colors"
                                >
                                    <span>Perbaiki &amp; Kirim Ulang LKS</span>
                                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                </a>
                            @endif
                        </div>
                    @elseif($report->teacher_feedback)
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70 space-y-1">
                            <div class="text-[11px] font-semibold text-slate-700">Catatan Guru Pembimbing</div>
                            <p class="text-xs text-slate-700 whitespace-pre-line">{{ $report->teacher_feedback }}</p>
                        </div>
                    @endif

                    @if(! empty($rubricAspects) && ! empty($report->rubric_scores))
                        <div class="space-y-2">
                            <div class="text-xs font-semibold text-slate-800">Rincian Skor Rubrik</div>
                            @foreach($rubricAspects as $aspect)
                                @php
                                    $aid = $aspect['id'] ?? '';
                                    $scoreVal = $report->rubric_scores[$aid] ?? null;
                                    $scoreLabel = match ((int) $scoreVal) {
                                        4 => '4 — Sangat Kompeten',
                                        3 => '3 — Kompeten',
                                        2 => '2 — Cukup',
                                        1 => '1 — Belum Kompeten',
                                        default => '—',
                                    };
                                @endphp
                                <div class="flex items-center justify-between gap-2 p-2.5 rounded-lg bg-slate-50 border border-slate-200/70 text-xs">
                                    <span class="text-slate-700 font-medium">{{ $aspect['name'] ?? 'Aspek' }} ({{ $aspect['weight'] ?? 0 }}%)</span>
                                    <span class="font-semibold text-slate-900 font-tabular">{{ $scoreLabel }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endif

            <!-- Grade History Audit Trail -->
            <section class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs space-y-3">
                <h2 class="text-sm font-semibold text-slate-900 flex items-center gap-2">
                    <i data-lucide="shield-check" class="w-4 h-4 text-emerald-700"></i>
                    <span>Riwayat Penilaian ({{ $report->gradeHistory->count() }})</span>
                </h2>

                @if($report->gradeHistory->isEmpty())
                    <p class="text-xs text-slate-400 italic">Belum ada catatan penilaian untuk laporan ini.</p>
                @else
                    <div class="space-y-2.5">
                        @foreach($report->gradeHistory as $gh)
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70 space-y-1 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-slate-800">
                                        {{ $gh->transition === 'initial_grade' ? 'Penilaian Awal' : 'Penilaian Revisi' }}
                                    </span>
                                    <span class="font-bold text-emerald-700 font-tabular">
                                        {{ number_format($gh->final_grade, 1) }}/100
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-500">
                                    Oleh {{ $gh->teacher?->name ?? 'Guru' }} ·
                                    <span class="font-tabular">
                                        {{ $gh->graded_at ? $gh->graded_at->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : '—' }}
                                    </span>
                                </div>
                                @if($gh->adjustment_reason)
                                    <div class="text-[11px] text-slate-600">
                                        <span class="font-semibold">Alasan:</span> {{ $gh->adjustment_reason }}
                                    </div>
                                @endif
                                @if($gh->teacher_feedback)
                                    <div class="text-[11px] text-slate-600 italic">"{{ $gh->teacher_feedback }}"</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
