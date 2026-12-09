<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::orderBy('name')->get();

        $books = Book::with('categories')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhere('author', 'like', "%{$search}%")
                      ->orWhere('isbn', 'like', "%{$search}%");
                });
            })
            ->when($request->category_id, function ($query, $categoryId) {
                $query->whereHas('categories', function ($q) use ($categoryId) {
                    $q->where('categories.id', $categoryId);
                });
            })
            ->orderBy('title')
            ->paginate(10)
            ->withQueryString();

        return view('books.index', compact('books', 'categories'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();
        return view('books.create', compact('categories'));
    }

    public function store(StoreBookRequest $request)
    {
        DB::transaction(function () use ($request) {
            $book = Book::create([
                'isbn' => $request->isbn,
                'title' => $request->title,
                'author' => $request->author,
                'publisher' => $request->publisher,
                'publication_year' => $request->publication_year,
                'total_stock' => $request->total_stock,
                'available_stock' => $request->total_stock,
                'shelf_location' => $request->shelf_location,
            ]);

            $book->categories()->sync($request->categories);
        });

        return redirect()->route('books.index')
            ->with('success', 'Data buku baru berhasil ditambahkan ke katalog.');
    }

    public function edit(Book $book)
    {
        $categories = Category::orderBy('name')->get();
        $selectedCategories = $book->categories->pluck('id')->toArray();

        return view('books.edit', compact('book', 'categories', 'selectedCategories'));
    }

    public function update(StoreBookRequest $request, Book $book)
    {
        $borrowedCount = $book->total_stock - $book->available_stock;

        if ($request->total_stock < $borrowedCount) {
            return back()
                ->withInput()
                ->with('error', "Stok total tidak boleh lebih kecil dari jumlah buku yang sedang dipinjam ({$borrowedCount} eksemplar).");
        }

        DB::transaction(function () use ($request, $book, $borrowedCount) {
            $book->update([
                'isbn' => $request->isbn,
                'title' => $request->title,
                'author' => $request->author,
                'publisher' => $request->publisher,
                'publication_year' => $request->publication_year,
                'total_stock' => $request->total_stock,
                'available_stock' => $request->total_stock - $borrowedCount,
                'shelf_location' => $request->shelf_location,
            ]);

            $book->categories()->sync($request->categories);
        });

        return redirect()->route('books.index')
            ->with('success', 'Data buku berhasil diperbarui.');
    }

    public function destroy(Book $book)
    {
        // ATURAN BISNIS 7: Proteksi penghapusan data master jika masih ada transaksi aktif / riwayat
        $hasActiveLoans = $book->loanDetails()
            ->whereHas('loan', function ($query) {
                $query->whereIn('status', ['pending', 'approved', 'overdue']);
            })
            ->exists();

        if ($hasActiveLoans) {
            return back()->with('error', 'Buku tidak dapat dihapus karena sedang dalam proses pengajuan atau peminjaman aktif.');
        }

        if ($book->loanDetails()->exists()) {
            return back()->with('error', 'Buku memiliki riwayat transaksi peminjaman sehingga tidak dapat dihapus demi menjaga integritas data laporan.');
        }

        DB::transaction(function () use ($book) {
            $book->categories()->detach();
            $book->delete();
        });

        return redirect()->route('books.index')
            ->with('success', 'Data buku berhasil dihapus.');
    }
}
