# Dasar Keselamatan / Security Policy

## Versi yang Disokong

Keselamatan hanya dikemas kini untuk versi terkini pada branch `main`.

## Melaporkan Kerentanan

Jika anda menemui masalah keselamatan, **jangan** buka *issue* awam.

Sila gunakan ciri **Private vulnerability reporting** di tab *Security* repositori GitHub ini (jika tersedia), atau hubungi pemilik repositori secara persendirian melalui GitHub.

Sertakan:

- Penerangan ringkas tentang kerentanan
- Langkah untuk menghasilkan semula
- Kesan yang mungkin berlaku
- Cadangan pembaikan (jika ada)

Saya akan cuba memberi respons secepat mungkin. Terima kasih kerana membantu menjaga projek ini selamat.

## Amalan Terbaik untuk Pengendali Laman

- Jangan sekali-kali commit `config/config.local.php` atau kunci API.
- Guna HTTPS di produksi dan pastikan `APP_DEBUG` bernilai `false`.
- Tukar laluan `admin/` kepada nama rahsia atau lindunginya dengan had IP / HTTP Basic Auth.
- Sekat akses web kepada `config/`, `storage/`, `database/`, `ai/` dan `install.php`.
- Tukar kata laluan admin secara berkala dan gunakan kata laluan yang unik.
