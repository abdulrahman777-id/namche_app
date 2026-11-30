// Service worker, status offline, dan pembersihan salinan data saat keluar (FR-21).

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

const bersihkanSalinan = () => {
    try {
        if ('caches' in window) {
            caches.delete('sman6-data-v2');
        }
        navigator.serviceWorker?.controller?.postMessage({ tipe: 'bersihkan' });
    } catch (e) {
        // abaikan: pembersihan juga dilakukan header Clear-Site-Data dari server
    }
};

const bukaOffline = !navigator.onLine;
const akar = document.documentElement;

const tampilkanStatus = () => {
    const banner = document.getElementById('banner-offline');
    const offline = !navigator.onLine;
    akar.classList.toggle('offline', offline);
    if (banner) {
        banner.hidden = !offline;
    }
};

const peringatkan = () => {
    const banner = document.getElementById('banner-offline');
    if (banner) {
        banner.hidden = false;
        banner.classList.add('ring-2', 'ring-amber-500');
        setTimeout(() => banner.classList.remove('ring-2', 'ring-amber-500'), 1200);
        banner.scrollIntoView?.({ block: 'nearest' });
    }
};

window.addEventListener('offline', tampilkanStatus);
window.addEventListener('online', () => {
    tampilkanStatus();
    // Halaman yang dibuka dari salinan offline memuat token CSRF lama: muat ulang agar aksi tulis berfungsi.
    if (bukaOffline) {
        location.reload();
    }
});
document.addEventListener('DOMContentLoaded', tampilkanStatus);

// Aksi tulis dan interaksi server memerlukan koneksi: cegah dan beri pesan jelas saat offline.
document.addEventListener('submit', (e) => {
    if (e.target instanceof HTMLFormElement && e.target.getAttribute('action')?.endsWith('/keluar')) {
        bersihkanSalinan();
    }
    if (!navigator.onLine) {
        e.preventDefault();
        e.stopImmediatePropagation();
        peringatkan();
    }
}, true);

document.addEventListener('click', (e) => {
    const sasaran = e.target instanceof Element ? e.target.closest('[wire\\:click], [wire\\:submit]') : null;
    if (sasaran && !navigator.onLine) {
        e.preventDefault();
        e.stopImmediatePropagation();
        peringatkan();
    }
}, true);
