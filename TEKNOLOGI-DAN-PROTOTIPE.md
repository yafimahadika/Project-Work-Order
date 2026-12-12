# Teknologi dan rancangan awal prototipe

## Teknologi yang digunakan

| Bagian | Teknologi | Fungsi |
| --- | --- | --- |
| Bahasa backend | PHP 8.2+ | Menjalankan validasi, autentikasi, aturan Work Order, dan komunikasi dengan database. |
| Framework backend | Laravel 11/12 | Menyediakan pola MVC, routing, middleware, validasi, autentikasi, ORM, migration, dan struktur aplikasi. Pilih versi yang kompatibel dengan versi PHP pada komputer penelitian. |
| Bahasa frontend | HTML5, CSS3, JavaScript | Menyusun halaman, gaya visual, interaksi, dan responsivitas antarmuka. |
| CSS framework | Bootstrap 5 | Membantu membangun grid dan komponen responsif secara konsisten; gaya prototipe dapat dikustomisasi memakai CSS sendiri. |
| Ikon | Bootstrap Icons | Menyediakan ikon antarmuka seperti dashboard, notifikasi, pelanggan, dan Work Order. |
| Font | Poppins dan DM Sans | Poppins untuk judul/identitas visual yang tegas dan membulat; DM Sans untuk teks UI yang ringkas dan mudah dibaca. |
| Database | MySQL 8+ | Menyimpan akun, role, pelanggan, teknisi, Work Order, penugasan, laporan, lampiran, dan riwayat. |
| Server lokal | XAMPP | Menjalankan Apache dan MySQL untuk pengembangan dan demonstrasi lokal. Untuk Laravel gunakan PHP CLI dan `php artisan serve`, atau konfigurasi Apache virtual host. |
| Editor | Visual Studio Code | Menulis kode dan mengelola proyek. |
| Kontrol versi (disarankan) | Git | Mencatat perubahan kode dan memudahkan pemulihan versi. |

### Catatan arsitektur

Produksi skripsi sebaiknya memakai Laravel sebagai satu aplikasi MVC: Blade untuk halaman, controller untuk alur, model Eloquent untuk data, migration untuk skema, dan middleware/policy untuk akses role. Bootstrap 5 digunakan sebagai fondasi grid dan komponen; `assets/css/app.css` berisi gaya visual MyRepublic khusus. JavaScript pada prototipe ini hanya menangani interaksi antarmuka. Login saat ini simulasi, belum mengautentikasi pengguna atau menyimpan data.

## Rancangan tampilan

- Login memakai palet ungu MyRepublic, bidang ilustrasi roket, panel login terang, dan font Poppins/DM Sans.
- Dashboard mengikuti referensi field service: sidebar, ringkasan WO, filter status, tabel pekerjaan, diagram status, jadwal berikutnya, dan tindakan cepat.
- Konten memakai konteks PT. Eka Mas Republik dan Bahasa Indonesia. Nama, angka, dan pekerjaan pada dashboard merupakan data contoh untuk prototipe, bukan data operasional perusahaan.
- CSS responsif menyederhanakan sidebar dan kolom dashboard pada layar kecil. Filter status dan pencarian pada tabel dapat digunakan; tombol lain memberi respons prototipe.

## Menjalankan prototipe statis

Buka `index.html` di browser. Untuk backend Laravel, tahap setup berikutnya dapat menggunakan Composer dan Laravel setelah rancangan kebutuhan serta struktur data disepakati. Prototipe ini belum membuat autentikasi, role, penyimpanan database, maupun proses Work Order sungguhan.
