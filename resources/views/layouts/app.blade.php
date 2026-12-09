<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="turbo-cache-control" content="no-preview">

    <title>{{ $title ?? 'Bitanic' }} — Precision Agriculture LMS</title>

    <!-- Google Fonts Preconnect & Stylesheets -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <!-- Scripts & Styles via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script>
        // Pre-hydration state to avoid layout shift on page load
        (function() {
            try {
                window.__bitanic_sidebar_collapsed = localStorage.getItem('bitanic_sidebar_collapsed') === 'true';
            } catch (e) {
                window.__bitanic_sidebar_collapsed = false;
            }
        })();
    </script>

    @stack('styles')
</head>
<body
    class="h-full font-sans text-slate-800 antialiased selection:bg-emerald-100 selection:text-emerald-900 bg-slate-50"
    x-data="{
        sidebarOpen: false,
        sidebarCollapsed: window.__bitanic_sidebar_collapsed ?? false,
        aiDrawerOpen: false,
        isCompact: false,
        showLogoutModal: false,
        init() {
            const mq = window.matchMedia('(max-width: 1023px)');
            const sync = (e) => {
                this.isCompact = e.matches;
                if (! e.matches) this.sidebarOpen = false;
            };
            sync(mq);
            mq.addEventListener('change', sync);
            const saved = localStorage.getItem('bitanic_sidebar_collapsed');
            if (saved !== null) {
                this.sidebarCollapsed = saved === 'true';
            }
        },
        toggleSidebarCollapse() {
            this.sidebarCollapsed = ! this.sidebarCollapsed;
            localStorage.setItem('bitanic_sidebar_collapsed', this.sidebarCollapsed ? 'true' : 'false');
        }
    }"
    @keydown.escape.window="sidebarOpen = false; showLogoutModal = false"
    @open-ai-drawer.window="aiDrawerOpen = true"
    @close-ai-drawer.window="aiDrawerOpen = false"
>
    <div class="min-h-full flex">
        <!-- Sidebar Component -->
        @include('components.sidebar')

        <!-- Main Content Area -->
        <div
            class="flex-1 flex flex-col min-w-0"
            :class="sidebarCollapsed ? 'lg:pl-28' : 'lg:pl-72'"
        >
            <!-- Mobile Navigation Bar (compact viewports only) -->
            <header
                x-show="isCompact"
                x-cloak
                class="lg:hidden h-14 bg-white border-b border-slate-200 px-4 flex items-center justify-between sticky top-0 z-30"
                role="banner"
            >
                <button
                    type="button"
                    @click="sidebarOpen = ! sidebarOpen"
                    :aria-expanded="sidebarOpen ? 'true' : 'false'"
                    aria-controls="app-sidebar"
                    class="p-2 -ml-2 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
                    aria-label="Buka navigasi"
                >
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>

                <div class="flex items-center gap-2">
                    <span class="text-sm font-semibold tracking-tight text-slate-900">BITANIC</span>
                    <span class="text-xs text-slate-500">Lab Presisi Agritech</span>
                </div>

                <span class="w-9" aria-hidden="true"></span>
            </header>

            <!-- Desktop Fixed Header (mirrors footer style) -->
            <header
                class="hidden lg:flex fixed top-0 right-0 z-20 h-12 border-b border-slate-200 bg-white px-6 items-center justify-between text-[11px] text-slate-500 transition-[left] duration-200 ease-in-out"
                :class="sidebarCollapsed ? 'lg:left-28' : 'lg:left-72'"
                role="banner"
            >
                <div class="flex items-center gap-2 min-w-0">
                    <span class="font-semibold text-slate-700 truncate">
                        {{ Auth::user()?->school?->name ?? 'Bitanic — Lab Presisi Agritech' }}
                    </span>
                    @if(Auth::check())
                        <span class="text-slate-300">•</span>
                        <span class="truncate text-slate-600">{{ Auth::user()->name }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 uppercase">
                            {{ str_replace('_', ' ', Auth::user()->role) }}
                        </span>
                    @endif
                </div>

                <div
                    id="bitanic-header-clock"
                    data-turbo-permanent
                    x-data="{
                        timeString: '',
                        dateString: '',
                        timer: null,
                        initClock() {
                            const timeFmt = new Intl.DateTimeFormat('en-GB', {
                                timeZone: 'Asia/Jakarta',
                                hour12: false,
                                hour: '2-digit',
                                minute: '2-digit',
                                second: '2-digit',
                            });
                            const dateFmt = new Intl.DateTimeFormat('en-GB', {
                                timeZone: 'Asia/Jakarta',
                                day: '2-digit',
                                month: '2-digit',
                                year: 'numeric',
                            });
                            const tick = () => {
                                const now = new Date();
                                this.timeString = timeFmt.format(now);
                                this.dateString = dateFmt.format(now);
                            };
                            tick();
                            this.timer = setInterval(tick, 1000);
                        },
                        destroyClock() {
                            if (this.timer) {
                                clearInterval(this.timer);
                                this.timer = null;
                            }
                        }
                    }"
                    x-init="initClock()"
                    x-on:unmount.window="destroyClock()"
                    class="flex items-center gap-2 shrink-0 font-tabular"
                    role="timer"
                    aria-label="Waktu dan tanggal sistem real-time (WIB)"
                >
                    <span class="font-semibold text-slate-700" x-text="timeString">{{ now()->timezone('Asia/Jakarta')->format('H:i:s') }}</span>
                    <span class="text-slate-400">WIB</span>
                    <span class="text-slate-300">•</span>
                    <span class="text-slate-600" x-text="dateString">{{ now()->timezone('Asia/Jakarta')->format('d/m/Y') }}</span>
                </div>
            </header>

            <!-- Global Floating Flash & Event Toast Notification -->
            @unless(request()->routeIs('irrigation.*'))
                @include('components.toast-notifications')
            @endunless

            <!-- Main Page Content -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8 lg:pt-16 pb-16 max-w-7xl w-full mx-auto space-y-6" role="main">
                @yield('content')
                {{ $slot ?? '' }}
            </main>

            <!-- Fixed Bottom Footer -->
            <footer
                class="fixed bottom-0 left-0 right-0 z-20 h-12 border-t border-slate-200 bg-white px-6 flex items-center justify-between text-[11px] text-slate-500 transition-[left] duration-200 ease-in-out"
                :class="sidebarCollapsed ? 'lg:left-28' : 'lg:left-72'"
            >
                <div class="flex items-center gap-2">
                    <span class="font-semibold text-slate-700">{{ $platformBranding['copyright'] ?? '© 2026 Bitanic — PT Makerindo' }}</span>
                    <span class="hidden sm:inline">•</span>
                    <span class="hidden sm:inline">Laboratorium IoT SMK Pertanian Presisi</span>
                </div>
                <div>
                    <span>{{ $platformBranding['version'] ?? 'Versi 2.0 (LMS Edition)' }}</span>
                </div>
            </footer>
        </div>
    </div>

    <!-- Global Action Confirmation Modal (4 Categories) -->
    <x-action-confirm-modal />

    @stack('scripts')
</body>
</html>