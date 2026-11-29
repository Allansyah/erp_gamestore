// Realtime (Laravel Reverb via Echo) — hanya dimuat di layout untuk pengguna login.
// Echo dimuat saat browser senggang agar tidak memperlambat tampil halaman; halaman lain menunggu event 'echo:ready'.
const start = () => import('./echo')
    .then(() => { window.dispatchEvent(new Event('echo:ready')); })
    .catch(() => { /* gagal memuat: chat tetap jalan lewat polling cadangan */ });

if ('requestIdleCallback' in window) {
    requestIdleCallback(start, { timeout: 1500 });
} else {
    setTimeout(start, 200);
}
