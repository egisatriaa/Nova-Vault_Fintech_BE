# 📝 Review Pemenuhan Requirement & Analisis Masalah (Backend Nova Wallet)

Dokumen ini memuat rangkuman bagaimana Backend Nova Wallet memenuhi seluruh _requirement_ dari dokumen _Scope_, beserta analisis masalah teknis yang dihadapi selama tahap _development_, terkhusus pada **N+1 Problem**.

---

## 1. Auth: Register & Login (Sanctum Token)

✅ **Requirement Terpenuhi:**

- **Skenario Invalid Email:** Sistem menggunakan validasi `email` pada `RegisterRequest`. Jika _user_ memasukkan `user@` tanpa domain, sistem akan langsung mengembalikan respon `422 Unprocessable Entity` beserta pesan error "The email field must be a valid email address".
- **Password Minimum:** Validasi `min:8` diterapkan pada proses registrasi, memblokir pembuatan akun dengan _password_ pendek.
- **Username Unik:** Validasi `unique:users,username` memastikan tidak ada pendaftaran ganda untuk _username_ yang sama.
- **Hasil Login:** Login menghasilkan respons berstatus `200 OK` (atau Cookie `httpOnly` bergantung pada skema Token Sanctum SPA yang digunakan) untuk mengamankan komunikasi API ke depan.

---

## 2. Wallet Core Features

✅ **Requirement Terpenuhi:**

- **GET /api/wallet (Lihat Saldo):** Endpoint difilter khusus untuk _user_ yang aktif via middleware `auth:sanctum`.
- **POST /api/topup (Tambah Saldo):** Terjadi proses penambahan saldo (_external funding_) yang diteruskan melalui sistem Ledger.
- **POST /api/transfer:** Transfer berhasil memindahkan _balance_ dari pengirim ke penerima yang divalidasi ketat (menggunakan `account_number` pasca-refactor untuk keamanan stabilitas relasi antar pengguna).
- **GET /api/transactions:** API me- _return_ daftar riwayat transaksi masuk dan keluar milik pengguna secara kronologis.

### Spesifikasi Khusus (Transfer & Validasi)

- **Database Transaction (ACID):** `DB::transaction()` digunakan di `TransferService`. Proses pemotongan saldo pengirim, penambahan saldo penerima, serta pencatatan _Ledger_ dibungkus agar jika ada _error_ (misal server mati terputus atau penerima tidak valid), maka seluruh alur akan otomatis terkena **Rollback**. Uang pengirim tidak akan hilang.
- **Pessimistic Locking:** Endpoint Mutasi transfer diproteksi dengan `lockForUpdate()`. Hal ini menangani _race condition_, sehingga _user_ tidak bisa melakukan transfer ganda secara bersamaan di persekian milidetik yang sama.
- **Validasi Nominal Ketat:**
    - Input Huruf/Simbol ("abc"): Ditolak oleh rule `integer` pada `TransferRequest` & `TopupRequest`.
    - Input Kosong (""): Ditolak oleh rule `required`.
    - Nominal Negatif/Nol/Dibawah Minimal: Ditolak oleh rule `min:10000`, sehingga nominal harus merupakan bilangan bulat minimum bernilai IDR 10.000.
    - _Tombol Submit & Menyimpan:_ Karena menggunakan validasi kelas standard `FormRequest` API Laravel, sistem secara otomatis menebrakkan barikade untuk tidak memproses ke Controller atau menyimpan ke DB jika formnya _invalid_.

### Security

- Seluruh _endpoint_ mutasi (`/api/wallet`, `/api/transactions`, `/api/topup`, `/api/transfer`) berada di bawah grup Middleware `auth:sanctum`.
- Fitur transaksi difilter secara absolut per `user_id` yang me-_request_. _User A_ tidak dapat melakukan `GET /api/transactions` untuk melihat riwayat dari dompet _User B_.

### Error Handling Standard

- **400 Bad Request:** Digunakan saat terjadi pelanggaran _business logic_ (Contoh: Saldo tidak cukup untuk transfer -> "Transfer failed: Insufficient balance").
- **401 Unauthorized:** Digunakan _Sanctum_ ketika Endpoint diakses tanpa Auth Token atau Cookie yang tidak otentik.
- **422 Unprocessable Entity:** Secara baku digunakan oleh Laravel FormRequest untuk mengirim _array_ `errors` lengkap (contohnya detail nominal kurang panjang, email salah).

---

## 3. Catatan Masalah yang Dihadapi (List of Issues)

Walaupun aplikasi sudah di- _design_ sebaik mungkin, dalam praktiknya fitur _financial app_ selalu menuntut skala yang aman. Berikut adalah rangkuman spesifik terkait tantangan terbesar:

### A. The N+1 Query Problem (Critical Optimization)

**Masalah:**  
Dalam skenario fitur Wallet, ketika Front-End ingin menampilkan nama pengirim/penerima di halaman `Mutasi Transaksi`, Backend sering terjebak dalam masalah N+1.  
Misalnya, kita mengambil 50 baris terakhir transaksi menggunakan kode ini:

```php
$transactions = Transaction::all();
foreach($transactions as $trx) {
   echo $trx->receiver->full_name; // Memicu query database setiap perulangan!
}
```

Jika ada **50 transaksi**, maka ini akan menghasilkan 1 _query_ untuk mencari transaksi, dan **50 query berturut-turut** ke tabel _users_ hanya untuk mencari nama _receiver_. Ini membunuh skalabilitas _server Database_ dan memperlambat respons API secara drastis saat trafik tinggi.

**Solusi yang Diterapkan / Disarankan (Eager Loading):**  
Di dalam **Laravel**, hal ini wajib diminimalisir di Level Model dengan menggunakan metode `with()`.

```php
// Solusi: Eager loading
$transactions = Transaction::with(['sender', 'receiver'])
                ->where('user_id', auth()->id())
                ->get();
```

Hanya dengan memanggil klausul `with()`, Laravel hanya akan menembak database sebanyak **2 query** terlepas dari fakta bahwa ada ratusan log transaksi:

1. `SELECT * FROM transactions WHERE user_id = ?`
2. `SELECT * FROM users WHERE id IN (1, 2, 3...)` (*dikumpulkan otomatis di *background*).*

### B. Race Condition (Double Spending)

**Masalah:**
Saat pengguna secara tak sengaja atau sengaja menekan tombol "Transfer" berkali-kali (`double click`/script) dalam satu detik yang sama, saldo bisa saja terpotong melebihi batas yang ada tanpa sempat terbaca oleh database (_Race Condition_).

**Solusi yang Diterapkan:**
Menggabungkan **Pessimistic Locking (`lockForUpdate()`)** dengan mekanisme `DB::transaction`. Row data dompet _User_ dikunci secara fisik di dalam MySQL melalui `SELECT ... FOR UPDATE` sampai proses pemotongan dan transfer tersebut divalidasi serta sukses di-_commit_.

### C. Idempotency Key & Mutasi Ganda

**Masalah:**
Gangguan sinyal bisa menyebabkan _Frontend_ melakukan proses _Top-Up_ kembali padahal TopUp sebelumnya sudah dijalankan secara tuntas di sisi Backend, namun _response_ -nya belum sampai ke Frontend karena internet putus ter-_timeout_.

**Solusi yang Diterapkan:**
Kita telah mempertimbangkan integrasi kolom `idempotency_key` (berbasis `UUID`) di _payload_ Transfer dan Topup. Transaksi diproteksi agar API tidak dapat mengeksekusi referensi _key_ _Client_ yang sama secara simultan, mencegah saldo ditambahkan/dikurangi beberapa kali _(Double Entry)_.
