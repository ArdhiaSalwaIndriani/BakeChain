<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
# BakeChain

## Setup lokal dengan HeidiSQL

HeidiSQL adalah klien database; aplikasi terhubung ke MySQL/MariaDB yang sedang
berjalan di komputer. Buat database bernama `bakechain` di HeidiSQL dengan
encoding `utf8mb4`, lalu atur `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bakechain
DB_USERNAME=root
DB_PASSWORD=
SESSION_DRIVER=database
SESSION_ENCRYPT=true
```

Pastikan ekstensi PHP `pdo_mysql` aktif. Untuk database existing, jangan
menjalankan `migrate:fresh` atau `db:wipe`. Jalankan perintah berikut satu per
satu dari folder proyek:

```powershell
php artisan config:clear
php artisan migrate
php artisan migrate:status
```

Migration BakeChain akan memakai tabel existing (`produk`, bukan membuat tabel
baru `produks`), menambahkan kolom yang belum ada, dan membuat tabel operasional
yang memang belum tersedia. Setelah status migration menunjukkan semuanya
`Ran`, jalankan seeder hanya jika ingin menambahkan akun dan data demo yang belum
ada:

```powershell
php artisan db:seed
```

Seeder menggunakan insert-if-missing dan tidak memperbarui baris existing dengan
kunci demo yang sama. `php artisan migrate --seed` tidak menghapus data, tetapi
menjalankan migrasi dan menambah data demo dalam satu langkah tanpa jeda untuk
memeriksa status; untuk database existing, jalankan migrasi, periksa status, dan
seed secara terpisah. Schema MySQL/MariaDB bisa dilihat dan dikelola di HeidiSQL.

Seeder lokal membuat akun demo berikut:

| Peran | Email | Password |
| --- | --- | --- |
| Pemilik UMKM | `pemilik@bakechain.com` | `bakechain12345` |
| Admin | `admin@bakechain.com` | `admin12345` |
| Supplier | `supplier@bakechain.com` | `supplier12345` |

Ganti password demo sebelum aplikasi dipakai di lingkungan bersama/produksi.
Password disimpan dengan hashing Laravel, sesi terenkripsi, login dibatasi
percobaannya, dan akses area Pemilik dibatasi berdasarkan role akun.

Data supplier, bahan baku, pembelian, penerimaan, batch, resep produk, produksi,
dan detail pemakaian bahan tersimpan pada tabel relasional `suppliers`,
`bahan_baku`, `pembelian_bahan`, `penerimaan_bahan`, `batch_bahan`,
`resep_produk`, `produksi`, dan `detail_produksi`. Produk dan pre-order Customer
tetap menggunakan tabel `produk`, `pre_orders`, dan `detail_pre_orders`;
perubahan status oleh Pemilik langsung tersimpan untuk Customer.

Saat migrasi, supplier dan bahan baku dari payload sesi lama diimpor jika belum
ada berdasarkan nama. Payload aslinya tetap disimpan di `data_operasional_lama`.
Jika payload berisi jenis data lama lain yang belum bisa dipetakan, migrasi
berhenti sebelum mengubah schema agar data tersebut tidak disembunyikan atau
dihilangkan.
