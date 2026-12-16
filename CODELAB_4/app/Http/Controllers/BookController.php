<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Member;
use Illuminate\Http\Request;

class BookController extends Controller
{
    // Menampilkan daftar semua buku beserta relasi membernya
    public function indexBooks()
    {
        return response()->json([
            'data' => Book::with('member')->paginate(10)
        ], 200);
    }

    // Menampilkan detail member beserta daftar buku yang sedang dipinjam
    public function showMember($id)
    {
        $member = Member::with('books')->findOrFail($id);

        return response()->json([
            'data' => $member
        ], 200);
    }

    // Proses Peminjaman Buku (Memastikan member_id tersimpan dan status jadi false)
    public function borrowBook(Request $request, $memberId)
    {
        $request->validate([
            'book_id' => 'required|exists:books,id',
        ]);

        $book = Book::findOrFail($request->book_id);

        if (!$book->is_available) {
            return response()->json([
                'message' => 'Buku sedang dipinjam'
            ], 409);
        }

        $book->update([
            'is_available' => false,
            'member_id' => $memberId,
        ]);

        return response()->json([
            'message' => 'Buku berhasil dipinjam',
            'data' => $book
        ], 200);
    }

    // Proses Pengembalian Buku (Memeriksa dan mereset member_id jadi null)
    public function returnBook($memberId, $bookId)
    {
        $book = Book::where('id', $bookId)
                    ->where('member_id', $memberId)
                    ->first();

        if (!$book) {
            return response()->json([
                'message' => 'Buku tidak sedang dipinjam oleh member ini'
            ], 400);
        }

        $book->update([
            'is_available' => true,
            'member_id' => null,
        ]);

        return response()->json([
            'message' => 'Buku berhasil dikembalikan',
            'data' => $book
        ], 200);
    }
}
