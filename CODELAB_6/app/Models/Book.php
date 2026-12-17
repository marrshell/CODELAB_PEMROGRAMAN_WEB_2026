<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
