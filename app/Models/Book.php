<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'isbn',
        'title',
        'author',
        'publisher',
        'publication_year',
        'total_stock',
        'available_stock',
        'shelf_location',
    ];

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'book_category', 'book_id', 'category_id')
            ->withTimestamps();
    }

    public function loanDetails()
    {
        return $this->hasMany(LoanDetail::class, 'book_id');
    }
}
