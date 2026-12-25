# MyRepublic Work Order

Aplikasi skripsi untuk mengelola Surat Tugas (Work Order) teknisi pelanggan PT. Eka Mas Republik.

## Kebutuhan lokal

- PHP 8.2 dengan ekstensi PDO MySQL, Mbstring, OpenSSL, Ctype, XML, Fileinfo, dan Tokenizer.
- Composer 2.
- MySQL dari XAMPP.
- Node.js hanya diperlukan bila aset frontend kelak dipindahkan ke Vite. Prototipe saat ini memuat CSS/JavaScript dari `public/assets`.

## Menjalankan aplikasi

1. Jalankan MySQL dari XAMPP Control Panel.
2. Jalankan `database/create_database.sql` di phpMyAdmin, atau buat database `myrepublic_work_order` secara manual.
3. Periksa `DB_USERNAME` dan `DB_PASSWORD` pada `.env`; isian awal memakai `root` tanpa password. Sesuaikan dengan konfigurasi MySQL lokal Anda.
4. Dari folder proyek, jalankan:

   ```powershell
   composer install
   php artisan key:generate
   php artisan migrate --seed
   php artisan serve
   ```

5. Buka `http://127.0.0.1:8000`.

Route `/` menyajikan login petugas dan `/dashboard` dilindungi autentikasi. Portal pengaduan pelanggan tersedia di `/pengaduan` dan dapat dibuka tanpa login. Pelanggan dapat mengirim laporan melalui formulir web atau WhatsApp Bot. Isi `WHATSAPP_CUSTOMER_NUMBER` pada `.env` dengan nomor Bot dalam format internasional tanpa tanda `+` agar tombol WhatsApp pada portal aktif. Kedua jalur membuat Work Order pada daftar yang sama dan menyimpan kanal sumber laporan.

Jalankan `php artisan migrate` setelah memperbarui aplikasi agar kolom kanal sumber dan nomor kontak Work Order tersedia. Jalankan melalui `php artisan serve`, bukan VS Code Live Server. Berkas `index.html` dan `dashboard.html` hanya mengarahkan ke route Laravel.

## Struktur penting

- `app/Models`: model pengguna, role, pelanggan, teknisi, dan Work Order.
- `database/migrations`: skema MySQL yang dikelola lewat Laravel Migration.
- `database/seeders/DatabaseSeeder.php`: empat role awal.
- `resources/views`: halaman Blade login dan dashboard.
- `public/assets`: CSS dan JavaScript antarmuka.
- `routes/web.php`: route web.

Lihat [DATABASE-STRUCTURE.md](DATABASE-STRUCTURE.md) untuk ringkasan tabel dan relasi.

## Fitur operasional yang sudah tersedia

- Empat role: Administrator, Dispatcher, Supervisor, dan Teknisi. Akses dibatasi di route dan diperiksa kembali di controller.
- Dispatcher membuat, mengatur, dan membatalkan Work Order. Pembatalan meminta alasan dan menyimpan riwayat; Work Order tidak dihapus.
- Teknisi menerima tugas, memulai pekerjaan, mengirim laporan, dan mengunggah maksimal lima foto/PDF per laporan. Lampiran disimpan di disk privat.
- Supervisor meninjau laporan, menyetujui pekerjaan, atau mengembalikannya kepada Teknisi dengan catatan.
- Notifikasi database dan pemeriksaan pembaruan otomatis tiap 30 detik tersedia di halaman aplikasi.
- Administrator mengelola akun dan status akses melalui menu Manajemen Akun. Role akun tidak dapat diubah setelah dibuat; buat akun baru dengan role yang tepat.

## Persiapan sebelum deployment produksi

Pengaturan `.env` lokal di XAMPP memang menggunakan `APP_ENV=local`, `APP_DEBUG=true`, dan HTTP. Jangan salin nilai itu ke server produksi. Atur `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` ke domain HTTPS, `SESSION_SECURE_COOKIE=true`, kredensial database produksi, dan `MAIL_MAILER` SMTP sebelum deployment. Reset kata sandi memakai email; nilai bawaan `MAIL_MAILER=log` hanya menulis tautan reset ke log dan tidak mengirim email.

Sebelum rilis, jalankan migrasi dan cache Laravel dari pipeline deployment, pastikan `APP_KEY` unik dan tidak berubah, aktifkan HTTPS, batasi izin tulis direktori `storage` dan `bootstrap/cache`, siapkan backup database dan lampiran, lalu tinjau log secara berkala. Lampiran berada di `storage/app/private` dan sebaiknya tidak dipindahkan ke disk publik.

Pembaruan otomatis saat ini memakai polling 30 detik, bukan WebSocket. Pengujian alur tersedia di `tests/Feature`; jalankan dengan database SQLite sementara:

```powershell
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = ':memory:'
php artisan test
Remove-Item Env:\DB_CONNECTION
Remove-Item Env:\DB_DATABASE
```
