<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            // TODO: tambahkan field 'name' dari data member
            'name' => $this->name,

            // TODO: tambahkan field 'books' menggunakan whenLoaded('books')
            // Contoh format bisa dilihat pada BookResource.php,
            // bedanya di sini relasinya berupa banyak data (array), bukan satu.
            'books' => BookResource::collection($this->whenLoaded('books')),
        ];
    }
}
