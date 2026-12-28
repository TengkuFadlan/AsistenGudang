# Asisten Gudang

<img width="948" height="547" alt="screenshot_20261225_195320-region" src="https://github.com/user-attachments/assets/8e068b53-6621-49df-a0ac-712e4a1a4765" />

Aplikasi web sederhana untuk manajemen dan pencatatan aset gudang yang dibangun menggunakan **Laravel** dan **Blade**.

## Latar Belakang

Ide proyek ini terinspirasi dari pengalaman saya saat magang di salah satu kementerian, di mana saya sempat belajar dan melihat cara kerja aplikasi **SIMAN Kemenkeu** (Sistem Informasi Manajemen Aset Negara) dalam mendokumentasikan aset negara—mulai dari pencatatan kode barang, kondisi barang, tanggal masuk, hingga dokumentasi fotonya.

Dari situ saya tertarik untuk membuat versi yang jauh lebih sederhana untuk skala gudang pribadi atau usaha kecil sambil mempraktikkan dasar-dasar Laravel (Eloquent, autentikasi, otorisasi, upload file, dan testing).

## Fitur Saat Ini

Gambar Dashboard
<img width="1447" height="1080" alt="screenshot_20261228_085536-region" src="https://github.com/user-attachments/assets/abe81e10-b0d5-43fe-9056-bfc90e79368e" />

Gambar Tanya AsistenGudang
<img width="1347" height="1080" alt="screenshot_20261228_085940-region" src="https://github.com/user-attachments/assets/f0b653d7-a8e3-49a8-855f-cde60f18b584" />

- **Autentikasi User**: Register, login, dan logout menggunakan email & password.
- **1 Gudang per User**: Setiap akun yang mendaftar otomatis dibuatkan satu gudang pribadi yang terisolasi dari user lain.
- **Dashboard Daftar Barang**: Menampilkan daftar barang yang ada di gudang user; setiap baris dapat diklik untuk membuka halaman detail. Dilengkapi fitur pengurutan (sort) berdasarkan nama barang (A–Z / Z–A), tanggal masuk gudang (terbaru / terlama), dan kondisi barang (`Baik` ke `Rusak Total` dan sebaliknya).
- **Detail Barang**: Menampilkan nama barang, kode barang (label unik per gudang), deskripsi, status kondisi (`Baik`, `Rusak Ringan`, `Rusak Berat`, `Rusak Total`), tanggal masuk gudang (input user), tanggal ditambahkan ke website (otomatis), serta foto-foto barang.
- **Kelola Barang (CRUD)**:
  - Menambah barang baru langsung ke dashboard gudang beserta upload banyak foto sekaligus.
  - Mengedit informasi barang, menambah foto baru, atau menghapus foto tertentu (kecuali tanggal ditambahkan ke website yang tetap otomatis dan tidak dapat diubah).
  - Menghapus barang beserta file fotonya dari gudang.
- **Chatroom Asisten Gudang (AI)**:
  - Halaman chat terpisah yang bisa diakses lewat tombol **Tanya Asisten Gudang** di dashboard.
  - AI otomatis membaca daftar, deskripsi, kondisi, dan tanggal masuk barang dari gudang milik user yang sedang login (*context injection*) untuk menjawab pertanyaan inventaris seperti jumlah barang, filter kondisi, analisis ketersediaan/setup barang, atau saran perbaikan.
  - Pembatasan topik lewat *system prompt* agar AI hanya menjawab pertanyaan seputar data dan pengelolaan gudang.
  - Riwayat percakapan tersimpan per user dan bisa dihapus kapan saja lewat tombol **Hapus Riwayat**.
  - Mendukung multi-provider lewat `.env` (`gemini`, `openai`, `claude`, `groq`, `openrouter`), dengan batas jumlah riwayat yang dikirim ke API (`AI_HISTORY_LIMIT`, default `5` pesan) dan *rate limit* `10` pesan/menit per user agar lebih hemat kuota API.

## Tech Stack

- **Backend**: PHP 8.3+, Laravel 13
- **Frontend**: Blade, Tailwind CSS v4, Vite
- **Database**: MySQL / MariaDB
- **Testing**: Pest

## Struktur Database

- `users` — data akun pengguna.
- `warehouses` — data gudang (relasi 1-ke-1 dengan `users`).
- `items` — data barang di dalam gudang (`warehouse_id`, `code`, `name`, `description`, `condition`, `entered_at`, `created_at`).
- `item_images` — menyimpan path foto-foto untuk setiap barang (relasi 1-ke-banyak dengan `items`).
- `chat_messages` — menyimpan riwayat percakapan antara user dan AI Asisten Gudang (relasi 1-ke-banyak dengan `users`).

## Cara Instalasi & Menjalankan Lokal

### Prasyarat
- PHP >= 8.3 (dengan ekstensi `pdo_mysql`, `gd`, `mbstring`, `fileinfo`)
- Composer
- Node.js & npm
- MySQL atau MariaDB

### Langkah-langkah

1. **Clone repository**
   ```bash
   git clone https://github.com/<username>/AsistenGudang.git
   cd AsistenGudang
   ```

2. **Install dependency PHP dan JavaScript**
   ```bash
   composer install
   npm install
   ```

3. **Salin file `.env` dan generate application key**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Buat database MySQL/MariaDB**
   Buat database baru bernama `asisten_gudang`, lalu sesuaikan kredensial di file `.env`:
   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=asisten_gudang
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. **Konfigurasi AI Chat (Opsional, diperlukan untuk fitur Tanya Asisten Gudang)**
   Atur provider, API key, dan model AI di file `.env`:
   ```dotenv
   AI_PROVIDER=gemini
   AI_API_KEY=your_api_key_here
   AI_MODEL=gemini-2.5-flash
   AI_BASE_URL=
   AI_HISTORY_LIMIT=5
   AI_TIMEOUT=30
   ```
   Provider yang didukung: `gemini`, `openai`, `claude`, `groq`, dan `openrouter`. `AI_BASE_URL` bisa dikosongkan kecuali ingin menggunakan endpoint custom.

6. **Buat symlink storage dan jalankan migrasi**
   ```bash
   php artisan storage:link
   php artisan migrate
   ```
   *(Opsional) Jalankan `php artisan migrate --seed` jika ingin mengisi akun contoh `test@example.com` dengan password `password` beserta beberapa data barang awal.*

7. **Build aset frontend dan jalankan server**
   ```bash
   npm run build
   php artisan serve
   ```
   Aplikasi dapat diakses di `http://localhost:8000`.

## Menjalankan Test

Proyek ini menggunakan Pest dengan database SQLite in-memory untuk pengujian:

```bash
php artisan test
```
