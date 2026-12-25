# Struktur database awal

Database aplikasi: `myrepublic_work_order`. Semua tabel dikelola dengan Laravel Migration.

| Tabel | Isi utama | Relasi |
| --- | --- | --- |
| `roles` | Administrator, Admin Operasional, Teknisi, Supervisor | Satu role dapat dimiliki banyak user. |
| `users` | Akun, kontak, kata sandi, status aktif | `role_id` mengarah ke `roles`. |
| `customers` | Identitas pelanggan dan alamat layanan | Satu pelanggan dapat memiliki banyak WO. |
| `technicians` | Kode pegawai, area layanan, ketersediaan | Profil teknisi mengarah ke satu user. |
| `work_orders` | Nomor WO, pelanggan, detail layanan, kanal sumber, nomor kontak, prioritas, status, jadwal | Terhubung ke pelanggan dan pembuat WO. Kanal sumber bernilai `web`, `whatsapp`, atau `manual`. |
| `work_order_assignments` | Teknisi yang ditugaskan, penerimaan, mulai dan selesai | Mengarah ke WO, teknisi, dan petugas penugasan. |
| `work_order_reports` | Ringkasan hasil, solusi, durasi, status verifikasi | Mengarah ke WO dan teknisi pelapor. |
| `work_order_attachments` | Path file, nama asli, tipe dan ukuran file | Mengarah ke WO, pengunggah, dan laporan (opsional). |
| `work_order_histories` | Perubahan status dan catatan | Mengarah ke WO dan user yang melakukan perubahan. |
| `notifications` | Notifikasi database Laravel dan kaitan WO opsional | Morph relation ke penerima notifikasi. |
| `sessions`, `cache`, `jobs`, `password_reset_tokens` | Infrastruktur bawaan Laravel | Mendukung sesi, cache, antrean, dan reset password. |

Status WO disimpan sebagai string agar alur mudah disesuaikan dengan hasil wawancara perusahaan. Kandidat awal: `pending_assignment`, `assigned`, `in_progress`, `pending_verification`, `completed`, `delayed`, dan `cancelled`. Status final perlu divalidasi pada tahap analisis kebutuhan.

Seeder hanya membuat empat role, tidak membuat akun contoh beserta password. Akun administrator dapat dibuat melalui fitur pengelolaan pengguna pada tahap autentikasi.
