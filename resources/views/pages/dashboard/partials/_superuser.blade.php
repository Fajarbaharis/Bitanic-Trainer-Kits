@php
    $suKpi = $superuserData['kpi'];
    $suFleetCards = $superuserData['fleet_cards'];
    $suFleetTable = $superuserData['fleet_table'];
    $suAlerts = $superuserData['action_alerts'];
    $suTelemetryChart = $superuserData['telemetry_7d_chart'];
    $suLicenseChart = $superuserData['license_donut_chart'];
    $suActivityChart = $superuserData['school_activity_7d_chart'];
    $suInventoryChart = $superuserData['inventory_status_chart'];
    $suLicenseAttention = $superuserData['license_attention_list'];
    $suSchools = $superuserData['school_summaries'];
    $suAuditLogs = $superuserData['recent_audit_logs'];

    $totalSchools = max(0, (int) $suKpi['total_schools']);
    $licActivePct = $totalSchools > 0 ? round(($suKpi['active_licenses'] / $totalSchools) * 100, 1) : 0;
    $licPendingPct = $totalSchools > 0 ? round(($suKpi['pending_licenses'] / $totalSchools) * 100, 1) : 0;
    $licIssuePct = $totalSchools > 0 ? max(0, round(100 - $licActivePct - $licPendingPct, 1)) : 0;
@endphp

{{-- ZONA 1: ASYMMETRIC HERO SPLIT (FOCAL FLEET READINESS 7 COLS + PRIORITY TRIAGE 5 COLS) --}}
<section class="grid grid-cols-1 lg:grid-cols-12 gap-5" aria-label="Kesiapan Armada Nasional dan Antrean Tindak Lanjut">
    {{-- Kiri: Titik Fokus Utama — Kesehatan Armada & Jaringan Nasional --}}
    <div class="lg:col-span-7 rounded-xl bg-[#0c3c26] text-white p-5 sm:p-6 flex flex-col justify-between gap-5 border border-[#0c3c26]">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
            <div class="space-y-2">
                <div class="text-xs font-medium text-emerald-200/90">Kesiapan Armada Nasional Saat Ini</div>
                <div class="flex items-baseline gap-3">
                    <span class="font-tabular text-4xl sm:text-5xl font-bold tracking-tight text-white">
                        {{ $onlineKitsCount }}<span class="text-xl sm:text-2xl font-medium text-emerald-200/75"> / {{ $totalKitsCount }}</span>
                    </span>
                    <span class="text-sm text-emerald-100/90">unit Trainer Kit terhubung</span>
                </div>
                <p class="text-xs text-emerald-100/80">
                    @if($totalKitsCount === 0)
                        Belum ada perangkat Trainer Kit terdaftar di seluruh sekolah mitra.
                    @elseif(count($anomalies) > 0)
                        <span class="font-tabular font-semibold text-amber-300">{{ count($anomalies) }} parameter sensor</span> melewati ambang batas pada telemetri hardware terbaru.
                    @else
                        {{ max(0, $totalKitsCount - $onlineKitsCount) }} unit offline, {{ $suKpi['active_schools'] }} sekolah aktif beroperasi saat ini.
                    @endif
                </p>
            </div>

            <a href="{{ route('master.trainer-kits.index') }}" class="inline-flex items-center justify-center min-h-[40px] px-3.5 py-2 rounded-lg bg-white/10 hover:bg-white/20 border border-white/15 text-xs font-semibold text-white transition-colors shrink-0">
                Kelola Inventori Kit
            </a>
        </div>

        {{-- Daftar Kesiapan Per Unit Kit (Compact Heartbeat Matrix) --}}
        <div class="pt-4 border-t border-white/15">
            @if(! empty($suFleetCards))
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach($suFleetCards as $kit)
                        <a href="{{ route('master.trainer-kits.index') }}" class="group flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 transition-colors min-h-[44px]">
                            <div class="min-w-0 flex items-center gap-2.5">
                                <span class="w-2 h-2 rounded-full shrink-0 {{ $kit['is_online'] ? 'bg-emerald-400' : 'bg-slate-400' }}" aria-hidden="true"></span>
                                <div class="min-w-0">
                                    <div class="font-mono text-xs font-semibold text-white truncate">{{ $kit['code'] }}</div>
                                    <div class="text-[11px] text-emerald-100/70 truncate">{{ $kit['school_name'] }}</div>
                                </div>
                            </div>
                            <div class="text-right shrink-0 font-tabular text-[11px] text-emerald-100/90">
                                <div class="{{ $kit['is_online'] ? 'text-emerald-300' : 'text-slate-300' }}">{{ $kit['is_online'] ? 'Online' : 'Offline' }}</div>
                                <div class="text-emerald-200/70 truncate max-w-[110px]">{{ $kit['last_seen_human'] }}</div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="rounded-lg bg-white/5 border border-white/10 px-4 py-3 text-xs text-emerald-100/80 flex items-center justify-between gap-3">
                    <span>Belum ada Trainer Kit IoT yang terdaftar di platform.</span>
                    <a href="{{ route('master.trainer-kits.index') }}" class="font-semibold text-white underline underline-offset-2 shrink-0">Daftarkan Unit</a>
                </div>
            @endif
        </div>
    </div>

    {{-- Kanan: Antrean Tindakan Prioritas (Decision-First Triage) --}}
    <div class="lg:col-span-5 rounded-xl bg-white border border-slate-200 p-5 sm:p-6 flex flex-col justify-between gap-4">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Perlu Tindak Lanjut</h2>
                <p class="text-xs text-slate-500 mt-0.5">Antrean kendala lisensi, armada perangkat, dan admin sekolah aktif.</p>
            </div>
            @if(! empty($suAlerts))
                <span class="px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-xs font-tabular font-semibold text-amber-800 shrink-0">
                    {{ count($suAlerts) }} item
                </span>
            @endif
        </div>

        @if(! empty($suAlerts))
            <div class="divide-y divide-slate-100 border border-slate-200 rounded-lg overflow-hidden">
                @foreach(array_slice($suAlerts, 0, 5) as $alert)
                    @php
                        $barColor = match ($alert['severity']) {
                            'danger' => 'border-l-2 border-l-rose-600',
                            'warning' => 'border-l-2 border-l-amber-500',
                            default => 'border-l-2 border-l-slate-300',
                        };
                        $tagClass = match ($alert['severity']) {
                            'danger' => 'text-rose-700',
                            'warning' => 'text-amber-700',
                            default => 'text-slate-600',
                        };
                    @endphp
                    <div class="px-3.5 py-2.5 bg-white hover:bg-slate-50/70 transition-colors flex items-center justify-between gap-3 {{ $barColor }}">
                        <div class="min-w-0">
                            <div class="text-xs font-semibold text-slate-900 truncate">{{ $alert['title'] }}</div>
                            <div class="text-[11px] {{ $tagClass }} truncate mt-0.5">{{ $alert['detail'] }}</div>
                        </div>
                        <a href="{{ $alert['url'] }}" class="inline-flex items-center min-h-[36px] px-2.5 py-1 rounded-md border border-slate-200 bg-white hover:bg-slate-100 text-[11px] font-semibold text-slate-800 shrink-0 transition-colors">
                            {{ $alert['cta'] }}
                        </a>
                    </div>
                @endforeach
            </div>
        @else
            <div class="flex-1 rounded-lg border border-slate-200 bg-slate-50/60 p-4 flex flex-col justify-center gap-1.5">
                <div class="text-sm font-semibold text-slate-900">Tidak ada antrean mendesak</div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Seluruh lisensi sekolah mitra, armada perangkat, inventori kit, dan struktur admin sekolah terpantau normal.
                </p>
            </div>
        @endif

        <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
            <span>Status Lisensi Nasional</span>
            <span class="font-tabular font-semibold text-slate-800">
                {{ $suKpi['active_licenses'] }} aktif · {{ $suKpi['expiring_soon_licenses'] }} akan habis · {{ $suKpi['expired_licenses'] }} kedaluwarsa
            </span>
        </div>
    </div>
</section>

{{-- ZONA 2: STRUCTURED OPERATIONAL METRIC RAIL (3 DIFFERENTIAL DATA BLOCKS) --}}
<section class="rounded-xl bg-white border border-slate-200 divide-y lg:divide-y-0 lg:divide-x divide-slate-200 grid grid-cols-1 lg:grid-cols-3" aria-label="Ringkasan Ekosistem, Lisensi, dan Inventori Kit">
    {{-- Blok 1: Ekosistem Sekolah & Pengguna --}}
    <div class="p-5 flex flex-col justify-between gap-4">
        <div class="space-y-3">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-slate-600">Ekosistem Sekolah &amp; Pengguna</span>
                <a href="{{ route('master.schools.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Kelola Sekolah</a>
            </div>
            <div class="flex items-baseline gap-2.5">
                <span class="font-tabular text-3xl font-bold text-slate-900">{{ $suKpi['total_schools'] }}</span>
                <span class="text-xs text-slate-500">sekolah mitra · <strong class="font-tabular text-slate-800">{{ $suKpi['active_schools'] }}</strong> aktif</span>
            </div>
            <div class="text-xs text-slate-500 font-tabular">
                {{ $suKpi['total_students'] }} siswa · {{ $suKpi['total_teachers'] }} guru · {{ $suKpi['total_school_admins'] }} admin
            </div>
        </div>
        <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
            <span class="text-slate-500">Total rombongan belajar</span>
            <span class="font-tabular font-semibold text-slate-800">{{ $suKpi['total_classrooms'] }} kelas terdaftar</span>
        </div>
    </div>

    {{-- Blok 2: Status Lisensi LMS Nasional --}}
    <div class="p-5 flex flex-col justify-between gap-4">
        <div class="space-y-3">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-slate-600">Status Lisensi LMS Nasional</span>
                <a href="{{ route('master.licenses.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Kelola Lisensi</a>
            </div>
            <div class="flex items-baseline gap-2.5">
                <span class="font-tabular text-3xl font-bold text-slate-900">{{ $suKpi['active_licenses'] }}</span>
                <span class="text-xs text-slate-500">dari <strong class="font-tabular text-slate-800">{{ $suKpi['total_schools'] }}</strong> sekolah berlisensi aktif</span>
            </div>
            @if($totalSchools > 0)
                <div class="space-y-1.5">
                    <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden flex">
                        <div class="bg-[#0c3c26] h-full" style="width: {{ $licActivePct }}%" title="Aktif: {{ $suKpi['active_licenses'] }}"></div>
                        <div class="bg-amber-400 h-full" style="width: {{ $licPendingPct }}%" title="Menunggu: {{ $suKpi['pending_licenses'] }}"></div>
                        <div class="bg-rose-500 h-full" style="width: {{ $licIssuePct }}%" title="Kedaluwarsa/Belum Ada: {{ $suKpi['expired_licenses'] + $suKpi['uninitialized_licenses'] }}"></div>
                    </div>
                    <div class="flex items-center justify-between text-[11px] font-tabular text-slate-500">
                        <span>Aktif {{ $suKpi['active_licenses'] }}</span>
                        <span>Menunggu {{ $suKpi['pending_licenses'] }}</span>
                        <span>Kedaluwarsa/Kosong {{ $suKpi['expired_licenses'] + $suKpi['uninitialized_licenses'] }}</span>
                    </div>
                </div>
            @else
                <div class="text-xs text-slate-500">Belum ada sekolah terdaftar untuk evaluasi lisensi.</div>
            @endif
        </div>
        <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
            <span class="text-slate-500">Segera berakhir (≤ 30 hari)</span>
            <span class="font-tabular font-semibold {{ $suKpi['expiring_soon_licenses'] > 0 ? 'text-amber-700' : 'text-slate-800' }}">
                {{ $suKpi['expiring_soon_licenses'] }} sekolah
            </span>
        </div>
    </div>

    {{-- Blok 3: Inventori & Aktivasi Trainer Kit --}}
    <div class="p-5 flex flex-col justify-between gap-4">
        <div class="space-y-3">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-slate-600">Inventori &amp; Aktivasi Trainer Kit</span>
                <a href="{{ route('master.trainer-kits.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Inventori Kit</a>
            </div>
            <div class="flex items-baseline gap-2.5">
                <span class="font-tabular text-3xl font-bold text-slate-900">{{ $suKpi['total_inventories'] }}</span>
                <span class="text-xs text-slate-500">unit tercatat · <strong class="font-tabular text-slate-800">{{ $suKpi['inventory_activated'] }}</strong> teraktivasi</span>
            </div>
            <div class="text-xs text-slate-500 font-tabular">
                {{ $suKpi['inventory_registered'] }} stok gudang · {{ $suKpi['inventory_sold_or_assigned'] }} siap aktivasi · {{ $suKpi['inventory_maintenance'] }} maintenance
            </div>
        </div>
        <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
            <span class="text-slate-500">Kit transmisi hardware (24 jam)</span>
            <span class="font-tabular font-semibold text-slate-800">{{ $suKpi['hardware_24h_devices'] }} unit aktif</span>
        </div>
    </div>
</section>

{{-- ZONA 3: QUESTION-LED ANALYTICS (8/4 THEN 6/6 ASYMMETRIC RHYTHM, TANPA MAPS) --}}
<section class="space-y-5" aria-label="Grafik Analitik Platform Nasional">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Kiri (8 cols): Tren Telemetri Lintas Platform 7 Hari --}}
        <div class="lg:col-span-8 rounded-xl bg-white border border-slate-200 p-5 sm:p-6 flex flex-col justify-between gap-4">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Bagaimana tren transmisi telemetri hardware lintas platform 7 hari terakhir?</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Volume paket telemetri harian (Hardware Asli vs Simulasi) dari seluruh sekolah mitra.</p>
                </div>
                <span class="px-2.5 py-1 rounded-md text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 self-start shrink-0">
                    Global Platform
                </span>
            </div>

            @if($suTelemetryChart['has_data'])
                <div id="su-telemetry-7d-chart" class="w-full h-64"></div>
            @else
                <div class="h-64 rounded-lg border border-dashed border-slate-200 bg-slate-50/70 flex flex-col items-center justify-center text-center px-6 gap-2">
                    <p class="text-xs font-semibold text-slate-800">Belum ada transmisi telemetri dalam 7 hari terakhir</p>
                    <p class="text-xs text-slate-500 max-w-md">
                        Grafik akan terisi otomatis saat perangkat Trainer Kit dari sekolah mitra mulai mengirimkan data sensor.
                    </p>
                    <a href="{{ route('master.trainer-kits.index') }}" class="mt-1 inline-flex items-center px-3 py-1.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition-colors">
                        Periksa Inventori Kit
                    </a>
                </div>
            @endif
        </div>

        {{-- Kanan (4 cols): Sebaran Lisensi & Top 5 Wilayah (Pengganti Maps) --}}
        <div class="lg:col-span-4 rounded-xl bg-white border border-slate-200 p-5 sm:p-6 flex flex-col justify-between gap-4">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Bagaimana sebaran status lisensi &amp; wilayah?</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Proporsi lisensi sekolah &amp; 5 provinsi mitra terbanyak.</p>
                </div>
                <a href="{{ route('master.licenses.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline shrink-0">Detail</a>
            </div>

            @if($suLicenseChart['has_data'])
                <div class="space-y-4">
                    <div id="su-license-donut-chart" class="w-full h-48"></div>
                    @if(! empty($suLicenseChart['top_provinces']))
                        <div class="space-y-2 pt-3 border-t border-slate-100">
                            <div class="text-[11px] font-semibold text-slate-500">Top Provinsi Sekolah Mitra</div>
                            @foreach($suLicenseChart['top_provinces'] as $prov)
                                <div class="space-y-1">
                                    <div class="flex items-center justify-between text-[11px] gap-2">
                                        <span class="font-medium text-slate-700 truncate">{{ $prov['name'] }}</span>
                                        <span class="font-tabular font-bold text-slate-900 shrink-0">{{ $prov['count'] }} sekolah</span>
                                    </div>
                                    <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full bg-[#15803d]" style="width: {{ min(100, max(0, $prov['pct'])) }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @else
                <div class="flex-1 min-h-[220px] rounded-lg border border-dashed border-slate-200 bg-slate-50/70 flex flex-col items-center justify-center text-center px-5 gap-2">
                    <p class="text-xs font-semibold text-slate-800">Belum ada data sekolah mitra</p>
                    <p class="text-xs text-slate-500">Tambahkan sekolah mitra pada Master Sekolah untuk melihat sebaran lisensi &amp; wilayah.</p>
                </div>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Kiri (6 cols): Aktivitas Praktikum & LKS Nasional 7 Hari --}}
        <div class="lg:col-span-6 rounded-xl bg-white border border-slate-200 p-5 sm:p-6 flex flex-col justify-between gap-4">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Seberapa aktif kegiatan praktikum &amp; LKS 7 hari terakhir?</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Perbandingan sesi praktikum terjadwal dan laporan LKS terkumpul/dinilai secara nasional.</p>
                </div>
                <a href="{{ route('master.schools.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline shrink-0">Sekolah</a>
            </div>

            @if($suActivityChart['has_data'])
                <div id="su-school-activity-chart" class="w-full h-56"></div>
            @else
                <div class="h-56 rounded-lg border border-dashed border-slate-200 bg-slate-50/70 flex flex-col items-center justify-center text-center px-6 gap-2">
                    <p class="text-xs font-semibold text-slate-800">Belum ada aktivitas praktikum dalam 7 hari terakhir</p>
                    <p class="text-xs text-slate-500 max-w-sm">Jadwal praktikum dan pengumpulan LKS dari sekolah mitra akan terakumulasi di grafik ini.</p>
                </div>
            @endif

            <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                <span>Sekolah menjadwalkan praktikum (7h): <strong class="font-tabular text-slate-800">{{ $suActivityChart['active_schools_7d'] }} / {{ $suActivityChart['total_schools'] }} sekolah</strong></span>
            </div>
        </div>

        {{-- Kanan (6 cols): Distribusi Status Inventori & Koneksi Trainer Kit --}}
        <div class="lg:col-span-6 rounded-xl bg-white border border-slate-200 p-5 sm:p-6 flex flex-col justify-between gap-4">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Bagaimana distribusi status inventori &amp; kesehatan Trainer Kit?</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Ringkasan unit Online, Offline, Stok Gudang, Siap Aktivasi, dan Maintenance.</p>
                </div>
                <a href="{{ route('master.trainer-kits.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline shrink-0">Inventori</a>
            </div>

            @if($suInventoryChart['has_data'])
                <div id="su-inventory-status-chart" class="w-full h-56"></div>
            @else
                <div class="h-56 rounded-lg border border-dashed border-slate-200 bg-slate-50/70 flex flex-col items-center justify-center text-center px-6 gap-2">
                    <p class="text-xs font-semibold text-slate-800">Belum ada perangkat atau inventori terdaftar</p>
                    <p class="text-xs text-slate-500 max-w-sm">Daftarkan unit Trainer Kit pada Master Trainer Kit untuk memantau siklus hidup perangkat.</p>
                </div>
            @endif

            <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                <span>Total unit inventori: <strong class="font-tabular text-slate-800">{{ $suKpi['total_inventories'] }} unit</strong></span>
                <span>Unit terpasang di sekolah: <strong class="font-tabular text-slate-800">{{ $totalKitsCount }} perangkat</strong></span>
            </div>
        </div>
    </div>
</section>

{{-- ZONA 4: PERHATIAN LISENSI SEKOLAH & TABEL ARMADA TRAINER KIT GLOBAL --}}
<section class="space-y-5" aria-label="Perhatian Lisensi dan Tabel Status Armada Global">
    {{-- Daftar Sekolah Membutuhkan Perhatian Lisensi --}}
    <div class="rounded-xl bg-white border border-slate-200 p-5 sm:p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Sekolah yang Membutuhkan Perhatian Lisensi</h2>
                <p class="text-xs text-slate-500 mt-0.5">Sekolah dengan lisensi kedaluwarsa, berakhir ≤ 30 hari, menunggu aktivasi, atau belum diinisialisasi.</p>
            </div>
            <a href="{{ route('master.licenses.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline shrink-0">
                Kelola Semua Lisensi
            </a>
        </div>

        <div class="overflow-x-auto border border-slate-200 rounded-lg">
            <table class="w-full text-xs min-w-[640px]">
                <thead>
                    <tr class="text-left font-semibold text-slate-600 bg-slate-50 border-b border-slate-200 whitespace-nowrap">
                        <th class="py-2.5 px-3.5">Sekolah &amp; Wilayah</th>
                        <th class="py-2.5 px-3">Nomor Lisensi</th>
                        <th class="py-2.5 px-3">Status Lisensi</th>
                        <th class="py-2.5 px-3 text-right">Sisa Masa Berlaku</th>
                        <th class="py-2.5 px-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($suLicenseAttention as $licRow)
                        @php
                            $badgeClass = match (true) {
                                $licRow['license_status'] === 'expired' => 'bg-rose-50 text-rose-700 border-rose-200',
                                $licRow['is_expiring_soon'] || $licRow['license_status'] === 'pending' => 'bg-amber-50 text-amber-800 border-amber-200',
                                default => 'bg-slate-100 text-slate-700 border-slate-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-2.5 px-3.5">
                                <div class="font-bold text-slate-900">{{ $licRow['name'] }}</div>
                                <div class="text-[11px] text-slate-500">{{ $licRow['city'] }}, {{ $licRow['province'] }}</div>
                            </td>
                            <td class="py-2.5 px-3 font-mono text-slate-700">{{ $licRow['license_number'] }}</td>
                            <td class="py-2.5 px-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold border {{ $badgeClass }}">
                                    {{ $licRow['is_expiring_soon'] ? 'Segera Habis' : $licRow['license_status_label'] }}
                                </span>
                            </td>
                            <td class="py-2.5 px-3 text-right font-tabular font-semibold text-slate-800">
                                @if($licRow['days_remaining'] !== null)
                                    {{ $licRow['days_remaining'] > 0 ? $licRow['days_remaining'].' hari' : '0 hari' }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="py-2.5 px-3.5 text-right">
                                <a href="{{ route('master.licenses.index') }}" class="inline-flex items-center px-2.5 py-1 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-700">
                                    Kelola
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-500">
                                Seluruh sekolah mitra memiliki lisensi aktif dengan masa berlaku &gt; 30 hari.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Tabel Kesehatan Armada Trainer Kit Global --}}
    <div class="rounded-xl bg-white border border-slate-200 p-5 sm:p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Status Armada Trainer Kit Global</h2>
                <p class="text-xs text-slate-500 mt-0.5">Koneksi perangkat lintas sekolah, nomor seri inventori, masa garansi, dan sumber telemetri terakhir.</p>
            </div>
            <a href="{{ route('master.trainer-kits.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline shrink-0">
                Buka Master Trainer Kit
            </a>
        </div>

        <div class="overflow-x-auto border border-slate-200 rounded-lg">
            <table class="w-full text-xs min-w-[700px]">
                <thead>
                    <tr class="text-left font-semibold text-slate-600 bg-slate-50 border-b border-slate-200 whitespace-nowrap">
                        <th class="py-2.5 px-3.5">Unit &amp; Serial</th>
                        <th class="py-2.5 px-3">Sekolah Pemilik</th>
                        <th class="py-2.5 px-3">Status Koneksi</th>
                        <th class="py-2.5 px-3">Status Inventori</th>
                        <th class="py-2.5 px-3">Akhir Garansi</th>
                        <th class="py-2.5 px-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse(array_slice($suFleetTable, 0, 10) as $kit)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-2.5 px-3.5">
                                <div class="font-mono font-bold text-slate-900">{{ $kit['code'] }}</div>
                                <div class="text-[11px] text-slate-500 font-mono">SN: {{ $kit['serial_number'] }}</div>
                            </td>
                            <td class="py-2.5 px-3 text-slate-700">{{ $kit['school_name'] }}</td>
                            <td class="py-2.5 px-3">
                                <div class="inline-flex items-center gap-1.5 font-semibold {{ $kit['is_online'] ? 'text-emerald-700' : 'text-slate-600' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $kit['is_online'] ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                    {{ $kit['is_online'] ? 'Online' : 'Offline' }}
                                </div>
                                <div class="text-[11px] text-slate-400">{{ $kit['last_seen_human'] }}</div>
                            </td>
                            <td class="py-2.5 px-3">
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200 text-[11px] font-medium capitalize">
                                    {{ $kit['inventory_status'] }}
                                </span>
                            </td>
                            <td class="py-2.5 px-3 font-tabular text-slate-700">{{ $kit['warranty_date'] }}</td>
                            <td class="py-2.5 px-3.5 text-right">
                                <a href="{{ route('master.trainer-kits.index') }}" class="inline-flex items-center px-2.5 py-1 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-700">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-500">
                                Belum ada perangkat Trainer Kit terdaftar di platform.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

{{-- ZONA 5: REKAP SEKOLAH MITRA & AUDIT TRAIL PLATFORM GLOBAL (7/5) --}}
<section class="grid grid-cols-1 lg:grid-cols-12 gap-5" aria-label="Rekap Sekolah Mitra dan Audit Trail Global">
    {{-- Kiri: Tabel Rekap Sekolah Mitra --}}
    <div class="lg:col-span-7 rounded-xl bg-white border border-slate-200 p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Rekap Sekolah Mitra</h2>
                <p class="text-xs text-slate-500 mt-0.5">Admin sekolah, sebaran SDM, unit Trainer Kit, serta status lisensi.</p>
            </div>
            <a href="{{ route('master.schools.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline shrink-0">Kelola Sekolah</a>
        </div>

        <div class="overflow-x-auto border border-slate-200 rounded-lg">
            <table class="w-full text-xs min-w-[580px]">
                <thead>
                    <tr class="text-left font-semibold text-slate-600 bg-slate-50 border-b border-slate-200 whitespace-nowrap">
                        <th class="py-2.5 px-3.5">Sekolah &amp; NPSN</th>
                        <th class="py-2.5 px-3">Admin</th>
                        <th class="py-2.5 px-3 text-right">Guru / Siswa</th>
                        <th class="py-2.5 px-3 text-right">Kit</th>
                        <th class="py-2.5 px-3">Lisensi</th>
                        <th class="py-2.5 px-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($suSchools as $sch)
                        @php
                            $schLicClass = match ($sch['license_status']) {
                                'active' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'pending' => 'bg-amber-50 text-amber-800 border-amber-200',
                                'expired' => 'bg-rose-50 text-rose-700 border-rose-200',
                                default => 'bg-slate-100 text-slate-700 border-slate-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-2.5 px-3.5">
                                <div class="font-bold text-slate-900">{{ $sch['name'] }}</div>
                                <div class="text-[11px] text-slate-500 font-tabular">NPSN {{ $sch['npsn'] }} · {{ $sch['city'] }}</div>
                            </td>
                            <td class="py-2.5 px-3 {{ $sch['has_admin'] ? 'text-slate-700' : 'text-amber-700 font-medium' }}">
                                {{ $sch['admin_name'] }}
                            </td>
                            <td class="py-2.5 px-3 text-right font-tabular text-slate-800">
                                <span class="font-semibold">{{ $sch['teachers_count'] }}</span> / {{ $sch['students_count'] }}
                            </td>
                            <td class="py-2.5 px-3 text-right font-tabular">
                                <span class="font-semibold text-emerald-700">{{ $sch['devices_online'] }}</span>
                                <span class="text-slate-400">/ {{ $sch['devices_total'] }}</span>
                            </td>
                            <td class="py-2.5 px-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold border {{ $schLicClass }}">
                                    {{ $sch['license_status_label'] }}
                                </span>
                            </td>
                            <td class="py-2.5 px-3.5 text-right whitespace-nowrap">
                                <a href="{{ $sch['dashboard_url'] }}" class="text-emerald-700 hover:underline font-semibold mr-2">Pantau</a>
                                <a href="{{ $sch['workspace_url'] }}" class="text-slate-600 hover:text-slate-900 font-semibold">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-500">Belum ada sekolah mitra terdaftar di platform.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Kanan: Audit Trail Aktivitas Platform Global --}}
    <div class="lg:col-span-5 rounded-xl bg-white border border-slate-200 p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Audit Trail Aktivitas Platform</h2>
                <p class="text-xs text-slate-500 mt-0.5">Riwayat perubahan konfigurasi global, lisensi, sekolah, dan perangkat terkini.</p>
            </div>
            <a href="{{ url('/settings?tab=audit') }}" class="text-xs font-semibold text-emerald-700 hover:underline shrink-0">Lihat semua</a>
        </div>

        @if(! empty($suAuditLogs))
            <div class="divide-y divide-slate-100 border border-slate-200 rounded-lg overflow-hidden">
                @foreach($suAuditLogs as $alog)
                    <div class="px-3.5 py-2.5 bg-white text-xs space-y-0.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-slate-900 truncate">{{ $alog['actor_name'] }} <span class="text-[11px] font-normal text-slate-500">({{ $alog['actor_role'] }})</span></span>
                            <span class="font-tabular text-[11px] text-slate-500 shrink-0">{{ $alog['time_label'] }}</span>
                        </div>
                        <div class="text-[11px] text-slate-600 line-clamp-2">{{ $alog['details'] }}</div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="rounded-lg border border-dashed border-slate-200 bg-slate-50/70 px-4 py-8 text-center space-y-1">
                <p class="text-xs font-semibold text-slate-800">Belum ada catatan audit pada platform</p>
                <p class="text-xs text-slate-500">Aktivitas perubahan sekolah, lisensi, dan pengaturan akan otomatis terekam di sini.</p>
            </div>
        @endif
    </div>
</section>
