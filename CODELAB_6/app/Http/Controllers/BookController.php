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
