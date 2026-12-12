# Bot Komplain WhatsApp Lokal

Bot ini berjalan di laptop: OpenWA menerima pesan WhatsApp, Ollama (`qwen2.5:3b`) mengekstrak data komplain, lalu Laravel mencatat Work Order setelah pelanggan membalas **YA** pada ringkasan. Percakapan dan sesi WA disimpan lokal di folder yang diabaikan Git.

## Prasyarat

- Node.js 22.21.1 atau lebih baru.
- Ollama aktif dengan model `qwen2.5:3b` (`ollama list`).
- Laravel berjalan di `http://127.0.0.1:8000`, MySQL aktif, dan migration sudah diterapkan.
- Akun Dispatcher aktif di database.
- WhatsApp pada akun yang akan ditautkan dapat membuka **Perangkat tertaut**.

## Persiapan satu kali

1. Salin `.env.example` menjadi `.env`.
2. Isi `ALLOWED_TESTERS` dengan nomor penguji dari HP/akun WhatsApp lain, format internasional tanpa tanda `+`, misalnya `6281234567890`. Bot lokal sengaja mengabaikan semua nomor yang tidak ada di daftar ini.
3. Dari folder `whatsapp-bot`, jalankan `npm install`.
4. Pada terminal Laravel, dari folder utama proyek, jalankan `php artisan migrate`.

## Menjalankan

Buka tiga terminal PowerShell:

1. Folder proyek: `php artisan serve --host=127.0.0.1 --port=8000`
2. Folder `whatsapp-bot`: `npm run start:openwa`. Pindai QR melalui WhatsApp **Perangkat tertaut** pada akun yang digunakan sebagai bot. API OpenWA hanya bind ke `127.0.0.1`.
3. Folder `whatsapp-bot`: `npm run start:bot`.

Kirim pesan dari nomor penguji yang sudah diizinkan. Setelah ID layanan dan profil pelanggan dikonfirmasi, bot menampilkan pilihan jenis pekerjaan aktif dari Laravel. Pelanggan memilih nomor lalu menceritakan kendala. Bot menawarkan foto opsional dan meminta konfirmasi; Work Order baru dibuat setelah balasan `YA`.

## Kontrol lokal

- `RESET` atau `BATAL` mereset sesi penguji.
- Foto dibatasi ke JPG/PNG/WebP hingga 5 MB.
- Jika data pelanggan belum terdaftar, aplikasi membuat data pelanggan baru dengan catatan agar Dispatcher memverifikasinya.
- Jangan commit `.env`, `.data`, `.session`, QR, token API, atau data percakapan.
- OpenWA tidak resmi/berafiliasi dengan Meta. Gunakan akun uji dan hanya kontak penguji yang diizinkan. Jangan gunakan bot ini untuk pesan massal atau produksi.

## Troubleshooting

- `Layanan AI lokal belum siap`: pastikan `ollama list` menampilkan `qwen2.5:3b` dan `http://127.0.0.1:11434` dapat diakses.
- `401` saat membuat WO: nilai `WHATSAPP_BRIDGE_TOKEN` pada `.env` utama dan `whatsapp-bot/.env` harus sama.
- OpenWA membaca API key dari `wa.config.mjs`; key tidak perlu disertakan pada command line.
- Bot tidak menjawab: cek `ALLOWED_TESTERS`, pastikan pesan dikirim dari nomor itu, pesan bukan dari akun bot sendiri/grup, dan ketiga terminal masih berjalan.
- Jangan membuka port 8080 ke jaringan publik. Easy API OpenWA diikat ke loopback dan memakai API key.
