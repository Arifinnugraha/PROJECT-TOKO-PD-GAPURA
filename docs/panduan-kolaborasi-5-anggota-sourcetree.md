# Panduan Kolaborasi 5 Anggota - PD GAPURA

## Prinsip kerja

- `main` adalah hasil integrasi yang selalu dijaga tetap dapat dijalankan.
- Setiap anggota bekerja pada branch fitur masing-masing.
- Selesaikan dan uji satu modul sebelum membuat Pull Request (PR).
- Jangan mengedit `config/database.local.php`, `test-koneksi.php`, atau kredensial Supabase untuk commit.
- Setiap anggota harus menggunakan akun GitHub dan identitas commit miliknya sendiri.

## Pembagian branch dan modul

| Anggota | Branch | Modul | Folder/file utama |
|---|---|---|---|
| 1 (koordinator) | `feature/01-auth-dashboard` | Login, sesi, dashboard, integrasi | `app/modules/auth.php`, `app/modules/dashboard.php`, `config/`, `public/index.php`, `public/assets/app.js`, integrasi akhir |
| 2 | `feature/02-manajemen-stok` | Barang dan stok | `app/modules/inventory.php`, `public/assets/js/modules/products.js` |
| 3 | `feature/03-supplier-barang-masuk` | Supplier dan penerimaan | `app/modules/suppliers.php`, `app/modules/receipts.php`, `public/assets/js/modules/suppliers-receipts.js` |
| 4 | `feature/04-transaksi-pembayaran` | Transaksi dan pembayaran | `app/modules/sales.php`, `app/modules/payments.php`, `public/assets/js/modules/sales.js` |
| 5 | `feature/05-laporan-logging` | Laporan, permintaan akses, logging, pengujian | `app/modules/reports.php`, `app/modules/access-requests.php`, `app/modules/logs.php`, `public/assets/js/modules/reports.js` |

## Pembagian file frontend

Frontend menggunakan classic scripts berurutan agar tidak memerlukan bundler/npm. `public/assets/app.js` menyimpan state, API client, dan helper bersama. File di `public/assets/js/modules/` memuat fungsi per kelompok fitur. `public/assets/js/app-init.js` menjalankan `init()` setelah semua file dimuat.

Karena beberapa interaksi UI masih berbagi fungsi pada `events.js`, koordinator menjadi pemilik perubahan pada `public/assets/js/modules/events.js` dan `public/index.php`. Anggota lain tidak mengubah file tersebut tanpa koordinasi. Jika pekerjaan lintas modul diperlukan, ajukan melalui PR atau sepakati satu anggota yang mengintegrasikan.

## Pembagian file backend

`api.php` adalah dispatcher tipis: memeriksa CSRF, memilih handler, dan menangani exception. Logika endpoint ada di `app/modules/` dan setiap file mengembalikan callable handler dengan kontrak: `(PDO $pdo, string $route, string $method, array $input): bool`. Tambahkan route baru di dua tempat: file modul dan peta `$routeModules` dalam `api.php`. Koordinator mengelola perubahan peta route agar tidak terjadi konflik.

## Alur SourceTree untuk setiap anggota

1. Clone repository utama (atau gunakan working copy hasil clone).
2. Pull `main` sebelum mulai bekerja.
3. Checkout `main`, lalu buat branch fitur sesuai tabel di atas.
4. Kerjakan hanya modul yang menjadi tanggung jawab anggota.
5. Stage hanya file yang dikerjakan, lalu commit dengan pesan jelas, misalnya `feat(inventory): add product validation`.
6. Push branch ke origin.
7. Buat Pull Request ke `main`, isi ringkasan perubahan dan bukti uji.
8. Koordinator melakukan review, menguji gabungan modul, lalu merge.

## Konfigurasi identitas Git

Setiap anggota atur nama dan email Git yang terhubung ke akun GitHub miliknya. Dari SourceTree, pengaturan dapat dilakukan melalui Tools → Options → General, atau pengaturan khusus repository. Jangan menggunakan akun/token atau email anggota lain.

## Aturan commit yang disarankan

- `feat(auth): implement login flow`
- `feat(inventory): add product CRUD`
- `feat(receipts): update stock on goods receipt`
- `feat(sales): save sales transaction`
- `feat(reports): add sales and stock reports`
- `fix(api): handle invalid input`
- `docs: update setup instructions`

## Sebelum Pull Request

- Jalankan `php -l` pada file PHP yang berubah.
- Jalankan pemeriksaan JavaScript atau buka aplikasi dan cek Console browser.
- Uji endpoint/modul yang diubah.
- Pastikan alur login dan navigasi tetap berfungsi.
- Pastikan tidak ada password, file `database.local.php`, atau file uji lokal yang masuk ke commit.

## Catatan kontribusi GitHub

Branch berbeda saja tidak otomatis menampilkan lima contributor. Setiap anggota perlu membuat commit sendiri memakai identitas GitHub masing-masing, melakukan push, dan mengajukan PR. Merge PR ke `main` agar perubahan terintegrasi. Jangan melakukan commit/push menggunakan identitas anggota lain.
