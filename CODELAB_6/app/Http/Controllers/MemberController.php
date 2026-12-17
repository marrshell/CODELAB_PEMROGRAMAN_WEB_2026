<?php

namespace App\Http\Controllers;

use App\Http\Resources\MemberResource;
use App\Models\Book;
use App\Models\Member;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MemberController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $members = Member::with('books')->paginate(10);

        return MemberResource::collection($members);
    }

    public function show(Member $member): MemberResource
    {
        return new MemberResource($member->load('books'));
    }

    public function borrowBook(Request $request, Member $member): JsonResponse
    {
        $request->validate([
            'book_id' => 'required|exists:books,id',
        ]);

        $book = Book::findOrFail($request->book_id);

        if (! $book->is_available) {
            return response()->json([
                'message' => 'Buku sedang dipinjam',
            ], 409);
        }

        $book->is_available = false;
        $book->member_id = $member->id;
        $book->save();

        return response()->json([
            'message' => 'Buku berhasil dipinjam',
            'data' => $book,
        ], 200);
    }

    public function returnBook(Member $member, Book $book): JsonResponse
    {
        if ($book->member_id !== $member->id) {
            return response()->json([
                'message' => 'Buku tidak sedang dipinjam oleh member ini',
            ], 400);
        }

        $book->is_available = true;
        $book->member_id = null;
        $book->save();

        return response()->json([
            'message' => 'Buku berhasil dikembalikan',
        ], 200);
    }
}
