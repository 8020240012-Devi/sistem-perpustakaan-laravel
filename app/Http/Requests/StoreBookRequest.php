<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        $bookId = $this->route('book')?->id;

        return [
            'isbn' => [
                'required',
                'string',
                'max:25',
                Rule::unique('books', 'isbn')->ignore($bookId),
            ],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'publisher' => ['required', 'string', 'max:255'],
            'publication_year' => ['required', 'integer', 'min:1900', 'max:' . date('Y')],
            'total_stock' => ['required', 'integer', 'min:1', 'max:1000'],
            'shelf_location' => ['required', 'string', 'max:50'],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['exists:categories,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'isbn.unique' => 'Nomor ISBN sudah terdaftar pada buku lain.',
            'categories.required' => 'Pilih minimal 1 kategori buku.',
            'total_stock.min' => 'Stok total minimal adalah 1 eksemplar.',
        ];
    }
}
