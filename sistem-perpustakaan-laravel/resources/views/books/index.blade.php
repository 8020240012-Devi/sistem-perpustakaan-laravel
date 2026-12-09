@extends('layouts.app')
@section('title', 'Katalog Buku - E-Perpustakaan')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Katalog Koleksi Buku</h4>
    @if(auth()->user()->isAdmin())
        <a href="{{ route('books.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Buku</a>
    @else
        <a href="{{ route('loans.create') }}" class="btn btn-primary"><i class="bi bi-journal-plus me-1"></i>Pinjam Buku</a>
    @endif
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('books.index') }}" class="row g-2">
            <div class="col-md-6">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari judul, penulis, atau ISBN...">
            </div>
            <div class="col-md-4">
                <select name="category_id" class="form-select">
                    <option value="">-- Semua Kategori --</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-outline-primary">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ISBN & Judul</th>
                    <th>Penulis / Penerbit</th>
                    <th>Kategori</th>
                    <th>Lokasi Rak</th>
                    <th>Stok Tersedia</th>
                    @if(auth()->user()->isAdmin())
                        <th>Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($books as $book)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $book->title }}</div>
                            <small class="text-muted">ISBN: {{ $book->isbn }} ({{ $book->publication_year }})</small>
                        </td>
                        <td>{{ $book->author }}<br><small class="text-muted">{{ $book->publisher }}</small></td>
                        <td>
                            @foreach($book->categories as $cat)
                                <span class="badge bg-info text-dark">{{ $cat->name }}</span>
                            @endforeach
                        </td>
                        <td><span class="badge bg-light text-dark border">{{ $book->shelf_location }}</span></td>
                        <td>
                            @if($book->available_stock > 0)
                                <span class="badge bg-success">{{ $book->available_stock }} / {{ $book->total_stock }} Tersedia</span>
                            @else
                                <span class="badge bg-danger">Stok Habis (0 / {{ $book->total_stock }})</span>
                            @endif
                        </td>
                        @if(auth()->user()->isAdmin())
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="{{ route('books.edit', $book) }}" class="btn btn-sm btn-outline-warning">Edit</a>
                                    <form action="{{ route('books.destroy', $book) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus buku ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-4 text-muted">Data buku tidak ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">
        {{ $books->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
