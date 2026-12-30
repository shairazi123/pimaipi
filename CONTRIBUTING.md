# Menyumbang / Contributing

Terima kasih kerana berminat untuk menyumbang kepada Pimaipi Resepi!

## Melaporkan Isu

- Buka *issue* dan terangkan masalah dengan jelas.
- Sertakan langkah untuk menghasilkan semula masalah (jika ada) dan versi PHP/MySQL anda.
- **Jangan** letakkan kredensial, kunci API atau data peribadi dalam isu.

## Menghantar Pull Request

1. *Fork* repositori dan cipta branch baharu daripada `main`.
2. Buat perubahan kecil dan fokus — satu PR untuk satu perkara.
3. Ikut gaya kod sedia ada (PHP 8, `declare(strict_types=1);`, fungsi bantuan dalam `includes/functions.php`).
4. Jalankan semakan sintaks sebelum menghantar:

   ```bash
   find . -name '*.php' -not -path './.git/*' -print0 | xargs -0 -n1 php -l
   ```

5. Uji perubahan secara tempatan menggunakan `php -S 127.0.0.1:8000 router.php`.
6. Pastikan tiada fail rahsia (`config/config.local.php`, log, kunci API) disertakan dalam commit.
7. Terangkan apa yang diubah dan mengapa dalam penerangan PR.

Dengan menyumbang, anda bersetuju bahawa sumbangan anda dilesenkan di bawah [Lesen MIT](LICENSE).
