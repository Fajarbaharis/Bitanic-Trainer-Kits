<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50 is-loading">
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
                if (window.__bitanic_sidebar_collapsed) {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (e) {
                window.__bitanic_sidebar_collapsed = false;
            }
            window.addEventListener('DOMContentLoaded', function() {
                requestAnimationFrame(function() {
                    document.documentElement.classList.remove('is-loading');
                });
            });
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
            if (this.sidebarCollapsed) {
                document.documentElement.classList.add('sidebar-collapsed');
            } else {
                document.documentElement.classList.remove('sidebar-collapsed');
            }
        },
        toggleSidebarCollapse() {
            this.sidebarCollapsed = ! this.sidebarCollapsed;
            localStorage.setItem('bitanic_sidebar_collapsed', this.sidebarCollapsed ? 'true' : 'false');
            if (this.sidebarCollapsed) {
                document.documentElement.classList.add('sidebar-collapsed');
            } else {
                document.documentElement.classList.remove('sidebar-collapsed');
            }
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
            class="main-content-shell flex-1 flex flex-col min-w-0 lg:pl-72 transition-[padding] duration-200 ease-in-out"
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

            <!-- Global Floating Flash Toast Notification (Top Center, Auto-Dismiss, No Layout Shift) -->
            <div
                class="fixed top-5 left-1/2 -translate-x-1/2 z-50 pointer-events-none w-full max-w-md px-4 flex flex-col items-center gap-2"
                aria-live="polite"
            >
                @foreach (['success' => ['check-circle-2', 'emerald'], 'warning' => ['alert-triangle', 'amber'], 'error' => ['alert-octagon', 'rose']] as $key => [$icon, $tone])
                    @if(session($key))
                        <div
                            x-data="{ show: true }"
                            x-init="setTimeout(() => show = false, 4500)"
                            x-show="show"
                            x-cloak
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0 -translate-y-4 scale-95"
                            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                            x-transition:leave="transition ease-in duration-200"
                            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                            x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
                            class="pointer-events-auto w-full bg-white border border-{{ $tone }}-200 rounded-2xl shadow-xl p-3.5 flex items-center justify-between gap-3 text-xs text-slate-800 ring-1 ring-black/5"
                            role="alert"
                        >
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-7 h-7 rounded-xl bg-{{ $tone }}-50 text-{{ $tone }}-600 flex items-center justify-center shrink-0">
                                    <i data-lucide="{{ $icon }}" class="w-4 h-4"></i>
                                </div>
                                <span class="font-semibold text-slate-800 leading-snug">{{ session($key) }}</span>
                            </div>
                            <button
                                type="button"
                                @click="show = false"
                                class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors shrink-0 cursor-pointer"
                                aria-label="Tutup notifikasi"
                            >
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                        </div>
                    @endif
                @endforeach
            </div>

            <!-- Main Page Content -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto space-y-6" role="main">
                @yield('content')
                {{ $slot ?? '' }}
            </main>

            <!-- Clean Footer -->
            <footer class="h-12 border-t border-slate-200 bg-white px-6 flex items-center justify-between text-[11px] text-slate-500">
                <div class="flex items-center gap-2">
                    <span class="font-semibold text-slate-700">BITANIC Platform</span>
                    <span>•</span>
                    <span>Laboratorium IoT SMK Pertanian Presisi</span>
                </div>
                <div>
                    <span>Versi 2.0 (LMS Edition)</span>
                </div>
            </footer>
        </div>
    </div>

    <!-- Slide-Over Drawer AI Gemini (Temporarily hidden across all pages) -->
    {{-- @include('components.slide-over-ai') --}}

    @stack('scripts')
</body>
</html>