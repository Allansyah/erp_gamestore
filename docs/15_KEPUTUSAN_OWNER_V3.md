# Keputusan Owner V3 — Daftar Pertanyaan

**Untuk:** owner. **Status:** Step 3. Dijawab sebagian 28-11-2026 (A1, A2, B1, B6 + UAT Phase 3–5 sudah dilakukan owner, masih ada bug). Bagian lain (aturan bisnis modul V3, Prioritas 2–3) **ditunda atas keputusan owner**. Setelah lengkap, jawaban dirangkum ke `docs/16_BUSINESS_RULES_V3.md`, lalu menjadi dasar `docs/17_PRD_V3.md` (Step 4).
**Dasar:** `14_AUDIT_PROJECT_V3.md`, `13_RANCANGAN_ARSITEKTUR_V3.md`, `11_BRAINSTORM_FITUR_USULAN.md`, `01_RINGKASAN_PROJECT.md`.

**Cara menjawab:** tulis pilihan di baris **Jawaban owner**, misalnya `B` atau `A, tapi …`. Boleh menjawab "ikut rekomendasi" untuk satu modul sekaligus. Aturan existing (refund 100%, komplain akun 3 hari, SLA 24 jam/2×24 jam, chat 24 jam, auto-selesai joki 3 hari, batas bayar 10 menit, tanpa denda penjoki, ban manual, top-up off) **tetap berlaku** kecuali Anda menulis perubahan.

Format tiap keputusan: **Masalah → Pilihan (+/−) → Rekomendasi → Risiko → Konflik dengan aturan existing.**

---

## A. Fondasi teknis (dijawab lebih dulu, karena memengaruhi semua modul)

### A1. Upgrade Laravel
- **Masalah:** Laravel 11 punya celah keamanan yang tidak diperbaiki lagi. Upgrade ke 12.74 sudah lulus 179 test di branch `phase-5-laravel12`.
- **Pilihan:** A) Upgrade sekarang, sebelum modul V3 (+ aman, tidak membangun dua kali; − perlu cek manual halaman admin). B) Upgrade menjelang online (+ fokus fitur dulu; − fitur V3 dibangun di versi lama lalu diuji ulang). C) Tidak upgrade (− tidak aman untuk production).
- **Rekomendasi:** **A**.
- **Risiko:** tampilan DataTables admin bisa berubah kecil; rollback mudah (kembali ke branch lama).
- **Konflik:** keputusan lama "jangan upgrade dulu" → perlu dicabut.
- **Jawaban owner (28-11-2026):** **C — tidak upgrade** (tetap Laravel 11). Risiko advisory diterima owner; mitigasi CRLF email sudah ada; ditinjau ulang sebelum online.

### A2. Hosting production
- **Masalah:** cron, worker antrean, dan chat realtime butuh proses yang berjalan terus.
- **Pilihan:** A) VPS 2 vCPU/2–4 GB + Nginx + Supervisor (+ semua fitur termasuk Reverb; − perlu dikelola, ±Rp100–300 rb/bulan). B) Panel terkelola berbasis daemon (mis. Forge + VPS) (+ lebih mudah; − biaya tambahan). C) Shared hosting (+ murah; − tanpa worker/Reverb yang andal, email & tugas otomatis berisiko tidak jalan).
- **Rekomendasi:** **A** (atau B bila ingin lebih praktis).
- **Risiko:** C membuat email/expire/auto-selesai tidak berjalan dan chat hanya polling.
- **Konflik:** batasan existing "hosting wajib cron + worker" → C bertentangan.
- **Jawaban owner (28-11-2026):** **Server sendiri** yang dibangun tim owner (setara VPS). Perlu konfirmasi tim: Supervisor/systemd untuk queue & Reverb, Nginx proxy WebSocket, cron.

### A3. Performance budget
- **Masalah:** butuh target terukur sebelum menyebut website "cepat".
- **Pilihan:** A) Pakai usulan `13_RANCANGAN_ARSITEKTUR_V3.md` §6.3 (LCP ≤ 2,5 s, katalog p95 ≤ 500 ms, admin p95 ≤ 2 s, polling chat ≤ 150 ms, regresi ≤ 10%/fase). B) Lebih longgar dulu, lalu diperketat setelah baseline. C) Tetapkan setelah baseline diukur.
- **Rekomendasi:** **A sebagai target, C untuk angka final** (ukur dulu, lalu kunci).
- **Risiko:** target tanpa baseline bisa tidak realistis untuk hosting murah.
- **Jawaban owner:** (sebutkan juga perkiraan volume 12 bulan: jumlah akun stok, order/bulan, pengguna aktif bersamaan)

### A4. Retensi data
- **Masalah:** berapa lama chat, lampiran, log, dan data order disimpan (privasi vs bukti sengketa).
- **Pilihan:** A) Transaksi & refund disimpan permanen (kebutuhan keuangan); chat & lampiran 1 tahun; log aktivitas 2 tahun; notifikasi 6 bulan. B) Semua permanen (+ lengkap; − storage & risiko privasi). C) Lebih pendek (chat 3–6 bulan).
- **Rekomendasi:** **A**, dengan penghapusan otomatis terjadwal untuk chat, lampiran, dan notifikasi lama.
- **Risiko:** menghapus terlalu cepat menghilangkan bukti komplain/refund.
- **Jawaban owner:**

### A5. Backup
- **Pilihan:** A) Backup DB harian + `storage/app` mingguan, disimpan di luar server, retensi 14–30 hari, uji restore bulanan. B) Mengandalkan backup bawaan hosting.
- **Rekomendasi:** **A** (RPO 24 jam, RTO 4 jam).
- **Jawaban owner:**

---

## B. Feature Management Center (FMC) & hak akses

### B1. Siapa boleh mengubah status fitur
- **Pilihan:** A) Superuser & Administrator untuk fitur biasa; **fitur sensitif hanya Superuser** (finance, payout, 2FA, pengaturan toko, gateway, mode chat realtime). B) Keduanya untuk semua fitur. C) Hanya Superuser.
- **Rekomendasi:** **A**.
- **Risiko:** B → Administrator bisa mematikan fitur keuangan tanpa sepengetahuan owner.
- **Jawaban owner (28-11-2026):** **Superuser & Administrator disamakan dulu** (keduanya boleh semua), ditinjau ulang nanti.

### B2. Status default fitur
- **Pilihan:** A) Fitur existing tetap **Enabled**, fitur baru **Disabled** sampai Anda aktifkan. B) Fitur baru langsung **Internal Testing** (hanya staf).
- **Rekomendasi:** **A, lalu B** saat uji coba (fitur baru diuji staf dulu sebelum dibuka ke pembeli).
- **Jawaban owner:**

### B3. Kewajiban saat fitur dimatikan
- **Masalah:** apa yang terjadi pada pesanan, refund, poin, atau komisi yang sedang berjalan.
- **Pilihan:** A) Aktivitas **baru** ditolak; kewajiban **lama** selalu diselesaikan (pembayaran, refund, pengerjaan joki, komisi terutang, poin yang sudah didapat). B) Semua dibekukan sampai fitur aktif lagi.
- **Rekomendasi:** **A** (B merugikan pembeli dan bertentangan dengan SLA refund).
- **Konflik:** B bentrok dengan SLA refund 2×24 jam.
- **Jawaban owner:**

### B4. Perilaku ulasan & chat saat dimatikan
- **Pilihan ulasan:** A) Tulis ulasan baru ditutup, ulasan lama tetap tampil. B) Semua disembunyikan.
- **Pilihan chat:** A) Chat bantuan baru ditutup, chat pesanan yang berjalan tetap bisa dipakai. B) Semua chat ditutup (pembeli dialihkan ke WhatsApp).
- **Rekomendasi:** ulasan **A**, chat **A**.
- **Jawaban owner:**

### B5. Konfirmasi tindakan sensitif
- **Pilihan:** A) Alasan wajib + ketik ulang nama fitur untuk fitur sensitif + notifikasi ke semua Superuser/Administrator. B) Cukup konfirmasi klik.
- **Rekomendasi:** **A**.
- **Jawaban owner:**

### B6. Kewenangan Administrator vs Superuser (umum)
- **Masalah:** saat ini Administrator punya hampir semua akses.
- **Pilihan:** A) Tetap luas, kecuali: menyetujui payout/komisi, mengubah fitur sensitif, mengubah setting toko, dan mengelola 2FA staf lain → hanya Superuser. B) Tetap seperti sekarang. C) Buat role baru yang lebih sempit (CS, Finance, Marketing) dan batasi Administrator.
- **Rekomendasi:** **A sekarang, C saat sudah ada pegawai** (role CS/Finance/Marketing disiapkan tetapi belum dipakai).
- **Jawaban owner (28-11-2026):** **Sama dulu** (seperti B1), ditinjau ulang nanti.

### B7. Role lama Manager & Sales
- **Pilihan:** A) Dipertahankan tanpa pengguna, izin dibekukan (tidak dipakai). B) Dipetakan ulang menjadi Finance/Marketing. C) Dihapus (butuh izin karena aturan "jangan hapus role lama").
- **Rekomendasi:** **A**, lalu **B** saat ada kebutuhan.
- **Jawaban owner:**

---

## C. Pesanan, inventaris & harga

### C1. Order Management (antrean gabungan)
- **Pertanyaan:** perlu (a) catatan internal per order, (b) prioritas (normal/urgent), (c) invoice PDF untuk pembeli?
- **Rekomendasi:** a ✅, b ✅, c ✅ (invoice dari data snapshot; nomor invoice = nomor order).
- **Risiko:** invoice tidak boleh dibuat untuk tagihan yang belum lunas.
- **Jawaban owner:**

### C2. Inventaris akun
- **Pertanyaan:** (a) ambang "stok menipis" per game; (b) usia stok dianggap lama setelah berapa hari (usul 60 hari); (c) impor massal lewat CSV/Excel dengan pratinjau; (d) akun yang tidak laku diarsipkan otomatis?
- **Rekomendasi:** a = 3 akun, b = 60 hari, c ✅ (wajib pratinjau + validasi + transaksi atomik), d ❌ (arsip manual).
- **Risiko:** impor massal bisa memasukkan kredensial salah/ganda → deteksi duplikat wajib. Pastikan jual-beli akun diizinkan oleh aturan publisher game.
- **Jawaban owner:**

### C3. Harga & margin minimum
- **Masalah:** voucher/diskon bisa membuat penjualan rugi.
- **Pilihan:** A) Margin minimum per lini (mis. akun ≥ 10% di atas modal), dicek server saat checkout. B) Tanpa batas.
- **Rekomendasi:** **A** (angka persen ditentukan Anda).
- **Jawaban owner:** (angka margin minimum akun: …%)

### C4. Smart Joki Calculator
- **Masalah:** saat ini harga joki tetap per layanan.
- **Pilihan:** A) Tetap harga paket (sekarang). B) Kalkulator per rank/bintang (rank awal → target × tarif per tingkat), dihitung server dan disimpan sebagai snapshot. C) Harga custom/nego lewat admin.
- **Rekomendasi:** **B untuk game yang strukturnya jelas (mis. ML)**, A tetap ada untuk paket lain; C ditunda.
- **Risiko:** salah tarif = rugi → tarif diatur admin, riwayat harga tercatat, tagihan aktif tidak berubah.
- **Konflik:** mengubah aturan "harga joki tetap" → butuh persetujuan Anda.
- **Jawaban owner:** (bila B: game apa, satuan apa — bintang/tier/rank)

---

## D. Joki: tenaga kerja, komisi & payout

### D1. Sistem komisi penjoki
- **Pilihan:** A) Persentase dari harga order (mis. 60–70% untuk penjoki). B) Nominal tetap per layanan. C) Gaji bulanan (komisi tidak dicatat sistem). D) Belum perlu (owner mengerjakan sendiri).
- **Rekomendasi:** **A** (sederhana, otomatis tercatat; persen ditentukan Anda), atau **D** sampai mulai merekrut.
- **Konflik:** aturan "tanpa denda/potongan komisi". Komisi **baru** boleh, tetapi tidak boleh dipotong sebagai hukuman.
- **Jawaban owner:** (persentase …%)

### D2. Kapan komisi menjadi hak penjoki
- **Pilihan:** A) Saat order **Selesai** (konfirmasi pembeli atau auto-selesai 3 hari). B) Saat bukti dikirim.
- **Rekomendasi:** **A**.
- **Order dibatalkan + refund 100%:** komisi = 0 (rekomendasi). Atau dibayar sebagian bila sudah dikerjakan (perlu angka Anda).
- **Order dilepas/dialihkan:** komisi hanya untuk penjoki yang menyelesaikan (rekomendasi).
- **Jawaban owner:**

### D3. Pembayaran komisi (payout)
- **Pilihan:** A) Mingguan, transfer manual + bukti, disetujui Superuser. B) Bulanan. C) Per order.
- **Rekomendasi:** **A** (minimal penarikan, mis. Rp50.000).
- **Risiko:** salah transfer → wajib referensi + bukti seperti refund.
- **Jawaban owner:**

### D4. Kapasitas & penugasan
- **Pertanyaan:** batas order aktif per penjoki (usul 3)? Penugasan otomatis atau tetap manual?
- **Rekomendasi:** batas 3; penugasan **manual dengan saran sistem** (penjoki dengan beban terendah & spesialisasi game).
- **Jawaban owner:**

---

## E. Keuangan & partner

### E1. Biaya gateway Xendit
- **Pilihan:** A) Admin mengisi tarif per metode (mis. VA Rp4.000, QRIS 0,7%) → laporan menghitung otomatis. B) Impor laporan settlement Xendit (CSV) untuk biaya aktual.
- **Rekomendasi:** **A dulu, B kemudian** untuk rekonsiliasi.
- **Konflik:** tidak boleh menjadi sumber status pembayaran kedua.
- **Jawaban owner:**

### E2. Pengeluaran operasional & laba
- **Pertanyaan:** perlu pencatatan pengeluaran (iklan, hosting, gaji) dan laporan "laba sebelum pajak"? Metode: kas sederhana (A) atau akrual (B)?
- **Rekomendasi:** **A, kas sederhana**; akuntan untuk pelaporan pajak.
- **Jawaban owner:**

### E3. Partner bisnis / bagi hasil
- **Pertanyaan:** apakah ada partner/investor yang berhak atas bagian laba?
- **Pilihan:** A) Tidak ada (fitur tidak dibuat). B) Ada → persentase bagi hasil dari laba bersih bulanan, hanya terlihat oleh Superuser.
- **Rekomendasi:** **A** kecuali memang ada perjanjian tertulis.
- **Jawaban owner:**

---

## F. Marketing: voucher, membership, poin, referral

### F1. Voucher & diskon
- **Pertanyaan:** jenis (nominal/persen), batas per user, kuota total, masa berlaku, khusus lini tertentu, boleh digabung dengan promo lain?
- **Rekomendasi:** nominal & persen (dengan batas maksimum), 1× per user, **tidak bisa digabung**, wajib lolos margin minimum (C3).
- **Refund pesanan bervoucher:** refund **100% dari yang benar-benar dibayar** (bukan harga normal). Voucher **hangus** (tidak dikembalikan), kecuali refund karena kesalahan toko → voucher dikembalikan.
- **Konflik:** mempertegas aturan "refund 100%" = dari nominal dibayar.
- **Jawaban owner:**

### F2. Membership
- **Pilihan:** A) Level otomatis berdasarkan total belanja 12 bulan (Bronze/Silver/Gold) dengan benefit diskon kecil. B) Membership berbayar. C) Tidak ada.
- **Rekomendasi:** **A** (tanpa biaya, mendorong pembelian ulang).
- **Jawaban owner:** (ambang & benefit per level bila A)

### F3. Loyalty point
- **Pertanyaan:** konversi (usul 1 poin per Rp1.000 dibayar), nilai tukar (usul 1 poin = Rp10 potongan), masa berlaku (usul 12 bulan), maksimal potongan per transaksi (usul 20%).
- **Aturan yang disarankan:** poin diberikan saat pesanan **selesai**; **dibatalkan otomatis** bila refund; poin bukan uang, tidak bisa dicairkan atau dipindahkan; menu "Saldo & Point" menampilkan poin saja (tanpa saldo uang).
- **Konflik:** tidak boleh mengurangi refund yang menjadi hak pembeli. Poin yang dipakai dikembalikan saat refund.
- **Jawaban owner:**

### F4. Referral (pembeli ajak pembeli)
- **Pilihan:** A) Pengajak & teman mendapat poin/voucher setelah transaksi pertama teman **selesai**. B) Komisi uang. C) Tidak ada.
- **Rekomendasi:** **A** (risiko fraud lebih kecil dibanding uang).
- **Anti-fraud:** tidak boleh mengajak diri sendiri (email/perangkat/rekening sama), ditinjau sebelum hadiah dicairkan.
- **Jawaban owner:**

### F5. Affiliate (kreator/partner promosi)
- **Pertanyaan:** komisi berapa persen, setelah masa tunggu berapa hari (usul 7 hari setelah selesai, melewati batas komplain), payout manual oleh Superuser, minimal pencairan, perlakuan pajak.
- **Rekomendasi:** mulai **setelah** referral berjalan; komisi 3–5%, masa tunggu 7 hari, payout bulanan.
- **Jawaban owner:**

### F6. Email marketing & segmentasi pelanggan
- **Masalah:** kuota Brevo gratis ±300/hari dipakai email transaksi.
- **Pilihan:** A) Email promosi **hanya untuk yang setuju (opt-in)**, lewat akun/kuota terpisah atau paket berbayar; email transaksi selalu prioritas. B) Tanpa email promosi; promosi lewat banner & notifikasi di website.
- **Rekomendasi:** **B dulu**, A setelah ada daftar opt-in & paket email.
- **Segmentasi:** pelanggan baru / kembali / tidak aktif 90 hari / nilai belanja tinggi (otomatis) + tag manual.
- **Jawaban owner:**

---

## G. Layanan pelanggan, garansi & refund

### G1. Garansi akun
- **Masalah:** saat ini hanya refund 100% dalam 3 hari.
- **Pilihan:** A) Tetap (refund saja). B) Tambah opsi **penggantian akun setara** dalam 3 hari (pembeli memilih refund atau ganti). C) Garansi diperpanjang (mis. 7 hari) dengan syarat (akun tidak diubah pembeli dalam hal tertentu).
- **Rekomendasi:** **B** (tetap dalam 3 hari; refund tetap tersedia).
- **Konflik:** C mengubah batas 3 hari.
- **Jawaban owner:**

### G2. Refund
- **Pertanyaan:** tetap 100% untuk semua kasus? Perlu partial refund?
- **Rekomendasi:** **tetap 100%** (aturan existing); partial refund tidak dibuat.
- **Jawaban owner:** (cukup "tetap" bila tidak berubah)

### G3. Support ticket
- **Pertanyaan:** tiket terpisah dari chat, atau chat yang diberi status (baru/diproses/selesai) + penugasan staf? CSAT (rating layanan 1–5 setelah selesai)?
- **Rekomendasi:** **chat yang diberi status + penugasan + quick reply** (tidak membuat sistem kedua); CSAT ✅.
- **Jawaban owner:**

---

## H. Konten, notifikasi & keamanan

### H1. CMS
- **Pertanyaan:** siapa yang boleh mengubah banner/beranda/FAQ (Administrator?) dan kebijakan (hanya Superuser?). Perlu alur draf → pratinjau → terbit?
- **Rekomendasi:** banner/FAQ = Administrator; halaman kebijakan = Superuser; draf + pratinjau ✅.
- **Jawaban owner:**

### H2. Notifikasi tambahan
- **Pertanyaan:** pembeli boleh mengatur preferensi notifikasi? Ringkasan harian bisnis untuk owner (in-app/email)?
- **Rekomendasi:** preferensi hanya untuk notifikasi promosi (notifikasi transaksi selalu aktif); ringkasan harian in-app.
- **Jawaban owner:**

### H3. Keamanan staf
- **Pertanyaan:** 2FA (aplikasi authenticator) wajib untuk Superuser & Administrator? Pemulihan bila HP hilang?
- **Rekomendasi:** wajib; pemulihan via kode cadangan sekali pakai + reset oleh Superuser lain (atau lewat server untuk owner).
- **Jawaban owner:**

---

## I. Chat realtime (kebutuhan baru)

### I1. Mode chat
- **Pilihan:** A) **Hybrid**: Reverb (WebSocket) + polling cadangan otomatis, mode diatur di FMC (Superuser). B) Polling saja (sekarang). C) Layanan Pusher berbayar sebagai pengganti server Reverb.
- **Rekomendasi:** **A bila hosting VPS (A2 = A/B)**; default saat peluncuran = polling, lalu dinaikkan ke hybrid setelah monitoring siap.
- **Risiko:** proses Reverb mati → otomatis kembali ke polling (dirancang tanpa kehilangan pesan).
- **Jawaban owner:**

### I2. Detail realtime
- **Pertanyaan:** indikator "sedang mengetik"/online di rilis pertama? Broadcast langsung (lebih cepat) atau lewat antrean?
- **Rekomendasi:** mengetik/online **ditunda**; broadcast **langsung** (latensi rendah, tidak bergantung worker).
- **Jawaban owner:**

---

## J. Top-up
### J1. Aktivasi top-up (Phase 6)
- **Status:** tetap terkunci. Syarat: supplier dipilih (Ditusi atau lain), kontrak & sandbox, markup, saldo deposit, kebijakan refund top-up, izin live tertulis.
- **Pertanyaan:** apakah top-up masuk target V3, atau tetap menunggu setelah V3 stabil?
- **Rekomendasi:** **setelah V3 inti stabil**; FMC tetap menampilkan top-up "terkunci".
- **Jawaban owner:**

---

## Ringkasan rekomendasi (bila Anda menjawab "ikut rekomendasi semua")
A1 upgrade sekarang · A2 VPS · A3 target usulan + kunci setelah baseline · A4 transaksi permanen, chat 1 thn, log 2 thn · A5 backup harian · B1 fitur sensitif hanya Superuser · B2 baru = disabled → internal testing · B3 kewajiban lama tetap diselesaikan · B4 ulasan lama tampil, chat order tetap jalan · B5 alasan + ketik ulang · B6 Administrator luas kecuali payout/fitur sensitif/settings/2FA · B7 Manager/Sales dibekukan · C1 catatan + prioritas + invoice · C2 3 akun / 60 hari / impor dengan pratinjau · C3 margin minimum (angka dari Anda) · C4 kalkulator untuk game terstruktur · D1 komisi % (angka dari Anda) · D2 saat selesai, refund = 0 · D3 mingguan · D4 maks 3 order, saran sistem · E1 tarif manual → impor settlement · E2 kas sederhana · E3 tidak ada partner · F1 tidak bisa digabung, voucher hangus kecuali kesalahan toko · F2 level otomatis · F3 1 poin/Rp1.000, 1 poin = Rp10, 12 bulan, maks 20% · F4 referral berbasis poin · F5 affiliate setelah referral · F6 tanpa email promosi dulu · G1 tambah opsi ganti akun dalam 3 hari · G2 tetap 100% · G3 chat berstatus + CSAT · H1 banner/FAQ Administrator, kebijakan Superuser · H2 preferensi hanya promosi · H3 2FA wajib · I1 hybrid (default polling dulu) · I2 tanpa indikator mengetik, broadcast langsung · J1 top-up setelah V3 inti.

Angka yang **tetap harus Anda isi sendiri** walau mengikuti rekomendasi: margin minimum (C3), persen komisi penjoki (D1), ambang & benefit membership (F2), komisi affiliate (F5), perkiraan volume 12 bulan (A3).
