# Perpustakaan REST API & Frontend (Codelab Modul 6)

Integrasi frontend JavaScript murni ke REST API Perpustakaan Laravel (`GET /api/books`, `POST /api/books`, dan `DELETE /api/books/{id}`) melalui fungsi fetch terpusat `apiFetch`.

## Struktur Folder

- `app/`, `routes/`, `database/`, `config/` — Backend REST API Laravel Perpustakaan (lanjutan Codelab Modul 4–5).
- `config/cors.php` — Konfigurasi CORS (`allowed_origins`) untuk mengizinkan akses dari frontend.
- `frontend/` — Frontend HTML, CSS, dan JavaScript murni (`index.html`, `styles.css`, `config.js`, `app.js`).

## Endpoint API Utama

| Method | Endpoint | Deskripsi |
| --- | --- | --- |
| `GET` | `/api/books` | Mengambil seluruh daftar buku |
| `POST` | `/api/books` | Menambahkan buku baru (`201` sukses, `422` validasi per field) |
| `DELETE` | `/api/books/{id}` | Menghapus buku berdasarkan ID (`200` sukses, `404` tidak ditemukan) |

## Cara Menjalankan

### 1. Backend (Laravel)

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Pastikan database MySQL `library_db` sudah dibuat dan konfigurasi di `.env` sesuai.

### 2. Frontend (JavaScript Murni)

Buka folder `frontend/` menggunakan Live Server (`http://127.0.0.1:5500`) atau jalankan server statis lokal:

```bash
cd frontend
php -S 127.0.0.1:5500
```

Base URL API dikonfigurasi secara terpusat di `frontend/config.js` (`API_BASE_URL = 'http://localhost:8000/api'`).
