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
