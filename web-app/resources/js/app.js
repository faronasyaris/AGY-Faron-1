import Alpine from 'alpinejs';
import { createIcons, icons } from 'lucide';

window.Alpine = Alpine;

window.refreshLucideIcons = () => {
    createIcons({ icons });
};

window.formatRupiah = (amount, signed = false) => {
    const val = Math.round(Number(amount || 0));
    const abs = Math.abs(val).toLocaleString('id-ID');
    if (signed) {
        if (val > 0) return '+Rp.' + abs;
        if (val < 0) return '-Rp.' + abs;
        return 'Rp.0';
    }
    return (val < 0 ? '-Rp.' : 'Rp.') + abs;
};

document.addEventListener('DOMContentLoaded', () => {
    window.refreshLucideIcons();
});

document.addEventListener('alpine:initialized', () => {
    window.refreshLucideIcons();
});

Alpine.start();

// Register PWA Service Worker
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
