# GD6_2762

## Catatan artisan serve dan composer run dev
Modul ini cukup memakai php artisan serve karena CSS dan gambar dipanggil langsung dari folder public, dan Bootstrap diambil dari CDN, sehingga tidak ada file yang perlu dikompilasi oleh Vite.

## Versi Tools
PHP: 8.5
Composer: 2.8
Laravel Installer: 5.11

## Jawaban pertanyaan seeder
Karena perintah fresh itu menghapus semua tabel dulu sebelum bikin dan ngisi ulang datanya

## Cara Menjalankan Proyek Tiketwar
1. Nyalakan Apache dan MySQL di XAMPP, lalu buat database tiketwar di phpMyAdmin.
2. Dari folder repository, masuk ke folder proyek: `cd tiketwar`
3. `composer install`
4. Salin `.env.example` menjadi `.env` (Windows: `copy .env.example .env`).
5. Ubah bagian `DB_` di `.env` sesuai bab 4, lalu `php artisan key:generate`
6. `php artisan migrate:fresh --seed`
7. `php artisan serve`

## Jawaban Latihan Debugging
1. Koneksi ditolak: Penyebabnya karena belum membuat database `tiketwar` di phpMyAdmin, atau lupa mengubah pengaturan `DB_CONNECTION=mysql` dan `DB_DATABASE=tiketwar` di file `.env`.
2. Model belum punya $fillable: Terjadi MassAssignmentException karena Laravel mencegah pengisian banyak kolom sekaligus untuk keamanan. Diperbaiki dengan menambahkan `protected $fillable = ['kolom1', 'kolom2'];` di model `Konser`. Jika ada satu kolom yang tidak didaftarkan (misal 'tanggal'), datanya akan dibuang diam-diam dan tidak tersimpan.
3. 419 Page Expired: Penyebabnya adalah lupa menambahkan direktif `@csrf` di dalam form HTML, sehingga Laravel menolak pengiriman data untuk mencegah serangan Cross-Site Request Forgery (CSRF).
4. 405 Method Not Allowed:Penyebabnya adalah lupa menyisipkan direktif `@method('PUT')` di dalam form edit, sehingga form HTML secara *default* mengirimkannya sebagai `POST` padahal *route*-nya meminta `PUT`.

## Jawaban Latihan Debugging (Modul 7: Transaksi Pesanan)
## 1. Total dari form
* Kesalahan Nilai `total` diambil langsung dari input form (`$request->total`) melalui `<input type="hidden">`, bukan dihitung di sisi server.
* Kenapa berbahaya Pengguna bisa membuka DevTools (Inspect Element) di browser dan mengubah `value` pada input tersembunyi tersebut menjadi angka yang sangat kecil (misalnya `1`), lalu memesan banyak tiket sekaligus dengan harga total Rp1.
* Perbaikan Hapus input `total` dari form Blade, lalu hitung `total` sepenuhnya di controller (server) menggunakan harga asli konser dari database dikalikan jumlah tiket: `'total' => $terkunci->harga * $data['jumlah']`.

## 2. Pengecekan stok tanpa kunci
* Kesalahan Mengecek ketersediaan stok menggunakan `$konser->sisa` (data yang dibaca sebelum transaksi dimulai) tanpa mengunci baris tabel di database.
* Kenapa berbahaya: Jika dua pembeli memesan tiket terakhir pada waktu yang hampir bersamaan (*race condition*), keduanya akan membaca nilai `sisa` lama yang sama-sama masih mencukupi, sehingga kedua pesanan berhasil disimpan dan terjadi *oversell* (tiket terjual melebihi stok).
* Perbaikan: Baca ulang data konser di dalam `DB::transaction(...)` menggunakan `Konser::lockForUpdate()->findOrFail($konser->id)` sebelum mengecek dan mengurangi `sisa`, agar transaksi pembeli kedua menunggu hingga transaksi pertama selesai.

## Catatan Jawaban Latihan Debugging 1–5 (Modul 8)
1. `Pesanan::create($request->all())` Input klien masuk tanpa filter sehingga kolom sensitif (`harga_satuan`, `total`, `status`) bisa dimanipulasi menjadi Rp1/`lunas` jika ada di `$fillable`, serta stok tidak dikunci maupun dikurangi. \vert{} Validasi input dengan `$request->validate([...])`, lalu isi `Pesanan::create([...])` secara eksplisit di dalam `DB::transaction()` menggunakan `harga_satuan`, `total`, dan `status = Pesanan::MENUNGGU_BAYAR` yang dihitung server (serta kunci stok dengan `lockForUpdate()`)
2. Postman menerima HTML pada `GET /api/user` Request tidak menyertakan header `Accept: application/json`, sehingga `auth:sanctum` mengira klien adalah browser dan mengalihkannya ke `route('login')` (error `Route [login] not defined` atau HTML login `200`). Tambahkan header `Accept: application/json` pada request API di Postman agar server membalas JSON `401 Unauthorized` (`{"message": "Unauthenticated."}`)
3. Login selalu `419 Page Expired` Tag `<form method="POST">` tidak memiliki token CSRF sehingga ditolak oleh proteksi Cross-Site Request Forgery (mematikan CSRF berbahaya karena membuka celah pembajakan aksi admin). Tambahkan direktif `@csrf` di dalam tag `<form>` login agar menyertakan `_token` yang valid
4. Login manual tanpa `Auth::attempt` Perbandingan mentah (`$user->password !== $request->password`) memakai password plaintext tanpa hash, tanpa validasi input, pesan error berbeda memicu enumerasi email, dan tanpa regenerasi session (rentan session fixation). \vert{} Validasi input, gunakan `Auth::attempt($credentials)` untuk verifikasi hash, samakan pesan gagal (`"Email atau kata sandi salah."`), panggil `$request->session()->regenerate()`, dan arahkan dengan `redirect()->intended(...)`
5. Tombol hilang, halaman tetap terbuka Direktif `@auth` di Blade hanya menyembunyikan tombol di tampilan, sedangkan endpoint admin (`/konser/create`, `POST /konser`) tetap bisa diakses langsung tanpa login (Broken Access Control). Bungkus seluruh route pengelolaan admin (konser, promotor, pesanan, dan laporan) dalam `Route::middleware('auth')->group(...)` di `routes/web.php` agar dicegah di sisi server

## Audit Keamanan 10 Butir (Guided 2)
1. Halaman admin dilindungi di server | Lulus | Saat logout, akses ke `/pesanan`, `/laporan`, `/promotor`, dan `/konser/create` otomatis dialihkan ke `/login`. Pada output `php artisan route:list -v`, seluruh halaman admin telah memakai middleware `Illuminate\Auth\Middleware\Authenticate`
2. Aksi pengubah data ikut dilindungi | Lulus | Pada output `php artisan route:list -v`, seluruh route pengubah data (`store`, `update`, `destroy`, `bayar`, dan `batal`) terpasang middleware `Authenticate` (web) atau `Authenticate:sanctum` (API)
3. Mode debug mati di produksi | Lulus | Pengujian route sementara `/uji-error` saat `APP_DEBUG=true` menampilkan stack trace detail Laravel, sedangkan saat diubah ke `APP_DEBUG=false` hanya menampilkan `500 Server Error`
4. `.env` tidak masuk Git | Lulus | Perintah `git ls-files \| Select-String -Pattern "^\.env$\|^vendor/"` tidak menghasilkan output apa pun, menandakan `.env` dan `vendor/` tidak terlacak di Git
5. Kata sandi berupa hash | Lulus | Pemeriksaan tabel `users` di phpMyAdmin menunjukkan kolom `password` akun admin tersimpan dalam bentuk hash bcrypt yang diawali `$2y$`
6. HTTPS di produksi | Dibaca | Aplikasi di lingkungan produksi wajib menggunakan HTTPS agar seluruh lalu lintas data antara klien dan server terenkripsi sehingga kredensial login, cookie session, dan token Bearer tidak dapat disadap pihak ketiga di jaringan
7. XSS dan injection | Lulus | Input `<script>alert(1)</script>` pada nama konser ditampilkan sebagai teks biasa di halaman `/konser` tanpa mengeksekusi skrip JavaScript karena mekanisme *escaping* otomatis Blade `{{ ... }}`
8. Aturan bisnis di server | Lulus | Pengiriman field `"total": 1` dan `"status": "lunas"` pada `POST /api/konser/1/pesanan` di Postman diabaikan; server tetap menghitung `total` berdasarkan harga konser di database dan mengatur `status` sebagai `menunggu_bayar`
9. Login tahan tebakan | Lulus | Pesan gagal login identik (`Email atau kata sandi salah.`), session diregenerasi setelah login berhasil, dan percobaan login ke-6 berturut-turut ditolak dengan status `429 Too Many Requests` melalui `throttle:login`
10. CSRF dan CORS | Tidak (CORS) / Lulus (CSRF) | Pengujian `POST /login` tanpa token CSRF menghasilkan status `419 Page Expired` (`@csrf` pada form login tetap terpasang). Untuk CORS, konfigurasi bawaan Laravel belum membatasi `allowed_origins` ke domain frontend tertentu sehingga perlu diperketat pada `config/cors.php` sebelum rilis produksi

## Bukti Output `php artisan route:list -v` (Butir 1, 2, & 9)
```text
  GET|HEAD  / ............................................................................ home › routes/web.php:13
            ⇂ web
  GET|HEAD  api/admin/pesanan ................................... api.admin.pesanan.index › Api\PesananController@index
            ⇂ api
            ⇂ Illuminate\Auth\Middleware\Authenticate:sanctum
  GET|HEAD  api/konser .................................................. api.konser.index › Api\KonserController@index
            ⇂ api
  GET|HEAD  api/konser/{konser} ........................................... api.konser.show › Api\KonserController@show
            ⇂ api
  POST      api/konser/{konser}/pesanan ............................... api.pesanan.store › Api\PesananController@store
            ⇂ api
  POST      api/login ........................................................... api.login › Api\TokenController@store
            ⇂ api
            ⇂ Illuminate\Routing\Middleware\ThrottleRequests:login
  POST      api/logout ....................................................... api.logout › Api\TokenController@destroy
            ⇂ api
            ⇂ Illuminate\Auth\Middleware\Authenticate:sanctum
  GET|HEAD  api/user ................................................................................. routes/api.php:9
            ⇂ api
            ⇂ Illuminate\Auth\Middleware\Authenticate:sanctum
  GET|HEAD  konser .............................................................. konser.index › KonserController@index
            ⇂ web
  POST      konser .............................................................. konser.store › KonserController@store
            ⇂ web
            ⇂ Illuminate\Auth\Middleware\Authenticate
  GET|HEAD  konser/create ..................................................... konser.create › KonserController@create
            ⇂ web
            ⇂ Illuminate\Auth\Middleware\Authenticate
  GET|HEAD  konser/{id} ......................................................... konser.detail › KonserController@show
            ⇂ web
  PUT       konser/{id} ....................................................... konser.update › KonserController@update
            ⇂ web
            ⇂ Illuminate\Auth\Middleware\Authenticate
  DELETE    konser/{id} ..................................................... konser.destroy › KonserController@destroy
            ⇂ web
            ⇂ Illuminate\Auth\Middleware\Authenticate
  GET|HEAD  konser/{id}/edit ...................................................... konser.edit › KonserController@edit
            ⇂ web
            ⇂ Illuminate\Auth\Middleware\Authenticate
  GET|HEAD  konser/{konser}/pesan ........................................... pesanan.create › PesananController@create
            ⇂ web
  POST      konser/{konser}/pesan ............................................. pesanan.store › PesananController@store
            ⇂ web
  GET|HEAD  kontak ............................................................................................. kontak
            ⇂ web
  GET|HEAD  laporan ........................................................... laporan.index › LaporanController@index
            ⇂ web
            ⇂ Illuminate\Auth\Middleware\Authenticate
  GET|HEAD  laporan/pdf ........................................................... laporan.pdf › LaporanController@pdf
            ⇂ web
            ⇂ Illuminate\Auth\Middleware\Authenticate
  GET|HEAD  login .................................................................... login › AuthController@showLogin
            ⇂ web
            ⇂ Illuminate\Auth\Middleware\RedirectIfAuthenticated
  POST      login ................................................................. login.proses › AuthController@login
            ⇂ web
            ⇂ Illuminate\Auth\Middleware\RedirectIfAuthenticated
            ⇂ Illuminate\Routing\Middleware\ThrottleRequests:login
  POST      logout ..................................................................... logout › AuthController@logout
            ⇂ web
            ⇂ Illuminate\Auth\Middleware\Authenticate
  GET|HEAD  pesanan ........................................................... pesanan.index › PesananController@index
            ⇂ web
            ⇂ Illuminate\Auth\Middleware\Authenticate
  PATCH     pesanan/{pesanan}/batal ........................................... pesanan.batal › PesananController@batal
            ⇂ web
            ⇂ Illuminate\Auth\Middleware\Authenticate
  PATCH     pesanan/{pesanan}/bayar ........................................... pesanan.bayar › PesananController@bayar
            ⇂ web
            ⇂ Illuminate\Auth\Middleware\Authenticate
  GET|HEAD  promotor ........................................................ promotor.index › PromotorController@index
            ⇂ web
            ⇂ Illuminate\Auth\Middleware\Authenticate
  POST      promotor ........................................................ promotor.store › PromotorController@store
            ⇂ web
            ⇂ Illuminate\Auth\Middleware\Authenticate
  GET|HEAD  promotor/create ............................................... promotor.create › PromotorController@create
            ⇂ web
            ⇂ Illuminate\Auth\Middleware\Authenticate
  PUT       promotor/{id} ................................................. promotor.update › PromotorController@update
            ⇂ web
            ⇂ Illuminate\Auth\Middleware\Authenticate
  DELETE    promotor/{id} ............................................... promotor.destroy › PromotorController@destroy
            ⇂ web
            ⇂ Illuminate\Auth\Middleware\Authenticate
  GET|HEAD  promotor/{id}/edit ................................................ promotor.edit › PromotorController@edit
            ⇂ web
            ⇂ Illuminate\Auth\Middleware\Authenticate
  GET|HEAD  sanctum/csrf-cookie ..................................................... sanctum.csrf-cookie › Laravel\Sanctum › CsrfCookieController@show
            ⇂ web
  GET|HEAD  storage/{path} ....................... storage.local › vendor/laravel/framework/src/Illuminate/Filesystem/FilesystemServiceProvider.php:111
  PUT       storage/{path} ................ storage.local.upload › vendor/laravel/framework/src/Illuminate/Filesystem/FilesystemServiceProvider.php:119
  GET|HEAD  tentang ........................................................................................... tentang
            ⇂ web
  GET|HEAD  up .................................................................... Illuminate\Foundation › HealthCheck
```
## Bukti Pemeriksaan `.env` dan `vendor/` (Butir 4)
```powershell
PS C:\GD6_2762> git ls-files | Select-String -Pattern "^\.env$|^vendor/"
PS C:\GD6_2762>
```
## Bukti Butir 3
<img width="1917" height="961" alt="3" src="https://github.com/user-attachments/assets/48974c97-93e3-444b-a567-f000efddbefe" />

## Bukti Butir 5
<img width="1613" height="85" alt="5" src="https://github.com/user-attachments/assets/08c58bf4-7f9f-491c-a17e-e35c06438c2f" />

## Bukti Butir 7
<img width="1917" height="971" alt="7" src="https://github.com/user-attachments/assets/f7156de0-66b8-4bdf-9e9f-4b1449012b33" />

## Bukti Butir 8
<img width="1920" height="1080" alt="8" src="https://github.com/user-attachments/assets/7ac523f5-2326-457c-a532-427230030f76" />

## Bukti Butir 9
<img width="1915" height="957" alt="9" src="https://github.com/user-attachments/assets/4bb0b69c-feff-435f-8887-7ab02f94d2c3" />

## Bukti Butir 10
<img width="1498" height="245" alt="10" src="https://github.com/user-attachments/assets/980eb4de-7081-4eca-a2e9-85abc5a94ef5" />

## Jawaban Unguided 
1. Karena ($q->where('kota', $kota)) menggunakan PDO prepared statements dengan parameter binding. Nilai $kota dari pengguna engga pernah digabungkan langsung sebagai teks mentah ke dalam string query SQL, tapi dikirim terpisah sebagai parameter terikat sehingga karakter khusus SQL seperti tanda kutip (') atau perintah SQL di dalamnya hanya diperlakukan sebagai nilai string biasa

**Bukti Uji Soal 1:**
![](screenshots/unguided/1.png)
![](screenshots/unguided/1(2).png)
![](screenshots/unguided/1(3).png)

2. 401 Unauthorized (Unauthenticated) berarti identitas klien tidak dikenali atau gagal autentikasi, misalnya saat request dikirim tanpa token, memakai token yang salah, atau memakai token yang sudah dicabut/kedaluwarsa. 403 Forbidden berarti token valid dan identitas klien dikenali oleh server, tetapi token tidak memiliki izin ability yang disyaratkan endpoint

**Bukti Uji Soal 2:**
![](screenshots/unguided/2.png)

3. Token yang tidak pernah kedaluwarsa sangat berbahaya apabila bocor karena pihak yang tidak berwenang dapat terus memakainya untuk mengakses endpoint admin tanpa batas waktu selama token tersebut tidak dicabut secara manual. Dengan adanya batas kedaluwarsa 1 jam, jendela waktu penyalahgunaan token otomatis tertutup begitu masa berlakunya habis.

**Bukti Uji Soal 3:**
![](screenshots/unguided/3.png)

4. Perintah `php artisan migrate:fresh --seed` akan menghapus seluruh tabel beserta data di database, lalu membuat ulang tabel dan menjalankan *seeder* dari awal. Karena *seeder* akun admin membaca nilai awal dari `ADMIN_PASSWORD` di `.env`, kata sandi admin akan kembali ter-reset ke nilai lama di `.env` sehingga login tidak lagi bisa memakai kata sandi baru tersebut.

**Bukti Uji Soal 4:**
![](screenshots/unguided/4.png)
![](screenshots/unguided/4(2).png)
![](screenshots/unguided/4(3).png)
![](screenshots/unguided/4(4).png)

5. Status `204 No Content` menandakan operasi penghapusan berhasil dijalankan dan sumber daya tersebut sudah tidak ada lagi di server, sehingga tidak ada data/body respons yang perlu dikirimkan kembali ke klien. Penggunaan `204` mengikuti standar REST API untuk aksi `DELETE` tanpa muatan balasan sekaligus menghemat ukuran respons jaringan dibanding `200 OK` yang biasanya menyertakan body JSON. Konser yang memiliki pesanan tidak boleh dihapus untuk menjaga integritas referensial data antara tabel `konsers` dan `pesanans`. Setiap transaksi di tabel `pesanans` bergantung pada `konser_id` sebagai rujukan acaranya; penghapusan konser secara paksa akan merusak riwayat transaksi pelanggan, mengacaukan data laporan keuangan, atau memicu galat foreign key constraint (`500 Internal Server Error`) di database. Oleh karena itu, server menolaknya secara terkendali dengan status `409 Conflict`.

**Bukti Uji Soal 5:**
![](screenshots/unguided/5.png)
![](screenshots/unguided/5(2).png)
![](screenshots/unguided/5(3).png)
![](screenshots/unguided/5(4).png)
![](screenshots/unguided/5(5).png)
![](screenshots/unguided/5(6).png)

6. Status pesanan dicek di dalam transaksi setelah `lockForUpdate()` untuk mencegah kondisi balapan apabila dua permintaan masuk secara bersamaan pada pesanan yang sama. Kunci baris (`FOR UPDATE`) membuat permintaan kedua menunggu hingga transaksi pertama selesai melakukan pembaruan status dan *commit*; saat permintaan kedua akhirnya membaca baris tersebut, statusnya sudah berubah sehingga langsung ditolak dengan `409` dan stok konser tidak pernah dikembalikan dua kali.

**Bukti Uji Soal 6:**
![](screenshots/unguided/6.png)
![](screenshots/unguided/6(2).png)

7. Menghitung agregasi langsung di database (`COUNT`, `SUM`, `GROUP BY`) jauh lebih efisien karena seluruh perhitungan dikerjakan oleh mesin basis data dan hanya hasil ringkasannya (beberapa baris angka) yang dikirim ke aplikasi. Jika seluruh baris pesanan dimuat ke PHP terlebih dahulu, aplikasi akan memboroskan memori RAM, waktu serialisasi objek Eloquent, dan lalu lintas jaringan antara database dan server PHP terutama ketika jumlah transaksi sudah ribuan atau jutaan baris.

**Bukti Uji Soal 7:**
![](screenshots/unguided/7.png)
![](screenshots/unguided/7(2).png)