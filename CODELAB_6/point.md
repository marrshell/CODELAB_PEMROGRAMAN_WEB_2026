# Point Pembahasan & Implementasi Codelab Modul 6
## Integrasi Frontend JavaScript Murni ke REST API Perpustakaan

Dokumen ini merangkum seluruh implementasi **Codelab Modul 6 (Integrasi Frontend, Dokumentasi & Deployment)** pada folder `CODELAB_6`, lengkap dengan nama file, kode sumber, serta penjelasan teknis sesuai ketentuan modul.

---

## 1. Pemetaan Ketentuan Codelab 6

| Ketentuan Modul 6 | Implementasi di `CODELAB_6` | File Terkait |
| --- | --- | --- |
| Backend berjalan & CORS mengizinkan origin frontend | `allowed_origins` mencakup `http://127.0.0.1:5500`, `http://localhost:5500`, `http://localhost:5173`, dll. | `config/cors.php` |
| Base URL API dalam satu variabel terpusat | `const API_BASE_URL = 'http://localhost:8000/api';` | `frontend/config.js` |
| Seluruh request melalui satu fungsi `apiFetch` | Mengelola URL dasar, header `Accept` & `Authorization: Bearer`, penanganan `401`, pengecekan `!response.ok`, serta `response.json()` | `frontend/app.js` |
| Tampilkan katalog buku (`GET /api/books`) + loading state & error | `getBooks()` memanggil `renderLoadingState()`, `apiFetch('/books')`, lalu merender daftar buku atau `renderCatalogError()` | `frontend/app.js`, `routes/api.php`, `app/Http/Controllers/BookController.php` |
| Form tambah buku (`POST /api/books`) tangani `201` & `422` per field | `submitBook()` mengirim `FormData`, reset form & refresh list saat `201`, dan `renderValidationErrors()` menaruh pesan error `422` di bawah masing-masing field (`#error-title`, `#error-author`, `#error-stock`) | `frontend/index.html`, `frontend/app.js`, `app/Http/Requests/StoreBookRequest.php` |
| Tombol hapus (`DELETE /api/books/{id}`) dengan konfirmasi | `deleteBook()` memanggil `confirm(...)`; jika dibatalkan tidak mengirim request, jika dikonfirmasi memanggil `apiFetch('/books/' + bookId, { method: 'DELETE' })` lalu memuat ulang daftar | `frontend/app.js`, `app/Http/Controllers/BookController.php` |

---

## 2. Daftar File & Perannya

### A. Backend (Laravel)
- `config/cors.php` — Mengatur `allowed_origins` agar browser mengizinkan request lintas origin dari frontend (`127.0.0.1:5500`, `localhost:5500`, dll.).
- `routes/api.php` — Mendefinisikan endpoint API `/api/books` (`GET`, `POST`, `DELETE`) dan endpoint member/peminjaman dari Modul 4.
- `app/Http/Controllers/BookController.php` — Menangani `indexBooks()` (`GET`), `store()` (`POST`, mengembalikan status `201`), dan `destroy()` (`DELETE`, mengembalikan status `200`).
- `app/Http/Requests/StoreBookRequest.php` — Validasi request tambah/ubah buku (`title`, `author`, `stock`) yang otomatis mengembalikan status `422` dengan format error per field saat request membawa header `Accept: application/json`.
- `app/Http/Resources/BookResource.php` — Membentuk struktur JSON tiap buku (`id`, `title`, `author`, `stock`, `is_available`, `member`, `created_at`, `updated_at`).
- `app/Models/Book.php` — Model Eloquent untuk tabel `books` dengan `$fillable`, `casts()`, dan relasi `belongsTo(Member::class)`.
- `database/migrations/2026_12_17_000001_add_stock_to_books_table.php` — Migrasi penambahan kolom `stock` (`unsignedInteger`, default `1`) pada tabel `books`.
- `database/seeders/BookSeeder.php` — Seeder data awal buku untuk tabel `books`.

### B. Frontend (HTML, CSS, JavaScript Murni)
- `frontend/config.js` — Variabel terpusat `API_BASE_URL`.
- `frontend/index.html` — Struktur halaman katalog perpustakaan, form tambah buku (`title`, `author`, `stock`), elemen error per field, serta container daftar buku.
- `frontend/styles.css` — Styling layout responsif, status banner, validasi field merah, loading spinner, dan kartu buku.
- `frontend/app.js` — Logika terpusat `apiFetch`, rendering loading/error/empty state, submit form (`POST`), penanganan error `422` per field, serta hapus buku dengan konfirmasi (`DELETE`).

### C. Pengujian
- `tests/Feature/BookApiTest.php` — Feature test Laravel untuk memastikan `GET`, `POST` (valid & `422`), `DELETE` (`200` & `404`), dan CORS bekerja dengan benar.

---

## 3. Kode dan Penjelasan Per Bagian

### 3.1. Konfigurasi CORS (`config/cors.php`)

```php
<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        'http://127.0.0.1:5500',
        'http://localhost:5500',
        'http://localhost:5173',
        'http://127.0.0.1:5173',
        'http://localhost:3000',
        'http://127.0.0.1:3000',
        'http://localhost:8080',
        'http://127.0.0.1:8080',
        'http://localhost:8000',
        'http://127.0.0.1:8000',
        'http://localhost',
        'http://127.0.0.1',
    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,
];
```

**Penjelasan:**
- Karena backend (`http://localhost:8000`) dan frontend (`http://127.0.0.1:5500`) berjalan di port berbeda, browser memberlakukan kebijakan CORS (*Cross-Origin Resource Sharing*).
- `paths` mengaktifkan CORS untuk seluruh route `api/*`, sedangkan `allowed_origins` mendaftarkan origin frontend yang diizinkan agar tidak muncul error `blocked by CORS policy` / `Failed to fetch`.

---

### 3.2. Routing & Controller Backend

#### File: `routes/api.php`
```php
<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\MemberController;
use Illuminate\Support\Facades\Route;

// Endpoint Katalog, Tambah, & Hapus Buku (Codelab 6)
Route::get('/books', [BookController::class, 'indexBooks']);
Route::post('/books', [BookController::class, 'store']);
Route::delete('/books/{book}', [BookController::class, 'destroy']);

// Endpoint Member & Transaksi Peminjaman (lanjutan Modul 4)
Route::get('/members', [MemberController::class, 'index']);
Route::get('/members/{member}', [MemberController::class, 'show']);
Route::post('/members/{member}/borrow-book', [MemberController::class, 'borrowBook']);
Route::patch('/members/{member}/return-book/{book}', [MemberController::class, 'returnBook']);
```

#### File: `app/Http/Controllers/BookController.php`
```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BookController extends Controller
{
    /**
     * Menampilkan daftar semua buku dari database.
     */
    public function indexBooks(): AnonymousResourceCollection
    {
        $books = Book::with('member')->latest('id')->get();

        return BookResource::collection($books);
    }

    /**
     * Menambahkan buku baru dengan Form Request Validation.
     */
    public function store(StoreBookRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['is_available'] = true;

        $book = Book::create($data);

        return response()->json([
            'message' => 'Buku berhasil ditambahkan.',
            'data' => new BookResource($book),
        ], 201);
    }

    /**
     * Menghapus buku berdasarkan ID dari database.
     */
    public function destroy(Book $book): JsonResponse
    {
        $book->delete();

        return response()->json([
            'message' => 'Buku berhasil dihapus.',
        ], 200);
    }
}
```

#### File: `app/Http/Requests/StoreBookRequest.php`
```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isPatch = $this->isMethod('PATCH') || $this->isMethod('PUT');

        return [
            'title' => $isPatch ? 'sometimes|string|max:255' : 'required|string|max:255',
            'author' => $isPatch ? 'sometimes|string|max:255' : 'required|string|max:255',
            'stock' => $isPatch ? 'sometimes|integer|min:1' : 'required|integer|min:1',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul buku wajib diisi.',
            'title.string' => 'Judul buku harus berupa teks.',
            'title.max' => 'Judul buku maksimal 255 karakter.',
            'author.required' => 'Nama penulis wajib diisi.',
            'author.string' => 'Nama penulis harus berupa teks.',
            'author.max' => 'Nama penulis maksimal 255 karakter.',
            'stock.required' => 'Jumlah buku wajib diisi.',
            'stock.integer' => 'Jumlah buku harus berupa angka bulat.',
            'stock.min' => 'Jumlah buku minimal 1.',
        ];
    }
}
```

#### File: `app/Http/Resources/BookResource.php`
```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'author' => $this->author,
            'stock' => (int) ($this->stock ?? 1),
            'is_available' => (bool) $this->is_available,
            'member' => $this->whenLoaded('member', function () {
                if (! $this->member) {
                    return null;
                }

                return [
                    'id' => $this->member->id,
                    'name' => $this->member->name,
                ];
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
```

#### File: `app/Models/Book.php` & `database/migrations/2026_12_17_000001_add_stock_to_books_table.php`
```php
// app/Models/Book.php
class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'author',
        'stock',
        'is_available',
        'member_id',
    ];

    protected function casts(): array
    {
        return [
            'stock' => 'integer',
            'is_available' => 'boolean',
        ];
    }

    public function member()
    {
        return $this->belongsTo(Member::class, 'member_id', 'id');
    }
}
```

```php
// database/migrations/2026_12_17_000001_add_stock_to_books_table.php
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->unsignedInteger('stock')->default(1)->after('author');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn('stock');
        });
    }
};
```

**Penjelasan:**
- `indexBooks()` mengambil seluruh buku terbaru dari database beserta relasi `member` dan memformatnya dengan `BookResource::collection()`.
- `store()` memakai `StoreBookRequest` sehingga input yang gagal otomatis mengembalikan status HTTP `422` beserta objek `errors` per field (`errors.title`, `errors.author`, `errors.stock`). Jika valid, data disimpan ke database dan dikembalikan dengan status `201 Created`.
- `destroy()` memanfaatkan *route model binding* `Book $book`; jika ID tidak ditemukan Laravel otomatis mengembalikan `404` JSON (dikonfigurasi di `bootstrap/app.php`), dan jika ditemukan buku dihapus dari database (`200 OK`).
- Migrasi `add_stock_to_books_table` menambahkan kolom `stock` tanpa menghapus data buku yang sudah tersimpan di database.

---

### 3.3. Konfigurasi Base URL Terpusat (`frontend/config.js`)

```javascript
/**
 * Konfigurasi terpusat base URL REST API Perpustakaan.
 * Ubah nilai ini jika alamat atau port backend berubah.
 */
const API_BASE_URL = 'http://localhost:8000/api';
```

**Penjelasan:**
- Base URL API tidak ditulis berulang (*hardcode*) di setiap pemanggilan `fetch`.
- Jika server backend berpindah alamat/port (misalnya dari lokal ke production), cukup ubah satu variabel `API_BASE_URL` di file ini.

---

### 3.4. Antarmuka HTML (`frontend/index.html`)

```html
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Perpustakaan — Codelab Modul 6</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header class="page-header">
        <div class="container">
            <h1>Perpustakaan Digital</h1>
            <p class="subtitle">Katalog buku perpustakaan</p>
        </div>
    </header>

    <main class="container layout">
        <section class="card form-card" aria-labelledby="form-heading">
            <h2 id="form-heading">Tambah Buku Baru</h2>

            <div id="form-status" class="status-banner" role="status" aria-live="polite" hidden></div>

            <form id="book-form" novalidate>
                <div class="form-group">
                    <label for="title">Judul Buku</label>
                    <input
                        type="text"
                        id="title"
                        name="title"
                        placeholder="Masukkan judul buku"
                        autocomplete="off"
                    >
                    <small id="error-title" class="field-error" aria-live="polite"></small>
                </div>

                <div class="form-group">
                    <label for="author">Nama Penulis</label>
                    <input
                        type="text"
                        id="author"
                        name="author"
                        placeholder="Masukkan nama penulis"
                        autocomplete="off"
                    >
                    <small id="error-author" class="field-error" aria-live="polite"></small>
                </div>

                <div class="form-group">
                    <label for="stock">Jumlah Buku</label>
                    <input
                        type="number"
                        id="stock"
                        name="stock"
                        min="1"
                        step="1"
                        placeholder="Masukkan jumlah buku"
                        autocomplete="off"
                    >
                    <small id="error-stock" class="field-error" aria-live="polite"></small>
                </div>

                <button type="submit" id="submit-btn" class="btn btn-primary">
                    Simpan Buku
                </button>
            </form>
        </section>

        <section class="card catalog-card" aria-labelledby="catalog-heading">
            <div class="catalog-header">
                <div>
                    <h2 id="catalog-heading">Katalog Buku</h2>
                </div>
                <div class="catalog-actions">
                    <span id="book-count" class="count-badge">0 buku</span>
                    <button type="button" id="refresh-btn" class="btn btn-secondary">
                        Muat Ulang
                    </button>
                </div>
            </div>

            <div id="book-list" class="book-list" aria-live="polite"></div>
        </section>
    </main>

    <script src="config.js"></script>
    <script src="app.js"></script>
</body>
</html>
```

**Penjelasan:**
- Form memakai atribut `novalidate` agar validasi tidak ditahan oleh browser sebelum dikirim ke Laravel, sehingga pengujian validasi `422` dari backend bisa terlihat langsung.
- Setiap field (`title`, `author`, `stock`) memiliki elemen `<small id="error-{field}">` tepat di bawah input untuk menampilkan pesan error `422` per field.
- Urutan `<script>` memuat `config.js` terlebih dahulu sebelum `app.js` agar `API_BASE_URL` tersedia saat `app.js` dijalankan.

---

### 3.5. Fungsi Fetch Terpusat & Logika Frontend (`frontend/app.js`)

#### A. Fungsi Terpusat `apiFetch` & Penanganan Sesi `401`
```javascript
function handleExpiredSession() {
    localStorage.removeItem('token');
    localStorage.removeItem('userRole');
    showFormStatus('error', 'Sesi login sudah berakhir atau token tidak valid (401).');
}

async function apiFetch(endpoint, options = {}) {
    const token = localStorage.getItem('token');

    const headers = {
        Accept: 'application/json',
        ...options.headers,
    };

    if (!(options.body instanceof FormData) && options.body && !headers['Content-Type']) {
        headers['Content-Type'] = 'application/json';
    }

    if (token) {
        headers['Authorization'] = `Bearer ${token}`;
    }

    const response = await fetch(`${API_BASE_URL}${endpoint}`, {
        ...options,
        headers,
    });

    if (response.status === 401) {
        handleExpiredSession();
        const error = new Error('Sesi berakhir atau token tidak valid (401).');
        error.status = 401;
        throw error;
    }

    if (!response.ok) {
        const errorBody = await response.json().catch(() => null);
        const error = new Error(errorBody?.message || `Terjadi kesalahan pada server (status ${response.status}).`);
        error.status = response.status;
        error.body = errorBody;
        throw error;
    }

    if (response.status === 204) {
        return null;
    }

    return response.json();
}
```

**Penjelasan:**
- `apiFetch` menyatukan penyusunan URL (`${API_BASE_URL}${endpoint}`), header `Accept: application/json`, pengiriman token JWT `Bearer` dari `localStorage` bila tersedia, deteksi `401`, pengecekan `!response.ok` yang melempar `Error` lengkap dengan `error.status` dan `error.body`, serta parsing JSON.
- Jika `options.body` bertipe `FormData`, header `Content-Type` sengaja tidak diisi manual supaya browser otomatis membentuk `multipart/form-data` lengkap dengan `boundary`.

#### B. Menampilkan Katalog Buku (`GET /api/books`)
```javascript
async function getBooks() {
    renderLoadingState();
    refreshBtnEl.disabled = true;

    try {
        const result = await apiFetch('/books');
        const books = Array.isArray(result?.data) ? result.data : [];

        bookCountEl.textContent = `${books.length} buku`;
        bookListEl.innerHTML = '';

        if (books.length === 0) {
            const emptyBox = document.createElement('div');
            emptyBox.className = 'state-box';

            const emptyText = document.createElement('p');
            emptyText.textContent = 'Belum ada buku di database.';

            emptyBox.appendChild(emptyText);
            bookListEl.appendChild(emptyBox);
            return;
        }

        const fragment = document.createDocumentFragment();
        books.forEach((book) => {
            fragment.appendChild(createBookCard(book));
        });
        bookListEl.appendChild(fragment);
    } catch (error) {
        const isFetchFailure = error instanceof TypeError;
        const message = isFetchFailure
            ? 'Gagal memuat data buku (Failed to fetch). Pastikan server Laravel berjalan dan CORS allowed_origins sudah sesuai.'
            : `Gagal memuat data buku. ${error.message}`;
        renderCatalogError(message);
    } finally {
        refreshBtnEl.disabled = false;
    }
}
```

**Penjelasan:**
- Sebelum memanggil API, `renderLoadingState()` menampilkan indikator memuat (`Memuat katalog buku...`).
- Data buku dirender menggunakan `document.createElement()` dan `textContent` (aman dari XSS) serta menampilkan judul, penulis, jumlah buku (`stock`), status ketersediaan, dan tombol `Hapus`.
- Jika server mati atau CORS bermasalah (`TypeError`), tampil pesan error yang jelas beserta tombol `Coba Lagi`.

#### C. Menambah Buku & Error Validasi 422 (`POST /api/books`)
```javascript
function renderValidationErrors(errors) {
    if (!errors || typeof errors !== 'object') {
        return false;
    }

    let hasRenderedFieldError = false;

    Object.entries(errors).forEach(([field, messages]) => {
        const errorEl = document.querySelector(`#error-${field}`);
        const inputEl = bookFormEl.querySelector(`[name="${field}"]`);

        if (errorEl && Array.isArray(messages) && messages.length > 0) {
            errorEl.textContent = messages[0];
            hasRenderedFieldError = true;
        }

        if (inputEl) {
            inputEl.classList.add('is-invalid');
        }
    });

    return hasRenderedFieldError;
}

async function submitBook(event) {
    event.preventDefault();
    clearFormFeedback();

    const formData = new FormData(event.target);
    submitBtnEl.disabled = true;
    submitBtnEl.textContent = 'Menyimpan...';

    try {
        const result = await apiFetch('/books', {
            method: 'POST',
            body: formData,
        });

        event.target.reset();
        showFormStatus('success', result?.message || 'Buku berhasil ditambahkan.');
        await getBooks();
    } catch (error) {
        if (error.status === 422) {
            const rendered = renderValidationErrors(error.body?.errors);
            if (!rendered) {
                showFormStatus('error', error.message);
            }
            return;
        }

        if (error.status === 403) {
            showFormStatus('error', 'Anda tidak memiliki akses admin untuk menambah buku (403).');
            return;
        }

        const isFetchFailure = error instanceof TypeError;
        const message = isFetchFailure
            ? 'Gagal terhubung ke server. Pastikan backend berjalan dan konfigurasi CORS sudah mengizinkan origin frontend.'
            : error.message;
        showFormStatus('error', message);
    } finally {
        submitBtnEl.disabled = false;
        submitBtnEl.textContent = 'Simpan Buku';
    }
}
```

**Penjelasan:**
- Tombol submit dinonaktifkan selama request berjalan untuk mencegah *double-submit*, dan diaktifkan kembali di blok `finally`.
- Saat sukses (`201`), form di-reset dan `getBooks()` dipanggil agar buku baru langsung muncul di daftar tanpa reload manual.
- Saat gagal validasi (`422`), `renderValidationErrors` membaca `error.body.errors` dari Laravel dan menampilkannya langsung di `#error-title`, `#error-author`, dan `#error-stock`.

#### D. Menghapus Buku dengan Konfirmasi (`DELETE /api/books/{id}`)
```javascript
async function deleteBook(bookId, bookTitle, deleteBtnEl) {
    const confirmed = confirm(`Yakin ingin menghapus buku "${bookTitle}"? Tindakan ini tidak dapat dibatalkan.`);
    if (!confirmed) {
        return;
    }

    clearFormFeedback();
    deleteBtnEl.disabled = true;
    deleteBtnEl.textContent = 'Menghapus...';

    try {
        const result = await apiFetch(`/books/${bookId}`, {
            method: 'DELETE',
        });

        showFormStatus('success', result?.message || 'Buku berhasil dihapus.');
        await getBooks();
    } catch (error) {
        if (error.status === 403) {
            showFormStatus('error', 'Anda tidak memiliki akses untuk menghapus buku ini (403).');
            return;
        }

        if (error.status === 404) {
            showFormStatus('error', 'Buku tidak ditemukan, mungkin sudah terhapus sebelumnya (404).');
            await getBooks();
            return;
        }

        const isFetchFailure = error instanceof TypeError;
        const message = isFetchFailure
            ? 'Gagal menghapus buku (Failed to fetch). Pastikan server berjalan dan konfigurasi CORS sesuai.'
            : `Gagal menghapus buku: ${error.message}`;
        showFormStatus('error', message);
    } finally {
        deleteBtnEl.disabled = false;
        deleteBtnEl.textContent = 'Hapus';
    }
}
```

**Penjelasan:**
- Menggunakan `confirm(...)` sebelum mengirim request. Jika pengguna membatalkan (`!confirmed`), fungsi langsung `return` sehingga tidak ada request `DELETE` yang terkirim.
- Jika dikonfirmasi, `apiFetch('/books/' + bookId, { method: 'DELETE' })` dipanggil lalu daftar buku dimuat ulang melalui `getBooks()`.

---

### 3.6. Pengujian Otomatis (`tests/Feature/BookApiTest.php`)

```php
<?php

namespace Tests\Feature;

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_books_returns_catalog_from_database(): void
    {
        Book::create([
            'title' => 'Pemrograman Web Lanjut',
            'author' => 'Tim Dosen UMM',
            'stock' => 5,
            'is_available' => true,
        ]);

        $response = $this->getJson('/api/books');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'title', 'author', 'stock', 'is_available'],
                ],
            ])
            ->assertJsonFragment([
                'title' => 'Pemrograman Web Lanjut',
                'author' => 'Tim Dosen UMM',
                'stock' => 5,
                'is_available' => true,
            ]);
    }

    public function test_post_books_with_valid_data_returns_201_and_persists(): void
    {
        $response = $this->post('/api/books', [
            'title' => 'Clean Code',
            'author' => 'Robert C. Martin',
            'stock' => 4,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'Clean Code')
            ->assertJsonPath('data.author', 'Robert C. Martin')
            ->assertJsonPath('data.stock', 4)
            ->assertJsonPath('data.is_available', true);

        $this->assertDatabaseHas('books', [
            'title' => 'Clean Code',
            'author' => 'Robert C. Martin',
            'stock' => 4,
        ]);
    }

    public function test_post_books_with_invalid_data_returns_422_per_field(): void
    {
        $response = $this->post('/api/books', [
            'title' => '',
            'author' => '',
            'stock' => '',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'author', 'stock'])
            ->assertJsonPath('errors.title.0', 'Judul buku wajib diisi.')
            ->assertJsonPath('errors.author.0', 'Nama penulis wajib diisi.')
            ->assertJsonPath('errors.stock.0', 'Jumlah buku wajib diisi.');
    }

    public function test_post_books_with_stock_below_one_returns_422(): void
    {
        $response = $this->post('/api/books', [
            'title' => 'Clean Architecture',
            'author' => 'Robert C. Martin',
            'stock' => 0,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['stock'])
            ->assertJsonPath('errors.stock.0', 'Jumlah buku minimal 1.');
    }

    public function test_delete_book_removes_from_database(): void
    {
        $book = Book::create([
            'title' => 'Refactoring',
            'author' => 'Martin Fowler',
            'is_available' => true,
        ]);

        $response = $this->deleteJson("/api/books/{$book->id}");

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Buku berhasil dihapus.');

        $this->assertDatabaseMissing('books', [
            'id' => $book->id,
        ]);
    }

    public function test_delete_missing_book_returns_404_json(): void
    {
        $response = $this->deleteJson('/api/books/99999');

        $response->assertStatus(404);
    }

    public function test_cors_allows_configured_frontend_origins(): void
    {
        $response = $this->withHeaders([
            'Origin' => 'http://127.0.0.1:5500',
            'Access-Control-Request-Method' => 'DELETE',
        ])->options('/api/books/1');

        $response->assertStatus(204)
            ->assertHeader('Access-Control-Allow-Origin', 'http://127.0.0.1:5500');
    }
}
```

---

## 4. Cara Menjalankan & Verifikasi

1. **Jalankan Backend Laravel** (dari folder `CODELAB_6`):
   ```bash
   php artisan migrate --seed
   php artisan serve
   ```
   Server berjalan di `http://localhost:8000`.

2. **Jalankan Frontend** (dari folder `CODELAB_6/frontend`):
   Buka menggunakan Live Server di `http://127.0.0.1:5500` atau:
   ```bash
   php -S 127.0.0.1:5500
   ```

3. **Jalankan Pengujian Otomatis**:
   ```bash
   php -d extension=pdo_sqlite -d extension=sqlite3 vendor/bin/phpunit
   ```
   *(Catatan: flag `-d extension=pdo_sqlite -d extension=sqlite3` dipakai apabila ekstensi SQLite belum diaktifkan di `php.ini` Laragon.)*
