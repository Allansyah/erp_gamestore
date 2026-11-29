import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Realtime (Reverb/Echo) hanya dimuat untuk pengguna yang login dan setelah halaman siap,
// agar pengunjung biasa tidak membuka koneksi WebSocket (hemat & cepat). Lihat resources/js/echo.js.
if (document.querySelector('meta[name="realtime"]')) {
    const start = () => import('./echo');
    'requestIdleCallback' in window ? requestIdleCallback(start, { timeout: 2000 }) : setTimeout(start, 300);
}
