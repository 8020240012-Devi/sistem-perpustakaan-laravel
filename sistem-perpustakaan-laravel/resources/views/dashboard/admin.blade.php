@extends('layouts.app')
@section('title', 'Dashboard Admin - E-Perpustakaan')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0">Dashboard Pustakawan</h4>
        <p class="text-muted small mb-0">Ringkasan inventaris koleksi dan transaksi sirkulasi perpustakaan</p>
    </div>
    <a href="{{ route('books.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i>Tambah Buku Baru
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-2 col-6">
        <div class="card border-0 shadow-sm text-center p-3">
            <div class="text-muted small">Judul Buku</div>
            <div class="fs-3 fw-bold text-primary">{{ $stats['total_books'] }}</div>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card border-0 shadow-sm text-center p-3">
            <div class="text-muted small">Stok Tersedia</div>
            <div class="fs-3 fw-bold text-success">{{ $stats['available_stock'] }}</div>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card border-0 shadow-sm text-center p-3">
            <div class="text-muted small">Perlu Persetujuan</div>
            <div class="fs-3 fw-bold text-warning">{{ $stats['pending_loans'] }}</div>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card border-0 shadow-sm text-center p-3">
            <div class="text-muted small">Sedang Dipinjam</div>
            <div class="fs-3 fw-bold text-info">{{ $stats['active_loans'] }}</div>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card border-0 shadow-sm text-center p-3">
            <div class="text-muted small">Terlambat</div>
            <div class="fs-3 fw-bold text-danger">{{ $stats['overdue_loans'] }}</div>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card border-0 shadow-sm text-center p-3">
            <div class="text-muted small">Total Anggota</div>
            <div class="fs-3 fw-bold text-secondary">{{ $stats['total_members'] }}</div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0">Transaksi Peminjaman Terbaru</h6>
        <a href="{{ route('loans.index') }}" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Kode</th>
                    <th>Anggota</th>
                    <th>Buku</th>
                    <th>Jatuh Tempo</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentLoans as $loan)
                    <tr>
                        <td class="fw-semibold">{{ $loan->loan_code }}</td>
                        <td>{{ $loan->user->name }}<br><small class="text-muted">{{ $loan->user->nim_nip }}</small></td>
                        <td>
                            @foreach($loan->details as $d)
                                <span class="badge bg-light text-dark border">{{ $d->book->title }}</span>
                            @endforeach
                        </td>
                        <td>{{ $loan->due_date->format('d M Y') }}</td>
                        <td><span class="badge {{ $loan->statusBadgeClass() }}">{{ $loan->statusLabel() }}</span></td>
                        <td>
                            <a href="{{ route('loans.show', $loan) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada transaksi peminjaman.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
