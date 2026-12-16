<?php

namespace App\Http\Controllers;

use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MediaWebController extends Controller
{
    public function index(Request $request)
    {
        $page = (int) $request->query('page', 1);
        $apiUrl = rtrim($request->getSchemeAndHttpHost(), '/') . '/api/media?page=' . $page;

        $response = Http::acceptJson()->timeout(5)->get($apiUrl);

        if ($response->successful()) {
            $payload = $response->json();

            return view('media.index', [
                'media' => $payload['data'] ?? [],
                'meta' => $payload['meta'] ?? null,
                'links' => $payload['links'] ?? null,
            ]);
        }

        $paginator = Media::latest()->paginate(10);

        return view('media.index', [
            'media' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
            'links' => [
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ]);
    }
}
