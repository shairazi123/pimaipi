# 🍲 Pimaipi Resepi

**Platform resepi Melayu moden — dibina dengan PHP 8 + MySQL, tanpa framework berat.**

[![Live Demo](https://img.shields.io/badge/Live%20Demo-pimaipi.my-C2410C?style=flat-square&logo=googlechrome&logoColor=white)](https://pimaipi.my)
[![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-4479A1?style=flat-square&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![License: MIT](https://img.shields.io/badge/License-MIT-green?style=flat-square)](LICENSE)
[![PHP Lint](https://github.com/shairazi123/pimaipi/actions/workflows/php-lint.yml/badge.svg)](https://github.com/shairazi123/pimaipi/actions/workflows/php-lint.yml)

Pimaipi Resepi ialah laman resepi berbahasa Melayu yang lengkap dengan panel admin, carian, kategori, ulasan pembaca, penilaian bintang, SEO terbina dalam, dan penjana resepi AI pilihan. Setiap resepi ditulis dengan sukatan yang jelas, langkah demi langkah, dan tip berguna supaya sesiapa sahaja boleh memasak di rumah.

> **Demo langsung:** [https://pimaipi.my](https://pimaipi.my)

![Halaman utama Pimaipi Resepi](docs/screenshots/home.png)

![Halaman butiran resepi](docs/screenshots/recipe.png)

---

## ✨ Ciri-ciri

- **Laman awam lengkap** — utama, semua resepi, kategori, carian, butiran resepi, tentang dan hubungi.
- **Resepi rawak** (`/rawak`) untuk pengguna yang tidak tahu hendak masak apa.
- **Reka bentuk tersendiri** — tema krim, terakota dan hijau, responsif sepenuhnya, tanpa Tailwind atau framework CSS.
- **SEO** — URL cantik, meta tag, Open Graph, JSON-LD `Recipe`, `sitemap.xml` dan RSS `feed.xml`.
- **Interaksi pembaca** — penilaian bintang, ulasan dengan semakan admin dan kiraan tontonan.
- **Panel admin** — dashboard, pengurusan resepi & kategori, ulasan, mesej, tetapan laman, akaun dan log AI.
- **Penjana resepi AI (pilihan)** — sokongan Google Gemini, OpenAI, OpenRouter, Groq, DeepSeek, Mistral dan mana-mana API serasi OpenAI; penjanaan gambar melalui Pollinations, OpenAI Images atau Gemini.
- **Automasi harian** — jana resepi melalui CLI cron / Windows Task Scheduler.
- **API pengeposan** — hantar resepi melalui `POST /api/ai-post.php` dengan kunci API dan had kadar.
- **Keselamatan** — PDO prepared statements, CSRF token, had kadar log masuk, pengesahan jenis fail muat naik dan sesi selamat.

---

## 🧰 Tech Stack

| Lapisan | Teknologi |
| --- | --- |
| Bahasa | PHP 8.0+ (diuji pada PHP 8.5) |
| Pangkalan data | MySQL 8 / MariaDB (PDO, utf8mb4) |
| Frontend | HTML5, CSS tersuai, JavaScript vanilla |
| Pelayan | Nginx + PHP-FPM, Apache (`.htaccess`) atau PHP built-in server |
| AI (pilihan) | Gemini, OpenAI, OpenRouter, Groq, DeepSeek, Mistral, dll. |

Tiada Composer, tiada Node.js, tiada dependency luar — cukup muat turun dan jalankan.

---

## 🚀 Mula Guna (Tempatan)

### Keperluan

- PHP **8.0+** dengan sambungan `pdo_mysql`, `curl`, `gd`, `fileinfo`, `json`, `openssl`
- MySQL **5.7+** atau MariaDB
- Akaun MySQL yang boleh `CREATE DATABASE` / `CREATE USER` (contoh: `root`)

### 1. Dapatkan kod

```bash
git clone https://github.com/shairazi123/pimaipi.git
cd pimaipi
```

### 2. Tetapkan konfigurasi

```bash
cp config/config.local.example.php config/config.local.php
```

Edit `config/config.local.php` dan isi `DB_*` serta `ROOT_DB_*` mengikut persekitaran anda. Fail ini **tidak** dijejak oleh Git.

### 3. Jalankan pemasangan (CLI)

```bash
php install.php
```

Pemasang akan mencipta pangkalan data, jadual, 6 kategori, 10 resepi contoh dan akaun admin. Kata laluan admin dijana secara rawak dan dipaparkan sekali sahaja — simpan sebaik sahaja ia muncul.

Pilihan melalui pemboleh ubah persekitaran:

```bash
PIMAIPI_ADMIN_USER=admin \
PIMAIPI_ADMIN_PASSWORD='kata-laluan-pilihan-anda' \
PIMAIPI_SITE_URL='http://localhost:8000' \
php install.php
```

### 4. Jalankan pelayan tempatan

```bash
php -S 127.0.0.1:8000 router.php
```

Buka [http://127.0.0.1:8000](http://127.0.0.1:8000). Panel admin boleh dicapai di `/admin/login.php`.

> `router.php` ialah router pembangunan untuk pelayan terbina dalam PHP. Ia menyekat akses kepada fail sensitif dan menghantar laluan cantik kepada `index.php`.

### Guna XAMPP / Laragon / Nginx

Letakkan projek dalam folder web (contoh `htdocs` atau `www`), cipta fail `config/config.local.php`, kemudian jalankan `php install.php` melalui terminal. Untuk Nginx, rujuk contoh siap sedia di [`deploy/nginx.conf.example`](deploy/nginx.conf.example). Untuk Apache, fail [`.htaccess`](.htaccess) sudah disertakan.

---

## ⚙️ Konfigurasi

Semua tetapan laman (nama, tagline, e-mel, media sosial, AI, iklan) boleh diubah melalui **Panel Admin → Tetapan**.

Konfigurasi persekitaran yang disokong:

| Pemboleh ubah | Kegunaan | Lalai |
| --- | --- | --- |
| `PIMAIPI_DB_HOST` | Hos MySQL | `127.0.0.1` |
| `PIMAIPI_DB_NAME` | Nama pangkalan data | `pimaipi_resepi` |
| `PIMAIPI_DB_USER` | Pengguna MySQL | `pimaipi_user` |
| `PIMAIPI_DB_PASS` | Kata laluan MySQL | kosong |
| `PIMAIPI_ROOT_DB_USER` | Akaun MySQL untuk pemasangan | `root` |
| `PIMAIPI_ROOT_DB_PASS` | Kata laluan akaun pemasangan | kosong |
| `PIMAIPI_ADMIN_USER` | Nama pengguna admin | `admin` |
| `PIMAIPI_ADMIN_PASSWORD` | Kata laluan admin (jika kosong, dijana rawak) | dijana |
| `PIMAIPI_SITE_URL` | URL laman semasa pemasangan | `http://localhost:8000` |
| `PIMAIPI_DEBUG` | Papar ralat (`1` / `0`) | `0` |

Nilai yang sama juga boleh ditetapkan sebagai pemalar dalam `config/config.local.php`.

---

## 🤖 Penjana Resepi AI (Pilihan)

Aktifkan melalui **Panel Admin → AI & Automasi**:

1. Pilih pembekal (Google Gemini, OpenAI, OpenRouter, Groq, DeepSeek, Mistral, dan lain-lain).
2. Isi Base URL, model dan kunci API pembekal.
3. Pilih sumber gambar: tiada, Pollinations (percuma), OpenAI Images atau Google Gemini Images.
4. Klik **Simpan & uji sambungan**, kemudian **Jana sekarang**.

Penjanaan automatik melalui CLI:

```bash
# Jana satu resepi (simpan sebagai draf, tanpa gambar)
php ai/generate.php --draft --no-image

# Pilihan lain
php ai/generate.php --force --quiet
```

Contoh cron harian (8 pagi):

```cron
0 8 * * * /usr/bin/php /var/www/pimaipi/ai/generate.php >> /var/www/pimaipi/storage/ai-cron.log 2>&1
```

### API Pengeposan Resepi

Hantar resepi melalui API menggunakan kunci `ai_post_key` (dijana semasa pemasangan dan boleh dijana semula di panel admin):

```bash
curl -X POST "https://pimaipi.my/api/ai-post.php" \
  -H "X-API-Key: KUNCI_ANDA" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Sambal Tumis Ikan Bilis",
    "category": "Lauk",
    "excerpt": "Sambal tumis pedas manis yang mudah dan cepat.",
    "ingredients": ["100 g ikan bilis", "10 tangkai cili kering", "5 ulas bawang merah"],
    "steps": ["Rendam cili kering 10 minit.", "Kisar cili dan bawang.", "Tumis hingga pecah minyak."],
    "prep_minutes": 10,
    "cook_minutes": 15,
    "servings": 4,
    "difficulty": "Mudah",
    "tags": ["sambal", "ikan bilis"]
  }'
```

Medan wajib: `title`, `ingredients`, `steps`. Respons berjaya: HTTP `201` dengan URL resepi yang dicipta.

---

## 🔐 Keselamatan & Penggunaan Produksi

- **Jangan sekali-kali commit** `config/config.local.php` atau kunci API. Fail tersebut sudah disenaraikan dalam `.gitignore`.
- Tukar kata laluan admin serta-merta selepas pemasangan dan gunakan kata laluan yang panjang serta unik.
- Folder `admin/` menggunakan nama laluan yang mudah diteka. Untuk produksi, **tukar nama folder** kepada laluan rahsia atau lindungi dengan had IP / HTTP Basic Auth di pelayan web.
- Guna HTTPS di produksi dan pastikan `APP_DEBUG` bernilai `false`.
- Konfigurasi pelayan contoh menyekat akses terus ke `config/`, `storage/`, `database/`, `ai/`, `install.php` dan fail sensitif lain. Pastikan peraturan ini aktif.
- Had kadar log masuk admin berfungsi di peringkat aplikasi dan (jika dikonfigurasi) di Nginx.
- Semua gambar yang dimuat naik disahkan melalui `finfo` dan `getimagesize`; PHP tidak dibenarkan berjalan dalam `uploads/`.
- Sandarkan pangkalan data dan folder `uploads/recipes/` secara berkala.

Jumpa masalah keselamatan? Sila buka *issue* atau hubungi pemilik repositori secara persendirian.

---

## 📁 Struktur Projek

```text
pimaipi/
├─ index.php                  # Front controller & router awam
├─ router.php                 # Router pelayan terbina dalam PHP (dev)
├─ install.php                # Pemasang CLI (disekat daripada web)
├─ .htaccess                  # Peraturan Apache
├─ admin/                     # Panel admin
├─ ai/                        # Enjin & CLI penjana resepi AI
├─ api/                       # Endpoint JSON (ulasan, penilaian, AI post, feed)
├─ assets/                    # CSS, JS dan imej awam
├─ config/
│  ├─ config.php              # Tetapan utama (membaca config.local.php / env)
│  ├─ config.local.example.php
│  └─ database.php            # Sambungan PDO
├─ database/
│  ├─ schema.sql              # Skema pangkalan data
│  └─ seed-images/            # Gambar contoh untuk pemasangan
├─ deploy/
│  └─ nginx.conf.example      # Contoh konfigurasi Nginx
├─ docs/screenshots/          # Tangkapan skrin untuk dokumentasi
├─ includes/                  # Fungsi teras, header, footer, komponen
├─ pages/                     # Paparan awam
├─ storage/                   # Log & data kadar had (tidak dijejak)
└─ uploads/recipes/           # Gambar resepi yang dimuat naik
```

---

## 🚢 Deployment Ringkas

1. Muat naik kod ke pelayan (atau `git pull`).
2. Cipta `config/config.local.php` dengan kredensial pangkalan data produksi.
3. Jalankan `php install.php` melalui SSH/CLI (laluan web `/install.php` disekat).
4. Tetapkan `root` pelayan web ke folder projek, guna HTTPS dan aktifkan peraturan keselamatan Nginx/Apache.
5. Pastikan `storage/` dan `uploads/recipes/` boleh ditulis oleh pengguna PHP.
6. Log masuk ke panel admin, tukar kata laluan, kemas kini tetapan laman dan URL.

---

## 📝 Nota

- Resepi contoh dihasilkan untuk demonstrasi; kredit gambar disimpan dalam medan `image_credit` setiap resepi. Semak hak penggunaan gambar sebelum menerbitkan kandungan baharu.
- Resepi yang dijana AI hendaklah disemak oleh manusia sebelum diterbitkan. Gunakan mod draf (`--draft` atau matikan **Terus terbitkan**) untuk kawalan kualiti.
- Kos dan had kadar API AI bergantung kepada pembekal masing-masing.

---

## 🤝 Menyumbang

Sumbangan dialu-alukan! Sila baca [CONTRIBUTING.md](CONTRIBUTING.md) untuk garis panduan. Untuk isu keselamatan, rujuk [SECURITY.md](SECURITY.md).

---

## 📄 Lesen

Diedarkan di bawah [Lesen MIT](LICENSE). Anda bebas menggunakan, mengubah dan mengedar projek ini dengan menyertakan notis hak cipta asal.
