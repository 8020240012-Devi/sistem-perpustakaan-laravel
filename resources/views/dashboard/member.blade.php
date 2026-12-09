@extends('layouts.app')
@section('title', 'Dashboard Anggota - E-Perpustakaan')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0">Halo, {{ auth()->user()->name }}</h4>
        <p class="text-muted small mb-0">NIM/NIP: {{ auth()->user()->nim_nip }} | Kuota Pinjaman Terpakai: <strong>{{ $activeBookCount }} / {{ \App\Models\Loan::MAX_ACTIVE_BOOKS }} Buku</strong></p>
    </div>
    <a href="{{ route('loans.create') }}" class="btn btn-primary">
        <i class="bi bi-journal-plus me-1"></i>Ajukan Peminjaman
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h6 class="fw-bold mb-0">Riwayat & Status Peminjaman Anda</h6>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Kode Transaksi</th>
                    <th>Judul Buku</th>
                    <th>Tgl Pinjam</th>
                    <th>Jatuh Tempo</th>
                    <th>Status</th>
                    <th>Denda</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($myLoans as $loan)
                    <tr>
                        <td class="fw-semibold">{{ $loan->loan_code }}</td>
                        <td>
                            @foreach($loan->details as $d)
                                <div>&bull; {{ $d->book->title }}</div>
                            @endforeach
                        </td>
                        <td>{{ $loan->loan_date->format('d M Y') }}</td>
                        <td>{{ $loan->due_date->format('d M Y') }}</td>
                        <td><span class="badge {{ $loan->statusBadgeClass() }}">{{ $loan->statusLabel() }}</span></td>
                        <td>
                            @if($loan->status === 'returned')
                                Rp {{ number_format($loan->fine_amount, 0, ',', '.') }}
                            @elseif(in_array($loan->status, ['approved', 'overdue']))
                                <span class="text-danger">Est. Rp {{ number_format($loan->calculateEstimatedFine(), 0, ',', '.') }}</span>
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('loans.show', $loan) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-4 text-muted">Anda belum memiliki riwayat peminjaman buku.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
