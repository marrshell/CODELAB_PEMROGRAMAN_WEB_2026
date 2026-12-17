const bookListEl = document.querySelector('#book-list');
const bookCountEl = document.querySelector('#book-count');
const bookFormEl = document.querySelector('#book-form');
const submitBtnEl = document.querySelector('#submit-btn');
const refreshBtnEl = document.querySelector('#refresh-btn');
const formStatusEl = document.querySelector('#form-status');

/**
 * Penanganan global saat sesi berakhir atau token tidak valid (401).
 */
function handleExpiredSession() {
    localStorage.removeItem('token');
    localStorage.removeItem('userRole');
    showFormStatus('error', 'Sesi login sudah berakhir atau token tidak valid (401).');
}

/**
 * Fungsi fetch terpusat: menyusun URL, melampirkan token Bearer,
 * menangani error HTTP (401 & !response.ok), dan mengurai JSON.
 */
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

/**
 * Menampilkan loading state di container katalog buku.
 */
function renderLoadingState() {
    bookListEl.innerHTML = '';

    const box = document.createElement('div');
    box.className = 'state-box';

    const spinner = document.createElement('div');
    spinner.className = 'spinner';
    spinner.setAttribute('aria-hidden', 'true');

    const text = document.createElement('p');
    text.textContent = 'Memuat katalog buku...';

    box.append(spinner, text);
    bookListEl.appendChild(box);
}

/**
 * Menampilkan pesan error saat pengambilan data buku gagal.
 */
function renderCatalogError(message) {
    bookListEl.innerHTML = '';
    bookCountEl.textContent = '0 buku';

    const box = document.createElement('div');
    box.className = 'state-box error';

    const text = document.createElement('p');
    text.textContent = message;

    const retryBtn = document.createElement('button');
    retryBtn.type = 'button';
    retryBtn.className = 'btn btn-secondary';
    retryBtn.textContent = 'Coba Lagi';
    retryBtn.addEventListener('click', getBooks);

    box.append(text, retryBtn);
    bookListEl.appendChild(box);
}

/**
 * Membuat elemen kartu buku lengkap dengan tombol Hapus.
 */
function createBookCard(book) {
    const item = document.createElement('article');
    item.className = 'book-item';

    const info = document.createElement('div');

    const title = document.createElement('h3');
    title.className = 'book-title';
    title.textContent = book.title;

    const author = document.createElement('p');
    author.className = 'book-author';
    const stockCount = Number.isInteger(book.stock) ? book.stock : (book.stock ?? 1);
    author.textContent = `Penulis: ${book.author} • Jumlah: ${stockCount} buku`;

    info.append(title, author);

    const actions = document.createElement('div');
    actions.className = 'book-actions';

    const badge = document.createElement('span');
    const isAvailable = Boolean(book.is_available);
    badge.className = `availability-badge ${isAvailable ? 'available' : 'borrowed'}`;
    badge.textContent = isAvailable ? 'Tersedia' : 'Dipinjam';

    const deleteBtn = document.createElement('button');
    deleteBtn.type = 'button';
    deleteBtn.className = 'btn btn-danger';
    deleteBtn.textContent = 'Hapus';
    deleteBtn.addEventListener('click', () => deleteBook(book.id, book.title, deleteBtn));

    actions.append(badge, deleteBtn);
    item.append(info, actions);
    return item;
}

/**
 * Mengambil katalog buku dari GET /api/books melalui apiFetch.
 */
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

/**
 * Menghapus seluruh pesan error per field dan status banner form.
 */
function clearFormFeedback() {
    formStatusEl.hidden = true;
    formStatusEl.textContent = '';
    formStatusEl.className = 'status-banner';

    bookFormEl.querySelectorAll('.field-error').forEach((el) => {
        el.textContent = '';
    });

    bookFormEl.querySelectorAll('input').forEach((input) => {
        input.classList.remove('is-invalid');
    });
}

function showFormStatus(type, message) {
    formStatusEl.className = `status-banner ${type}`;
    formStatusEl.textContent = message;
    formStatusEl.hidden = false;
}

/**
 * Menampilkan pesan error validasi 422 tepat di bawah setiap field terkait.
 */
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

/**
 * Mengirim data buku baru ke POST /api/books melalui apiFetch.
 */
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

/**
 * Menghapus buku via DELETE /api/books/{id} melalui apiFetch setelah konfirmasi.
 */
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

bookFormEl.querySelectorAll('input').forEach((input) => {
    input.addEventListener('input', () => {
        input.classList.remove('is-invalid');
        const errorEl = document.querySelector(`#error-${input.name}`);
        if (errorEl) {
            errorEl.textContent = '';
        }
    });
});

bookFormEl.addEventListener('submit', submitBook);
refreshBtnEl.addEventListener('click', getBooks);
document.addEventListener('DOMContentLoaded', getBooks);
