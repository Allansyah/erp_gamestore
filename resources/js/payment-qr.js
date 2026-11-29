// Halaman pembayaran: gambar QRIS dari teks QR yang diberikan Xendit (dimuat hanya di halaman bayar).
import QRCode from 'qrcode';

document.querySelectorAll('canvas[data-qr-string]').forEach((canvas) => {
    const text = canvas.dataset.qrString || '';
    if (!text) return;
    QRCode.toCanvas(canvas, text, { width: Number(canvas.dataset.size || 260), margin: 2, errorCorrectionLevel: 'M' })
        .catch(() => { canvas.replaceWith(Object.assign(document.createElement('p'), { textContent: 'QR gagal dimuat. Muat ulang halaman.' })); });
});
