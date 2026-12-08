# Jinan Atelier

Tema WordPress untuk situs Jinan Atelier. Template PHP menangani tampilan utama. Modul React dan TypeScript menambahkan interaksi portofolio, galeri, dan tur 360°.

## Persyaratan

- WordPress 6.5 atau lebih baru dengan PHP 8.0 atau lebih baru.
- Git dan akses ke repositori privat ini.
- Python 3.11 atau lebih baru untuk membuat paket ZIP.
- Node.js 22.12 atau lebih baru dengan npm untuk membangun ulang aset.

## Instalasi tema dari repo

1. Klon repositori dan buat paket instalasi. Repo sudah menyertakan bundel frontend hasil build, jadi langkah ini hanya membutuhkan Git dan Python.

   ```sh
   git clone https://github.com/Fernansurya39/jinan-atelier.git
   cd jinan-atelier
   python tools/package-wordpress.py
   ```

2. Buka **Tampilan → Tema → Tambah Tema Baru → Unggah Tema** di dasbor WordPress. Pilih `release/jinan-atelier.zip`, klik **Instal Sekarang**, lalu **Aktifkan**. Paket ini sudah memuat runtime dan aset interaktif. [Panduan tema WordPress](https://wordpress.org/documentation/article/work-with-themes/)
3. Pada salinan lokal atau staging Jinan, periksa halaman depan, menu utama, kategori proyek, galeri, tur 360°, pencarian, dan formulir kontak. Gunakan database, Media Library, dan plugin dari salinan Jinan yang diizinkan untuk mendapatkan konten serta integrasi situs yang lengkap. JetEngine menyediakan tipe konten `projects` dan taksonomi `kategori`. Alur pengiriman formulir Jinan menggunakan integrasi Elementor Pro yang sudah ada.

Jika Python tersedia melalui perintah `python3`, gunakan `python3 tools/package-wordpress.py`.

## Build ulang frontend

Jalankan dari root repo setelah mengubah sumber JavaScript, TypeScript, atau CSS.

```sh
cd plugin/jinan-interactive
npm ci
npm run build
cd ../..
python tools/package-wordpress.py
```

`npm ci` memasang dependensi berdasarkan lockfile. Build memeriksa tipe TypeScript, menghasilkan bundel dan manifest Vite di `plugin/jinan-interactive/dist/`, serta memperbarui `theme/jinan-atelier/assets/site.min.css` dan `site-home.min.css`. Pada Windows, gunakan `npm.cmd ci` dan `npm.cmd run build` jika PowerShell memblokir `npm.ps1`.

| Keluaran | Penggunaan |
| --- | --- |
| `release/jinan-atelier.zip` | Unggah melalui layar **Unggah Tema** di WordPress. |
| `release/jinan-atelier-staging.zip` | Ekstrak ke `wp-content/` pada salinan staging yang memakai plugin `jinan-interactive` dan MU plugin terpisah. Setelah ekstraksi, aktifkan plugin `Jinan Interactive` dan tema `Jinan Atelier`. WordPress memuat MU plugin secara otomatis. |
| `release/manifest.json` | Berisi ukuran dan SHA-256 kedua paket, serta hasil pemeriksaan integritas arsip dan berkas yang dirujuk manifest Vite. |

## Struktur repo

| Direktori | Isi |
| --- | --- |
| `theme/jinan-atelier/` | Template PHP, stylesheet, dan aset tema. |
| `plugin/jinan-interactive/` | Sumber React dan TypeScript, konfigurasi Vite, serta runtime WordPress. |
| `mu-plugins/` | Integrasi untuk lingkungan staging Jinan. |
| `tools/` | Skrip pengemasan WordPress. |

Simpan backup WordPress, database, `wp-config.php`, kredensial, dan arsip lokal di luar Git. Aturan `.gitignore` mengecualikan `release/` dan pola umum untuk konfigurasi lokal serta berkas backup.
