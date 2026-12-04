<div class="space-y-4">
    @if($isSuperuser && $schools->isNotEmpty())
        <div class="p-3.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="text-xs text-slate-600">
                Filter tampilan unit Trainer Kit berdasarkan sekolah:
            </div>
            <form method="GET" action="{{ route('media.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="tab" value="placements">
                <select
                    name="school_id"
                    onchange="this.form.requestSubmit()"
                    class="px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-700 focus:bg-white focus:ring-1 focus:ring-emerald-500 cursor-pointer"
                >
                    <option value="">Semua Sekolah</option>
                    @foreach($schools as $sch)
                        <option value="{{ $sch->id }}" {{ (string) $selectedSchoolId === (string) $sch->id ? 'selected' : '' }}>
                            {{ $sch->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
    @endif

    @if($deviceCards->isEmpty())
        <div class="bg-white border border-slate-200/80 rounded-2xl shadow-2xs py-16 px-6 text-center space-y-3">
            <div class="w-12 h-12 rounded-2xl bg-slate-100 border border-slate-200 flex items-center justify-center mx-auto text-slate-500">
                <i data-lucide="cpu" class="w-6 h-6"></i>
            </div>
            <div class="space-y-1">
                <h3 class="text-sm font-bold text-slate-800">Belum ada unit Trainer Kit aktif</h3>
                <p class="text-xs text-slate-500 max-w-md mx-auto">
                    Tambahkan atau aktifkan unit Trainer Kit terlebih dahulu, atau kelola racikan media tanam di tab <strong>Daftar Media Tanam</strong>.
                </p>
            </div>
            <div class="pt-1">
                <button
                    type="button"
                    @click="switchTab('catalog')"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition-colors cursor-pointer"
                >
                    <span>Buka Daftar Media Tanam</span>
                </button>
            </div>
        </div>
    @else
        <div class="space-y-4">
            @foreach($deviceCards as $card)
                @php
                    /** @var \App\Models\Device $dev */
                    $dev = $card['device'];
                    $isOnline = $card['is_online'];
                    $filledSlots = $card['filled_slots'];
                    $latestReading = $dev->latestReading;
                @endphp
                <div class="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                    <!-- Device Card Header -->
                    <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-start sm:items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-xl {{ $isOnline ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-slate-100 border-slate-200 text-slate-500' }} border flex items-center justify-center shrink-0">
                                <i data-lucide="cpu" class="w-4 h-4"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-mono text-xs font-bold text-slate-900">{{ $dev->code }}</span>
                                    <span class="text-xs font-semibold text-slate-700 truncate">{{ $dev->name }}</span>
                                    @if($isOnline)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Online
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                            Offline
                                        </span>
                                    @endif
                                    @if($isSuperuser && empty($selectedSchoolId) && $dev->school)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            {{ $dev->school->name }}
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-500 flex flex-wrap items-center gap-x-2 gap-y-0.5 mt-0.5">
                                    <span>{{ $dev->bench_location ?: 'Lokasi laboratorium belum diatur' }}</span>
                                    <span>·</span>
                                    <span class="font-tabular">
                                        {{ $latestReading ? 'Telemetri terakhir: ' . $latestReading->recorded_at?->diffForHumans() : 'Belum ada telemetri sensor' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap shrink-0">
                            @if(!empty($card['active_sensor_slot']))
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-800 text-[11px] font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                    <span>Probe Sensor: Media {{ $card['active_sensor_slot'] }}</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-amber-200 bg-amber-50 text-amber-800 text-[11px] font-semibold" title="Pilih laci yang sedang ditancapi probe sensor 7-in-1">
                                    <i data-lucide="locate-fixed" class="w-3 h-3"></i>
                                    <span>Probe Belum Dipilih</span>
                                </span>
                            @endif
                            <span class="px-2.5 py-1 rounded-lg border text-[11px] font-semibold font-tabular {{ $filledSlots === 3 ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : ($filledSlots === 0 ? 'bg-slate-100 border-slate-200 text-slate-600' : 'bg-sky-50 border-sky-200 text-sky-800') }}">
                                {{ $filledSlots }}/3 Laci Terisi
                            </span>
                            <a
                                href="{{ route('iot.index', array_filter(['device_id' => $dev->id, 'media_slot' => $card['active_sensor_slot'], 'school_id' => $isSuperuser ? $dev->school_id : null])) }}"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-emerald-50 text-xs font-semibold text-slate-700 hover:text-emerald-800 transition-colors"
                            >
                                <i data-lucide="gauge" class="w-3.5 h-3.5"></i>
                                <span>Monitoring Unit</span>
                            </a>
                        </div>
                    </div>

                    <!-- 3 Physical Drawers Grid (Media 1 / 2 / 3) -->
                    <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
                        @foreach([1 => 'Laci Kiri', 2 => 'Laci Tengah', 3 => 'Laci Kanan'] as $slotNum => $slotPosition)
                            @php
                                $slotData = $card['slots'][$slotNum] ?? ['media' => null];
                                /** @var \App\Models\Media|null $slotMedia */
                                $slotMedia = $slotData['media'];
                                $status = $slotData['status'] ?? 'pending';
                                $statusMeta = match ($status) {
                                    'optimal' => ['label' => 'Optimal', 'badge' => 'bg-emerald-50 text-emerald-800 border-emerald-200', 'dot' => 'bg-emerald-500'],
                                    'warning' => ['label' => 'Perlu Perhatian', 'badge' => 'bg-amber-50 text-amber-800 border-amber-200', 'dot' => 'bg-amber-500'],
                                    'critical' => ['label' => 'Kritis', 'badge' => 'bg-rose-50 text-rose-800 border-rose-200', 'dot' => 'bg-rose-500'],
                                    default => ['label' => 'Menunggu Sensor', 'badge' => 'bg-slate-100 text-slate-600 border-slate-200', 'dot' => 'bg-slate-400'],
                                };
                                $assignPayload = [
                                    'device_id' => (int) $dev->id,
                                    'school_id' => (int) $dev->school_id,
                                    'device_code' => (string) $dev->code,
                                    'device_name' => (string) $dev->name,
                                    'media_slot' => $slotNum,
                                    'slot_title' => "Media {$slotNum} ({$slotPosition})",
                                    'current_media_id' => $slotMedia?->id ? (int) $slotMedia->id : null,
                                    'current_media_name' => $slotMedia?->name,
                                ];
                            @endphp

                            @php
                                $isSensorProbed = !empty($slotData['is_sensor_probed']);
                                $isLive = !empty($slotData['is_live']);
                            @endphp
                            <div class="rounded-xl border {{ $isSensorProbed ? 'border-emerald-400 ring-1 ring-emerald-500/20 bg-white' : ($slotMedia ? 'border-slate-200 bg-white' : 'border-dashed border-slate-300 bg-slate-50/60') }} p-4 flex flex-col justify-between gap-3">
                                <div class="space-y-2.5">
                                    <!-- Drawer Header -->
                                    <div class="flex items-center justify-between gap-2 flex-wrap">
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider {{ $slotMedia ? 'bg-sky-50 text-sky-800 border border-sky-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                                            <span>Media {{ $slotNum }}</span>
                                            <span class="font-normal opacity-75">· {{ $slotPosition }}</span>
                                        </span>

                                        @if($slotMedia)
                                            @if($isSensorProbed)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[10px] font-semibold {{ $statusMeta['badge'] }}">
                                                    <span class="w-1.5 h-1.5 rounded-full {{ $statusMeta['dot'] }}"></span>
                                                    <span>{{ $isLive ? 'Live · ' . $statusMeta['label'] : $statusMeta['label'] }}</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border border-slate-200 bg-slate-50 text-slate-500 text-[10px] font-medium" title="Probe sensor sedang tidak di laci ini; menampilkan status terakhir tersimpan">
                                                    <span>Standby · {{ $statusMeta['label'] }}</span>
                                                </span>
                                            @endif
                                        @else
                                            <span class="text-[10px] font-medium text-slate-400">Kosong</span>
                                        @endif
                                    </div>

                                    @if($slotMedia)
                                        <!-- Media Name & Substrate -->
                                        <div class="space-y-1">
                                            <h4 class="text-sm font-bold text-slate-900 leading-snug">
                                                {{ $slotMedia->name }}
                                            </h4>
                                            <p class="text-[11px] text-slate-500">
                                                Substrat: <span class="font-medium text-slate-700">{{ $slotMedia->soilType?->name ?? 'Acuan Standar Umum' }}</span>
                                            </p>
                                        </div>

                                        <!-- Primary Plant (1 tanaman utama) & HST -->
                                        <div class="pt-0.5 flex flex-wrap items-center gap-1.5">
                                            @if(!empty($slotData['primary_plant']))
                                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200/80 text-emerald-900 text-xs font-semibold">
                                                    <i data-lucide="sprout" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
                                                    <span>{{ $slotData['primary_plant'] }}</span>
                                                </div>
                                                @if(!empty($slotData['growth_progress']))
                                                    @php($gp = $slotData['growth_progress'])
                                                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg border text-[11px] font-semibold font-tabular {{ $gp['is_harvest_ready'] ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-sky-50 border-sky-200 text-sky-800' }}">
                                                        <span>HST {{ $gp['hst'] }}{{ $gp['growing_days'] ? '/' . $gp['growing_days'] . ' hr' : ' hr' }}</span>
                                                    </span>
                                                @endif
                                                @if(($slotData['plant_count'] ?? 0) > 1)
                                                    <span class="block w-full text-[10px] text-amber-700 mt-0.5">
                                                        +{{ $slotData['plant_count'] - 1 }} komoditas lama (edit media untuk menyederhanakan ke 1 tanaman)
                                                    </span>
                                                @endif
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-sky-50 border border-sky-200/80 text-sky-900 text-[11px] font-semibold">
                                                    <i data-lucide="layers" class="w-3.5 h-3.5 text-sky-600 shrink-0"></i>
                                                    <span>Uji Substrat (Tanpa Tanaman)</span>
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        <div class="py-4 text-center space-y-1">
                                            <p class="text-xs font-medium text-slate-600">Laci belum berisi media tanam</p>
                                            <p class="text-[11px] text-slate-400">Pasang racikan media &amp; 1 tanaman untuk mulai evaluasi sensor di laci ini.</p>
                                        </div>
                                    @endif
                                </div>

                                <!-- Drawer Actions -->
                                <div class="pt-2.5 border-t border-slate-100 space-y-2">
                                    @if($slotMedia)
                                        <div class="flex items-center justify-between gap-1.5 flex-wrap">
                                            <a
                                                href="{{ route('iot.index', array_filter(['device_id' => $dev->id, 'media_slot' => $slotNum, 'school_id' => $isSuperuser ? $dev->school_id : null])) }}"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-emerald-50 text-slate-700 hover:text-emerald-800 border border-slate-200 hover:border-emerald-200 text-[11px] font-semibold transition-colors"
                                            >
                                                <i data-lucide="activity" class="w-3 h-3"></i>
                                                <span>Monitoring</span>
                                            </a>

                                            @can('manage', \App\Models\Media::class)
                                                @if(! $isSensorProbed)
                                                    <form method="POST" action="{{ route('media.slots.activate-sensor') }}" class="inline">
                                                        @csrf
                                                        <input type="hidden" name="device_id" value="{{ $dev->id }}">
                                                        <input type="hidden" name="media_slot" value="{{ $slotNum }}">
                                                        @if($isSuperuser)
                                                            <input type="hidden" name="school_id" value="{{ $dev->school_id }}">
                                                        @endif
                                                        <button
                                                            type="submit"
                                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-semibold transition-colors cursor-pointer"
                                                            title="Arahkan pembacaan probe sensor 7-in-1 ke laci ini"
                                                        >
                                                            <i data-lucide="locate-fixed" class="w-3 h-3"></i>
                                                            <span>Ukur Laci Ini</span>
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-emerald-600 text-white text-[10px] font-bold">
                                                        <i data-lucide="radio" class="w-3 h-3"></i>
                                                        <span>Sedang Diukur</span>
                                                    </span>
                                                @endif
                                            @endcan
                                        </div>

                                        @can('manage', \App\Models\Media::class)
                                            <div class="flex items-center justify-between gap-1.5 pt-1 border-t border-slate-100/80 flex-wrap">
                                                <button
                                                    type="button"
                                                    @click="openAssignModal(@js($assignPayload))"
                                                    class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-700 transition-colors cursor-pointer"
                                                >
                                                    Ganti
                                                </button>

                                                <div class="flex items-center gap-1.5">
                                                    <form method="POST" action="{{ route('media.harvest', $slotMedia->id) }}" class="inline" onsubmit="return confirm('Selesaikan / panen siklus media ini? Data tetap tersimpan di Arsip Siklus.');">
                                                        @csrf
                                                        <input type="hidden" name="_redirect_tab" value="placements">
                                                        <button
                                                            type="submit"
                                                            class="px-2.5 py-1 rounded-lg border border-amber-200 bg-amber-50 hover:bg-amber-100 text-[11px] font-semibold text-amber-800 transition-colors cursor-pointer"
                                                            title="Selesaikan siklus tanam dan simpan ke Arsip Siklus"
                                                        >
                                                            Panen / Selesai
                                                        </button>
                                                    </form>

                                                    <form method="POST" action="{{ route('media.slots.unassign') }}" class="inline">
                                                        @csrf
                                                        <input type="hidden" name="device_id" value="{{ $dev->id }}">
                                                        <input type="hidden" name="media_slot" value="{{ $slotNum }}">
                                                        @if($isSuperuser)
                                                            <input type="hidden" name="school_id" value="{{ $dev->school_id }}">
                                                        @endif
                                                        <button
                                                            type="submit"
                                                            class="px-2.5 py-1 rounded-lg border border-rose-200 bg-rose-50/70 hover:bg-rose-100 text-[11px] font-semibold text-rose-700 transition-colors cursor-pointer"
                                                            title="Lepas media dari laci (tetap berstatus aktif di Racikan & Arsip Siklus)"
                                                        >
                                                            Kosongkan
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        @endcan
                                    @else
                                        @can('manage', \App\Models\Media::class)
                                            <button
                                                type="button"
                                                @click="openAssignModal(@js($assignPayload))"
                                                class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-[#0c3c26] hover:bg-[#082819] text-white text-xs font-semibold shadow-2xs transition-colors cursor-pointer"
                                            >
                                                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                                                <span>Pasang Media Tanam</span>
                                            </button>
                                        @else
                                            <span class="w-full text-center text-[11px] text-slate-400 italic">Slot kosong</span>
                                        @endcan
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
