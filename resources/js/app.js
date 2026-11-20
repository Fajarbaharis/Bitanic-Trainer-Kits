import './bootstrap';
import * as Turbo from '@hotwired/turbo';
import Alpine from 'alpinejs';
import ApexCharts from 'apexcharts';
import { createIcons, icons } from 'lucide';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

window.Turbo = Turbo;
window.Alpine = Alpine;
window.ApexCharts = ApexCharts;
window.createIcons = createIcons;
window.lucideIcons = icons;
window.L = L;

// Render Lucide icons helper
function refreshIcons() {
    createIcons({ icons });
}

function normalizePath(path) {
    if (!path) return '/';
    let normalized = path.split('#')[0].split('?')[0];
    if (normalized.length > 1 && normalized.endsWith('/')) {
        normalized = normalized.slice(0, -1);
    }
    return normalized || '/';
}

function isSidebarLinkActive(linkPath, currentPath) {
    if (!linkPath) return false;

    // Exact match for dashboard/root
    if (linkPath === '/') {
        return currentPath === '/';
    }

    // Special case: raw logs sidebar link points to /raw-logs but both /raw-logs* and /rawlogs* are valid active routes
    if (linkPath === '/raw-logs') {
        return currentPath === '/raw-logs'
            || currentPath.startsWith('/raw-logs/')
            || currentPath === '/rawlogs'
            || currentPath.startsWith('/rawlogs/');
    }

    return currentPath === linkPath || currentPath.startsWith(linkPath + '/');
}

function syncSidebarActiveState() {
    const sidebar = document.getElementById('app-sidebar');
    if (!sidebar) return;

    const currentPath = normalizePath(window.location.pathname);
    const navLinks = sidebar.querySelectorAll('nav a[href]');

    const activeLinkClasses = ['bg-[#0c3c26]', 'text-white', 'font-semibold', 'shadow-xs', 'shadow-[#0c3c26]/20'];
    const inactiveLinkClasses = ['text-slate-600', 'font-medium', 'hover:bg-slate-100', 'hover:text-slate-900'];
    const activeIconClasses = ['text-white'];
    const inactiveIconClasses = ['text-slate-400', 'group-hover:text-slate-700'];

    navLinks.forEach((link) => {
        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;

        let linkPath;
        try {
            linkPath = normalizePath(new URL(href, window.location.origin).pathname);
        } catch (e) {
            return;
        }

        const isActive = isSidebarLinkActive(linkPath, currentPath);

        link.classList.remove(...(isActive ? inactiveLinkClasses : activeLinkClasses));
        link.classList.add(...(isActive ? activeLinkClasses : inactiveLinkClasses));
        link.setAttribute('aria-current', isActive ? 'page' : 'false');

        // Update the leading icon color classes to match active/inactive state
        const icon = link.querySelector(':scope > [data-lucide], :scope > svg.lucide, :scope > svg');
        if (icon) {
            icon.classList.remove(...(isActive ? inactiveIconClasses : activeIconClasses));
            icon.classList.add(...(isActive ? activeIconClasses : inactiveIconClasses));
        }
    });
}

// Inisialisasi ikon saat pertama kali halaman dimuat
document.addEventListener('DOMContentLoaded', () => {
    refreshIcons();
    syncSidebarActiveState();
});
document.addEventListener('turbo:load', () => {
    refreshIcons();
    syncSidebarActiveState();
});
document.addEventListener('turbo:render', () => {
    refreshIcons();
    syncSidebarActiveState();
});
document.addEventListener('turbo:frame-load', refreshIcons);
document.addEventListener('alpine:initialized', refreshIcons);

Alpine.start();

