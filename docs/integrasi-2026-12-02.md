# Integrasi branch ke develop — 2 Desember 2026

## Sumber

- Develop awal: `e4c60bf`.
- Backend: `origin/diaz` pada `ea21a2b` (18 commit belum masuk develop).
- Frontend: `origin/feat/fe-buyer-flow-and-library` pada `88485b5` (7 commit); seluruhnya sudah menjadi ancestor diaz.
- Semua branch remote lain sudah tercakup dalam develop awal.

## Penyelesaian 37 konflik

- Pertahankan admin yang memakai API/database, kontrol role, validasi, escaping, dan download lokal terautentikasi dari develop.
- Gabungkan validasi katalog, thumbnail tanpa duplikasi, keranjang, library, hashed remember token, verifikasi webhook dan Storage dari diaz.
- Pertahankan formulir upload yang benar-benar mengirim berkas ke backend. Formulir multi-gambar yang hanya menyimpan preview di browser tidak menggantikan upload server.
- Pertahankan profil/email kontak penjual, menu profil bersama, dan layout mobile dari develop.
- Pertahankan pagination terbaru penjual; perbaiki variabel JavaScript dan ringkasan transaksi agar memakai data controller.
- Halaman penarikan saldo/pengaturan komisi bawaan branch adalah prototipe localStorage. Label pratinjau menjelaskan bahwa belum ada pemindahan dana atau konfigurasi komisi di server.
- Upload runtime yang sempat ter-commit pada diaz dikeluarkan dari hasil integrasi.
- Skema lama dipertahankan sebagai referensi. Pengujian sekarang memakai fixture lokal kosong yang sesuai skema aplikasi Supabase.
- Gaya kode PHP dirapikan mengikuti pemeriksaan PSR-12 yang sudah diwajibkan CI.

## Konfigurasi dan database

- Deployment Instabox sebelumnya belum memiliki `seller_profiles.contact_email`, sehingga pengguna dengan sesi login mendapat HTTP 500.
- Terapkan hanya `ALTER TABLE public.seller_profiles ADD COLUMN IF NOT EXISTS contact_email varchar(254)` dari migrasi yang ada. Bagian RLS tidak dijalankan sebagai bagian perbaikan ini; tidak ada data yang dihapus.
- Bila `SUPABASE_URL` dan `SUPABASE_SERVICE_ROLE_KEY` tersedia, upload menggunakan Storage cloud. Bila belum lengkap, upload tetap memakai direktori lokal persisten dan download melewati endpoint terautentikasi.
- Key layanan hanya dipasang di environment server, tidak dikirim ke browser.
- Token remember-me sekarang disimpan sebagai hash. Cookie lama yang tidak cocok akan meminta login ulang.
- Deployment memakai release baru dan menyimpan symlink `previous` untuk rollback kode. Kolom nullable tambahan aman dipertahankan saat rollback.

## Pemeriksaan

- Composer install/validate.
- PHP lint sumber dan template; pemeriksaan PSR-12.
- PHPUnit: 18 tes, 78 assertion, termasuk state akun, kontak, token remember, filter katalog dan batas klaim gratis.
- Browser lokal pada database uji: login, simpan profil, validasi email, upload pending, dashboard, menu lintas halaman, layout 320/375/768/1280, modal keranjang, klaim gratis dan download ZIP, larangan unduh untuk tamu; tanpa error JavaScript.
- Tidak menjalankan transaksi pembayaran atau pencairan dana nyata.
