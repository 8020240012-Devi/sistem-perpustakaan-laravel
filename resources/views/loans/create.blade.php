@extends('layouts.app')
@section('title', 'Ajukan Peminjaman Buku - E-Perpustakaan')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-9">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">Form Pengajuan Peminjaman Buku</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info small">
                    <strong>Ketentuan Peminjaman:</strong>
                    <ul class="mb-0 ps-3">
                        <li>Maksimal peminjaman aktif adalah <strong>{{ \App\Models\Loan::MAX_ACTIVE_BOOKS }} buku</strong> per anggota.</li>
                        <li>Tidak diperbolehkan meminjam judul buku yang sama secara bersamaan.</li>
                        <li>Tarif denda keterlambatan sebesar <strong>Rp {{ number_format(\App\Models\Loan::DAILY_FINE_PER_BOOK, 0, ',', '.') }} / hari / buku</strong>.</li>
                    </ul>
                </div>

                <form action="{{ route('loans.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Pilih Buku yang Ingin Dipinjam (Maks. 3 Judul)</label>
                        <div class="table-responsive border rounded">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th width="40" class="text-center">Pilih</th>
                                        <th>Judul Buku</th>
                                        <th>Penulis</th>
                                        <th>Stok</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($books as $book)
                                        <tr class="{{ $book->available_stock <= 0 ? 'table-secondary text-muted' : '' }}">
                                            <td class="text-center">
                                                <input type="checkbox" name="book_ids[]" value="{{ $book->id }}" class="form-check-input"
                                                    {{ in_array($book->id, old('book_ids', [])) ? 'checked' : '' }}>
                                            </td>
                                            <td>
                                                <div class="fw-semibold">{{ $book->title }}</div>
                                                <small class="text-muted">ISBN: {{ $book->isbn }}</small>
                                            </td>
                                            <td>{{ $book->author }}</td>
                                            <td>
                                                @if($book->available_stock > 0)
                                                    <span class="badge bg-success">{{ $book->available_stock }} tersedia</span>
                                                @else
                                                    <span class="badge bg-danger">Stok Habis</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <small class="text-muted">*Centang buku yang stoknya habis jika ingin menguji validasi aturan bisnis stok habis.</small>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Durasi Peminjaman (Hari)</label>
                            <select name="loan_days" class="form-select">
                                <option value="3" {{ old('loan_days') == 3 ? 'selected' : '' }}>3 Hari</option>
                                <option value="7" {{ old('loan_days', 7) == 7 ? 'selected' : '' }}>7 Hari (Standar)</option>
                                <option value="14" {{ old('loan_days') == 14 ? 'selected' : '' }}>14 Hari</option>
                            </select>
                        </div>
                        <div class="col-md-8 mb-3">
                            <label class="form-label fw-semibold">Catatan Keperluan (Opsional)</label>
                            <input type="text" name="notes" value="{{ old('notes') }}" class="form-control" placeholder="Contoh: Referensi skripsi / tugas kuliah">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('loans.index') }}" class="btn btn-secondary">Kembali</a>
                        <button type="submit" class="btn btn-primary">Kirim Pengajuan Peminjaman</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
