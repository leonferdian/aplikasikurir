# Aplikasi Kurir — RESTful API Master Data Kurir

RESTful API berbasis **Laravel 12** untuk mengelola master data **Kurir (`couriers`)** lengkap dengan fitur paginasi, pengurutan dinamis, pencarian multi-kata (*multi-word search*), filter multi-level, validasi Form Request, API Resource, seeder, serta pengujian otomatis (*Unit & Feature Tests*).

---

## Fitur Utama

- **CRUD Lengkap Master Data Kurir**:
  - `GET /api/couriers` — Daftar kurir dengan paginasi.
  - `POST /api/couriers` — Tambah kurir baru dengan validasi lengkap & auto-generate kode kurir jika dikosongkan.
  - `GET /api/couriers/{id}` — Detail lengkap data seorang kurir.
  - `PUT/PATCH /api/couriers/{id}` — Perbarui data kurir secara penuh atau parsial.
  - `DELETE /api/couriers/{id}` — Hapus permanen data kurir dari database.
- **Pencarian Multi-Kata (`?search=budi+agung`)**:
  - Memecah kata kunci berdasarkan spasi dan mencocokkan **semua kata** pada kolom `name` secara *case-insensitive* (contoh: `?search=budi+agung` akan cocok dengan **`Budiono Hadi Agung`**), serta aman terhadap karakter wildcard SQL (`%`, `_`, `!`).
- **Filter Multi-Level (`?level=2,3`)**:
  - Mendukung filter satu maupun banyak level secara bersamaan menggunakan format koma (`?level=2,3`) atau array (`?level[]=2&level[]=3`) untuk Level `1`–`5`.
- **Pengurutan Dinamis (`?sort_by=...&sort_dir=...`)**:
  - *Default*: diurutkan berdasarkan `name` secara menaik (`asc`, A–Z).
  - *Override*: frontend dapat meminta pengurutan berdasarkan tanggal didaftarkan via `?sort_by=created_at` (atau alias `?sort=created_at` / `registered_at`), dengan default terbaru lebih dulu (`desc`) atau dapat diatur via `?sort_dir=asc|desc`.
- **Paginasi (`?per_page=15&page=1`)**:
  - Menggunakan Laravel `LengthAwarePaginator` melalui `CourierResource::collection(...)` lengkap dengan metadata (`meta`) dan tautan navigasi (`links`) yang mempertahankan *query string* aktif.
- **JSON Error Handling Konsisten**:
  - Seluruh route `/api/*` otomatis merespons dalam format JSON yang rapi untuk error validasi (`422`), data tidak ditemukan (`404`), maupun error lainnya.

---

## Tech Stack & Persyaratan Sistem

- **PHP** `>= 8.2` (ekstensi `pdo_sqlite` / `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`)
- **Laravel Framework** `^12.0`
- **Composer** `^2.x`
- **SQLite** (default pengembangan & testing `:memory:`) atau **MySQL / PostgreSQL**
- **PHPUnit** `^11.5` & **Laravel Pint**

---

## Struktur Database Tabel `couriers`

Tabel `couriers` dirancang untuk menyimpan data identitas, level kompetensi, armada operasional, serta status keaktifan kurir:

| Kolom | Tipe Data | Constraint / Index | Deskripsi & Alasan Pemilihan |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Primary Key, Auto Increment | Identitas unik internal record kurir |
| `code` | `VARCHAR(20)` | `UNIQUE` | Kode unik kurir (contoh: `KUR-00001`), otomatis dibuat jika tidak diisi |
| `name` | `VARCHAR(150)` | `INDEX` | Nama lengkap kurir; di-index untuk mempercepat sorting default & pencarian |
| `email` | `VARCHAR(150)` | `UNIQUE` | Email unik kurir untuk kontak & identifikasi |
| `phone` | `VARCHAR(20)` | `UNIQUE` | Nomor telepon/WhatsApp aktif kurir |
| `level` | `TINYINT UNSIGNED` | `DEFAULT 1`, `INDEX` | Tingkat/level kurir (`1` s/d `5`); di-index untuk filter multi-level |
| `vehicle_type` | `VARCHAR(30)` | `NOT NULL` | Jenis kendaraan (`motorcycle`, `car`, `van`, `truck`, `bicycle`) |
| `vehicle_plate` | `VARCHAR(20)` | `NULLABLE` | Nomor polisi kendaraan (opsional, misalnya `null` untuk kurir sepeda) |
| `address` | `TEXT` | `NULLABLE` | Alamat domisili/operasional kurir |
| `city` | `VARCHAR(100)` | `NULLABLE`, `INDEX` | Kota cakupan layanan kurir; di-index untuk kebutuhan pengelompokan wilayah |
| `is_active` | `BOOLEAN` | `DEFAULT true`, `INDEX` | Status keaktifan kurir di lapangan |
| `created_at` | `TIMESTAMP` | `INDEX` | Tanggal kurir didaftarkan; di-index untuk kebutuhan sorting tanggal registrasi |
| `updated_at` | `TIMESTAMP` | `NULLABLE` | Waktu pembaruan data terakhir |

### Daftar Level Kurir (`App\Enums\CourierLevel`)

| Nilai | Label |
| --- | --- |
| `1` | `Level 1 - Beginner` |
| `2` | `Level 2 - Junior` |
| `3` | `Level 3 - Regular` |
| `4` | `Level 4 - Senior` |
| `5` | `Level 5 - Master` |

---

## Instalasi & Menjalankan Project

1. **Clone repository & masuk ke direktori project**
   ```bash
   git clone https://github.com/leonferdian/aplikasikurir.git
   cd aplikasikurir
   ```

2. **Install dependensi PHP**
   ```bash
   composer install
   ```

3. **Siapkan environment & application key**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Siapkan database (SQLite default)**
   Pastikan file `database/database.sqlite` tersedia (atau sesuaikan konfigurasi `DB_*` di `.env` jika menggunakan MySQL):
   ```bash
   touch database/database.sqlite
   ```

5. **Jalankan migrasi & seeder**
   ```bash
   php artisan migrate --seed
   ```
   Seeder (`CourierSeeder`) akan mengisi data sampel termasuk **`Budiono Hadi Agung`** (Level 2) sehingga fitur pencarian, filter level, dan sorting dapat langsung diuji.

6. **Jalankan server lokal**
   ```bash
   php artisan serve
   ```
   API dapat diakses melalui `http://127.0.0.1:8000/api/couriers`.

---

## Dokumentasi REST API

Base URL: `/api/couriers`

### 1. Daftar Kurir (`GET /api/couriers`)

#### Query Parameters

| Parameter | Tipe | Default | Keterangan |
| --- | --- | --- | --- |
| `search` | `string` | `null` | Pencarian multi-kata pada `name` (contoh: `?search=budi+agung`) |
| `level` | `string \| array` | `null` | Filter level `1`–`5`, dipisahkan koma (contoh: `?level=2,3`) |
| `sort_by` | `string` | `name` | Kolom pengurutan: `name`, `created_at`, atau `registered_at` (alias `sort` juga didukung) |
| `sort_dir` | `string` | `asc` (`name`), `desc` (`created_at`) | Arah pengurutan: `asc` atau `desc` |
| `per_page` | `integer` | `15` | Jumlah item per halaman (`1`–`100`) |
| `page` | `integer` | `1` | Nomor halaman |

#### Contoh Request

```bash
# Default (paginasi 15 data, urut nama A-Z)
curl -s "http://127.0.0.1:8000/api/couriers"

# Pencarian multi-kata (?search=budi+agung -> cocok dengan "Budiono Hadi Agung")
curl -s "http://127.0.0.1:8000/api/couriers?search=budi+agung"

# Filter level 2 dan 3, urutkan berdasarkan tanggal didaftarkan (terbaru dulu)
curl -s "http://127.0.0.1:8000/api/couriers?level=2,3&sort_by=created_at"

# Kombinasi pencarian, filter level, sort ascending, dan custom per_page
curl -s "http://127.0.0.1:8000/api/couriers?search=budi+agung&level=2,3&sort_by=created_at&sort_dir=asc&per_page=10"
```

#### Contoh Response (`200 OK`)

```json
{
  "data": [
    {
      "id": 1,
      "code": "KUR-00001",
      "name": "Budiono Hadi Agung",
      "email": "budiono.agung@aplikasikurir.test",
      "phone": "081234567801",
      "level": 2,
      "level_label": "Level 2 - Junior",
      "vehicle_type": "motorcycle",
      "vehicle_plate": "B 4123 XYZ",
      "address": "Jl. Sudirman No. 10",
      "city": "Jakarta Selatan",
      "is_active": true,
      "created_at": "2026-12-01T08:00:00.000000Z",
      "updated_at": "2026-12-01T08:00:00.000000Z"
    }
  ],
  "links": {
    "first": "http://127.0.0.1:8000/api/couriers?search=budi+agung&page=1",
    "last": "http://127.0.0.1:8000/api/couriers?search=budi+agung&page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "per_page": 15,
    "to": 1,
    "total": 1
  }
}
```

---

### 2. Detail Kurir (`GET /api/couriers/{id}`)

Mengembalikan seluruh data pada satu kurir.

```bash
curl -s "http://127.0.0.1:8000/api/couriers/1"
```

---

### 3. Tambah Kurir Baru (`POST /api/couriers`)

#### Aturan Validasi (`StoreCourierRequest`)

| Field | Aturan Validasi |
| --- | --- |
| `code` | Opsional (`nullable`), string maks 20 karakter, alfanumerik/`-`, unik (otomatis dibuat jika kosong) |
| `name` | Wajib, string 2–150 karakter |
| `email` | Wajib, format email RFC valid, maks 150 karakter, unik |
| `phone` | Wajib, string 8–20 karakter (`0-9`, `+`, `-`, spasi, `()`), unik |
| `level` | Wajib, integer antara `1` sampai `5` |
| `vehicle_type` | Wajib, salah satu dari: `motorcycle`, `car`, `van`, `truck`, `bicycle` |
| `vehicle_plate` | Opsional, string maks 20 karakter |
| `address` | Opsional, string maks 500 karakter |
| `city` | Opsional, string maks 100 karakter |
| `is_active` | Opsional, boolean (default `true`) |

#### Contoh Request

```bash
curl -X POST "http://127.0.0.1:8000/api/couriers" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Hendra Wijaya",
    "email": "hendra.wijaya@example.com",
    "phone": "081355566677",
    "level": 3,
    "vehicle_type": "motorcycle",
    "vehicle_plate": "B 5566 XYZ",
    "address": "Jl. Kemang Raya No. 21",
    "city": "Jakarta Selatan",
    "is_active": true
  }'
```

---

### 4. Perbarui Data Kurir (`PUT / PATCH /api/couriers/{id}`)

Mendukung pembaruan penuh (`PUT`) maupun parsial (`PATCH`). Validasi keunikan `code`, `email`, dan `phone` otomatis mengecualikan record kurir yang sedang diperbarui.

```bash
curl -X PATCH "http://127.0.0.1:8000/api/couriers/1" \
  -H "Content-Type: application/json" \
  -d '{
    "level": 4,
    "city": "Bandung"
  }'
```

---

### 5. Hapus Kurir (`DELETE /api/couriers/{id}`)

Menghapus data kurir secara permanen dari database.

```bash
curl -X DELETE "http://127.0.0.1:8000/api/couriers/1"
```

---

## Pengujian (Unit & Feature Tests) & Code Style

Seluruh pengujian berjalan menggunakan SQLite `:memory:` sesuai konfigurasi `phpunit.xml`:

```bash
# Menjalankan semua Unit & Feature test
php artisan test

# Memeriksa standar penulisan kode (Laravel Pint)
./vendor/bin/pint --test
```

Cakupan test meliputi:
- `tests/Unit/CourierLevelTest.php` — Validasi enum level `1`–`5` dan label.
- `tests/Unit/CourierModelTest.php` — Auto-generate & normalisasi `code`, casting enum/boolean, serta Eloquent scopes (`search`, `filterByLevels`, `applySort`).
- `tests/Feature/CourierApiTest.php` — Pengujian endpoint `index` (paginasi, default sort nama, override sort tanggal registrasi, multi-word search `budi+agung` ke `Budiono Hadi Agung`, multi-level `?level=2,3`, validasi query invalid), `show` (mengembalikan seluruh field + `404`), `store` (validasi lengkap + `assertDatabaseHas`), `update` (`PUT`/`PATCH`, validasi + `assertDatabaseHas`), dan `destroy` (`assertDatabaseMissing` + `404`).
