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


## Jawaban Latihan Debugging Modul 9
### Debugging 1: Kotak pencarian tidak bisa diketik
- **Kesalahan:** Elemen `<input>` diberi atribut `value={kataKunci}` tanpa disertai event handler `onChange`.
- **Penyebab:** Pada React, input yang memiliki prop `value` terikat pada state menjadi *controlled component*, sehingga isi kotak teks selalu dikunci mengikuti nilai state `kataKunci` (yang bernilai awal `''`) setiap kali komponen dirender. Tanpa `onChange`, ketikan pengguna tidak pernah memperbarui state sehingga tampilan kotak input tetap kosong dan Console memunculkan peringatan.
- **Perbaikan:** Tambahkan handler `onChange={(e) => setKataKunci(e.target.value)}` pada elemen `<input>`.

### Debugging 2: Alamat API tidak terbaca
- **Kesalahan:** Nama variabel di dalam file `.env` ditulis `API_URL` tanpa awalan `VITE_`.
- **Kenapa terjadi:** Vite hanya meneruskan variabel lingkungan yang namanya diawali `VITE_` ke kode browser (`import.meta.env`), sehingga `import.meta.env.VITE_API_URL` bernilai `undefined`. Akibatnya, `fetch` mengirim permintaan ke alamat relatif `http://localhost:5173/undefined/konser` pada server Vite. Karena Vite melayani aplikasi SPA, permintaan tersebut dibalas dengan status `200 OK` berisi halaman HTML `index.html`. Saat `response.json()` mencoba mengurai HTML sebagai JSON, hasilnya gagal menjadi `null`, sehingga pembacaan `body.data` memicu error `Cannot read properties of null`.
- **Perbaikan:** Ubah nama variabel di `.env` (serta `.env.example`) menjadi `VITE_API_URL=http://127.0.0.1:8000/api`, lalu hentikan (`Ctrl + C`) dan jalankan ulang `npm run dev` agar Vite membaca perubahan `.env`.

### Debugging 3: Permintaan tanpa henti
- **Kesalahan:** Hook `useEffect` dipanggil tanpa argumen kedua (*dependency array* `[]`).
- **Kenapa terjadi:** Tanpa larik dependensi di akhir, React menjalankan `useEffect` setiap kali komponen selesai digambar ulang (*re-render*). Saat komponen pertama kali tampil, `useEffect` memanggil `getDaftarKonser()` lalu menjalankan `setDaftar(data)`. Perubahan state melalui `setDaftar` memicu penggambaran ulang komponen, yang kemudian memicu `useEffect` untuk berjalan dan memanggil API lagi secara terus-menerus dalam lingkaran tak berujung (*infinite loop*).
- **Perbaikan:** Tambahkan larik dependensi kosong `[]` sebagai argumen kedua pada `useEffect`

### Debugging 4: Detail selalu "tidak ditemukan"
- **Kesalahan:** Nama parameter dinamis pada definisi route di `App.jsx` ditulis `:konserId`, sedangkan komponen `DetailKonser.jsx` membaca `const { id } = useParams();`.
- **Kenapa terjadi:** Hook `useParams()` mengembalikan objek yang nama propertinya mengikuti nama parameter setelah tanda titik dua pada `Route` (yaitu `{ konserId: "5" }`). Karena `DetailKonser.jsx` mengambil properti `id`, nilai `id` menjadi `undefined`. Akibatnya, `getKonser(id)` mengirim permintaan ke `GET /api/konser/undefined`, yang oleh Laravel dibalas dengan status `404 Not Found` sehingga layar selalu menampilkan `"Konser tidak ditemukan."`.
- **Perbaikan:** Samakan nama parameter route pada `App.jsx` menjadi `:id`

### Debugging 5: Semua isian dianggap kosong
- **Kesalahan:** Baris header `Content-Type: 'application/json'` pada fungsi `request` di `src/services/api.js` dihapus.
- **Kenapa terjadi:** Walaupun body permintaan sudah diubah menjadi string JSON dengan `JSON.stringify(data)`, tanpa header `Content-Type: application/json`, Laravel tidak mengenali bahwa isi permintaan tersebut berformat JSON sehingga tidak mengurai data di dalamnya. Akibatnya, Laravel menganggap seluruh input (`nama_pemesan`, `email`, dan `jumlah`) kosong (`null`) dan menolak permintaan dengan status validasi `422`.
- **Perbaikan:** Kembalikan header `Content-Type: 'application/json'` ketika permintaan menyertakan `body`

### Debugging 6: Server hidup, tetapi React tidak bisa terhubung
- **Kesalahan:** Nilai `allowed_origins` di `tiketwar/config/cors.php` diisi `['http://localhost:3000']`, padahal server pengembangan React (Vite) berjalan pada port `5173` (`http://localhost:5173` dan `http://127.0.0.1:5173`).
- **Kenapa terjadi:**
  1. **Yang menolak adalah browser**, bukan server Laravel. Laravel tetap memproses permintaan dan mengirim respons dari database, tetapi menyertakan header `Access-Control-Allow-Origin: http://localhost:3000`. Karena tidak cocok dengan origin aplikasi React (`http://localhost:5173`), browser memblokir JavaScript agar tidak dapat membaca isi balasan tersebut (*blocked by CORS policy*).
  2. **Postman tidak terpengaruh** karena kebijakan CORS hanya ditegakkan oleh web browser demi keamanan pengguna; Postman bukan browser sehingga tetap bisa membaca respons API secara langsung.
  3. **React menampilkan pesan `"Tidak dapat terhubung ke server..."`** karena ketika browser memblokir respons akibat CORS, `fetch()` langsung melempar error jaringan sebelum kode sempat membaca status HTTP atau body JSON dari server, sehingga eksekusi masuk ke blok `catch` di `src/services/api.js` yang melempar `ApiError(0, 'Tidak dapat terhubung ke server. Periksa php artisan serve dan CORS.')`.
- **Perbaikan:** Ubah `allowed_origins` di `tiketwar/config/cors.php` agar mengizinkan origin Vite: